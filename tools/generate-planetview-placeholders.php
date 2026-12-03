<?php
/**
 * Generates the planetview placeholder assets (see docs/planetview-assets.md).
 *
 * Usage (from the repo root):  php tools/generate-planetview-placeholders.php
 *
 * Writes into styles/resource/images/planetview/:
 *   {biome}_{model}.webp      1200x1200 sphere per biome and model (0-based, as PlanetView maps {biome}planetNN to model (NN-1) % count)
 *   sphere_generic.webp       1200x1200 generic fallback sphere
 *   {elementId}_t{tier}.webp  256x256 overlay per building and tier (shape grows with tier)
 *   construction_site.webp    256x256 construction site marker
 * and docs/planetview-slot-template.png (slots from includes/planetview.config.php).
 * Existing files are overwritten. Afterwards the asset catalog cache is flushed.
 */

if(PHP_SAPI !== 'cli')
{
	exit(1);
}
if(!function_exists('imagewebp'))
{
	fwrite(STDERR, "PHP GD with WebP support is required.\n");
	exit(1);
}

$root		= dirname(__DIR__);
$config		= require $root.'/includes/planetview.config.php';
$outDir		= $root.'/styles/resource/images/planetview';
$sphereSize	= 1200;
$iconSize	= 256;
$quality	= 80;

$biomeColors	= array(
	'trocken'		=> array(176, 120, 72),
	'wuesten'		=> array(222, 184, 110),
	'dschjungel'	=> array(54, 130, 60),
	'normaltemp'	=> array(70, 130, 180),
	'wasser'		=> array(30, 80, 170),
	'eis'			=> array(200, 225, 240),
	'gas'			=> array(170, 110, 170),
	'generic'		=> array(128, 128, 128),
);

if(!is_dir($outDir) && !mkdir($outDir, 0755, true))
{
	fwrite(STDERR, "Cannot create $outDir\n");
	exit(1);
}

function pvCanvas($size)
{
	$img	= imagecreatetruecolor($size, $size);
	imagealphablending($img, false);
	imagesavealpha($img, true);
	imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
	imagealphablending($img, true);
	return $img;
}

/** Draws text with the built-in GD font, scaled up, centred at (cx, cy). */
function pvText($img, $text, $cx, $cy, $height, array $rgb)
{
	$font	= 5;
	$w		= imagefontwidth($font) * strlen($text);
	$h		= imagefontheight($font);
	$tmp	= pvCanvas(max($w, $h));
	imagealphablending($tmp, false);
	imagefilledrectangle($tmp, 0, 0, $w, $h, imagecolorallocatealpha($tmp, 0, 0, 0, 127));
	imagealphablending($tmp, true);
	imagestring($tmp, $font, 0, 0, $text, imagecolorallocate($tmp, $rgb[0], $rgb[1], $rgb[2]));
	$scale	= $height / $h;
	imagecopyresampled($img, $tmp, (int) ($cx - $w * $scale / 2), (int) ($cy - $height / 2), 0, 0, (int) ($w * $scale), (int) $height, $w, $h);
	imagedestroy($tmp);
}

function pvShade(array $rgb, $factor)
{
	return array_map(function($c) use ($factor) { return max(0, min(255, (int) round($c * $factor))); }, $rgb);
}

function pvSphere($size, array $rgb, $label)
{
	$img	= pvCanvas($size);
	$c		= $size / 2;
	$r		= (int) ($size * 0.47);
	// simple radial shading, light from top left
	for($i = 0; $i < 24; $i++)
	{
		$t		= $i / 23;
		$col	= pvShade($rgb, 0.55 + 0.6 * $t);
		$rr		= (int) ($r * (1 - 0.9 * $t));
		$off	= (int) (-$r * 0.35 * $t);
		imagefilledellipse($img, (int) ($c + $off), (int) ($c + $off), 2 * $rr, 2 * $rr, imagecolorallocate($img, $col[0], $col[1], $col[2]));
	}
	imagesetthickness($img, 6);
	imageellipse($img, (int) $c, (int) $c, 2 * $r, 2 * $r, imagecolorallocate($img, 20, 20, 20));
	pvText($img, $label, $c, $size * 0.88, 60, array(255, 255, 255));
	return $img;
}

function pvSave($img, $file, $quality)
{
	if(!imagewebp($img, $file, $quality))
	{
		fwrite(STDERR, "Cannot write $file\n");
		exit(1);
	}
	imagedestroy($img);
}

$count	= 0;

// spheres
foreach($config['modelsPerBiome'] as $biome => $models)
{
	for($model = 0; $model < $models; $model++)
	{
		pvSave(pvSphere($sphereSize, $biomeColors[$biome], $biome.' '.$model), "$outDir/{$biome}_{$model}.webp", $quality);
		$count++;
	}
}
pvSave(pvSphere($sphereSize, $biomeColors['generic'], 'generic'), $outDir.'/sphere_generic.webp', $quality);
$count++;

// building overlays: square icon, side grows with tier
foreach(array_keys($config['slots']) as $elementId)
{
	$hue	= ($elementId * 47) % 360;
	for($tier = 1; $tier <= 5; $tier++)
	{
		$img	= pvCanvas($iconSize);
		$side	= (int) ($iconSize * (0.4 + 0.12 * $tier));
		$x0		= (int) (($iconSize - $side) / 2);
		$rgb	= pvHsv($hue, 0.6, 0.9);
		imagefilledrectangle($img, $x0, $x0, $x0 + $side - 1, $x0 + $side - 1, imagecolorallocatealpha($img, $rgb[0], $rgb[1], $rgb[2], 10));
		imagesetthickness($img, 4);
		imagerectangle($img, $x0, $x0, $x0 + $side - 1, $x0 + $side - 1, imagecolorallocate($img, 20, 20, 20));
		pvText($img, (string) $elementId, $iconSize / 2, $iconSize / 2 - $side * 0.15, $side * 0.3, array(20, 20, 20));
		pvText($img, 'T'.$tier, $iconSize / 2, $iconSize / 2 + $side * 0.22, $side * 0.22, array(20, 20, 20));
		pvSave($img, "$outDir/{$elementId}_t{$tier}.webp", $quality);
		$count++;
	}
}

// construction site marker: dashed yellow ring with cross
$img	= pvCanvas($iconSize);
$c		= $iconSize / 2;
imagesetthickness($img, 10);
$yellow	= imagecolorallocate($img, 240, 200, 40);
for($a = 0; $a < 360; $a += 30)
{
	imagearc($img, (int) $c, (int) $c, 180, 180, $a, $a + 18, $yellow);
}
imageline($img, (int) $c - 40, (int) $c - 40, (int) $c + 40, (int) $c + 40, $yellow);
imageline($img, (int) $c - 40, (int) $c + 40, (int) $c + 40, (int) $c - 40, $yellow);
pvSave($img, $outDir.'/construction_site.webp', $quality);
$count++;

function pvHsv($h, $s, $v)
{
	$c	= $v * $s;
	$x	= $c * (1 - abs(fmod($h / 60, 2) - 1));
	$m	= $v - $c;
	$map	= array(array($c, $x, 0), array($x, $c, 0), array(0, $c, $x), array(0, $x, $c), array($x, 0, $c), array($c, 0, $x));
	list($r, $g, $b)	= $map[(int) ($h / 60) % 6];
	return array((int) (($r + $m) * 255), (int) (($g + $m) * 255), (int) (($b + $m) * 255));
}

// slot template (PNG, documentation only): generic sphere with marked slot positions
$img	= pvSphere($sphereSize, $biomeColors['generic'], 'slot template');
$red	= imagecolorallocate($img, 220, 30, 30);
imagesetthickness($img, 4);
foreach($config['slots'] as $elementId => $slot)
{
	$x	= (int) ($slot['x'] / 100 * $sphereSize);
	$y	= (int) ($slot['y'] / 100 * $sphereSize);
	$w	= (int) (0.16 * $sphereSize);	// layer width from planetview.css
	imagerectangle($img, $x - $w / 2, $y - $w / 2, $x + $w / 2, $y + $w / 2, $red);
	imagefilledellipse($img, $x, $y, 14, 14, $red);
	pvText($img, (string) $elementId, $x, $y - 30, 36, array(255, 255, 255));
}
imagepng($img, $root.'/docs/planetview-slot-template.png', 9);
imagedestroy($img);

// flush asset catalog cache
$cacheFile	= $root.'/cache/cache.planetviewAssets.php';
if(is_file($cacheFile))
{
	unlink($cacheFile);
	echo "Flushed $cacheFile\n";
}

echo "Wrote $count assets to $outDir\n";
