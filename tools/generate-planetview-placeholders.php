<?php
/**
 * Generates the planetview placeholder spheres and the slot template (see docs/planetview-assets.md).
 *
 * Usage (from the repo root):
 *   php tools/generate-planetview-placeholders.php                       all groups (spheres: only missing files)
 *   php tools/generate-planetview-placeholders.php --only=template
 *   php tools/generate-planetview-placeholders.php --only=spheres --force-spheres
 *
 * Megastrukturen are drawn procedurally as SVG (scripts/game/overview.js); the only image assets are the spheres.
 *
 * Groups:
 *   template   docs/planetview-slot-template.png (sphere, Stadtknoten slots, Netzlinien, Orbitalringe from the config),
 *              overwritten.
 *   spheres    styles/resource/images/planetview/{biome}_{model}.webp, sphere_generic.webp   1200x1200 placeholders.
 *              PROTECTED: only missing files are written, existing spheres (real art) are kept unless
 *              --force-spheres is given.
 * Afterwards the asset catalog cache is flushed.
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
$quality	= 80;

$allGroups		= array('template', 'spheres');
$groups			= $allGroups;
$forceSpheres	= false;
foreach(array_slice($argv, 1) as $arg)
{
	if(strpos($arg, '--only=') === 0)
	{
		$groups	= array_filter(explode(',', substr($arg, 7)));
		$unknown	= array_diff($groups, $allGroups);
		if(!empty($unknown) || empty($groups))
		{
			fwrite(STDERR, 'Unknown group(s): '.implode(',', $unknown).'. Valid: '.implode(',', $allGroups)."\n");
			exit(1);
		}
	}
	elseif($arg === '--force-spheres')
	{
		$forceSpheres	= true;
	}
	else
	{
		fwrite(STDERR, "Usage: php tools/generate-planetview-placeholders.php [--only=".implode(',', $allGroups)."] [--force-spheres]\n");
		exit(1);
	}
}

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

/** Colour with alpha 0 (opaque) .. 127 (transparent). */
function pvColor($img, array $rgb, $alpha = 0)
{
	return imagecolorallocatealpha($img, $rgb[0], $rgb[1], $rgb[2], $alpha);
}

/** Draws text with the built-in GD font, scaled up, centred at (cx, cy), with a dark outline for readability. */
function pvText($img, $text, $cx, $cy, $height, array $rgb, $outline = true)
{
	$font	= 5;
	$w		= imagefontwidth($font) * strlen($text);
	$h		= imagefontheight($font);
	$scale	= $height / $h;
	$layers	= $outline ? array(array(array(0, 0, 0), array(-1, 0, 1))) : array();
	$layers[]	= array($rgb, array(0));
	foreach($layers as $layer)
	{
		list($color, $offsets)	= $layer;
		$tmp	= pvCanvas(max($w, $h));
		imagealphablending($tmp, false);
		imagefilledrectangle($tmp, 0, 0, $w, $h, imagecolorallocatealpha($tmp, 0, 0, 0, 127));
		imagealphablending($tmp, true);
		imagestring($tmp, $font, 0, 0, $text, imagecolorallocate($tmp, $color[0], $color[1], $color[2]));
		$d	= max(1, (int) ($scale / 2));
		foreach($offsets as $ox)
		{
			foreach($offsets as $oy)
			{
				imagecopyresampled($img, $tmp, (int) ($cx - $w * $scale / 2) + $ox * $d, (int) ($cy - $height / 2) + $oy * $d, 0, 0, (int) ($w * $scale), (int) $height, $w, $h);
			}
		}
		imagedestroy($tmp);
	}
}

function pvShade(array $rgb, $factor)
{
	return array_map(function($c) use ($factor) { return max(0, min(255, (int) round($c * $factor))); }, $rgb);
}

function pvSphere($size, array $rgb, $label, $diameterRatio = 0.94)
{
	$img	= pvCanvas($size);
	$c		= $size / 2;
	$r		= (int) ($size * $diameterRatio / 2);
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
	imagesetthickness($img, 1);
	if($label !== '')
	{
		pvText($img, $label, $c, $c + $r * 0.8, 60, array(255, 255, 255));
	}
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

$count		= 0;
$skipped	= 0;

if(in_array('spheres', $groups))
{
	$spheres	= array();
	foreach($config['modelsPerBiome'] as $biome => $models)
	{
		for($model = 0; $model < $models; $model++)
		{
			$spheres["$outDir/{$biome}_{$model}.webp"]	= array($biomeColors[$biome], $biome.' '.$model);
		}
	}
	$spheres[$outDir.'/sphere_generic.webp']	= array($biomeColors['generic'], 'generic');
	foreach($spheres as $file => $sphere)
	{
		if(is_file($file) && !$forceSpheres)
		{
			$skipped++;
			continue;
		}
		pvSave(pvSphere($sphereSize, $sphere[0], $sphere[1]), $file, $quality);
		$count++;
	}
}

if(in_array('template', $groups))
{
	// Scene 1200x1200 (100 % = 1200 px): dark space, generic sphere at sphereDiameter, Orbitalringe, Netzlinien and
	// Stadtknoten slots with the projected T1 (dashed) and T5 (solid) diameter, as drawn by scripts/game/overview.js.
	$px		= $sphereSize / 100;
	$img	= imagecreatetruecolor($sphereSize, $sphereSize);
	imagefill($img, 0, 0, imagecolorallocate($img, 8, 11, 22));
	$sphere	= pvSphere($sphereSize, $biomeColors['generic'], '', $config['scene']['sphereDiameter'] / 100);
	imagecopy($img, $sphere, 0, 0, 0, 0, $sphereSize, $sphereSize);
	imagedestroy($sphere);

	$white		= array(255, 255, 255);
	$hex		= function($colour) use ($img) {
		return imagecolorallocate($img, hexdec(substr($colour, 1, 2)), hexdec(substr($colour, 3, 2)), hexdec(substr($colour, 5, 2)));
	};
	// Ellipse centred at (cx, cy) with semi-axes a (along angle) and b, as a polyline (GD has no rotated ellipse).
	$ellipse	= function($cx, $cy, $a, $b, $angle, $color, $dashed = false) use ($img) {
		$steps	= 120;
		for($i = 0; $i < $steps; $i++)
		{
			if($dashed && $i % 4 >= 2)
			{
				continue;
			}
			$p	= array();
			foreach(array($i, $i + 1) as $k)
			{
				$t		= 2 * M_PI * $k / $steps;
				$x		= $a * cos($t);
				$y		= $b * sin($t);
				$p[]	= array($cx + $x * cos($angle) - $y * sin($angle), $cy + $x * sin($angle) + $y * cos($angle));
			}
			imageline($img, (int) $p[0][0], (int) $p[0][1], (int) $p[1][0], (int) $p[1][1], $color);
		}
	};

	imagesetthickness($img, 2);
	foreach($config['orbitSlots'] as $elementId => $ring)
	{
		$color	= $hex($config['categories'][$ring['category']]);
		$tilt	= deg2rad($ring['tilt']);
		$ellipse(50 * $px, 50 * $px, $ring['radius'] * $px, $ring['radius'] * $ring['squash'] * $px, $tilt, $color, $ring['radius'] > 43);
		pvText($img, $elementId.' r'.$ring['radius'], (50 + $ring['radius'] * cos($tilt)) * $px - 40, (50 + $ring['radius'] * sin($tilt)) * $px, 22, $white);
	}

	$line	= imagecolorallocate($img, 255, 200, 120);
	foreach($config['network'] as $pair)
	{
		$a	= $config['surfaceSlots'][$pair[0]];
		$b	= $config['surfaceSlots'][$pair[1]];
		imageline($img, (int) ($a['x'] * $px), (int) ($a['y'] * $px), (int) ($b['x'] * $px), (int) ($b['y'] * $px), $line);
	}

	// Projection as in PlanetView::projectNode: squash = sqrt(1 - r^2), short axis points away from the centre.
	$radius	= $config['scene']['sphereDiameter'] / 2;
	$tiers	= $config['nodeDiameters']['tiers'];
	foreach($config['surfaceSlots'] as $elementId => $slot)
	{
		$dx		= $slot['x'] - 50;
		$dy		= $slot['y'] - 50;
		$r		= min(1, sqrt($dx * $dx + $dy * $dy) / $radius);
		$squash	= sqrt(1 - $r * $r);
		$angle	= atan2($dy, $dx);
		$color	= $hex($config['categories'][$slot['category']]);
		$cx		= $slot['x'] * $px;
		$cy		= $slot['y'] * $px;
		$ellipse($cx, $cy, $tiers[0] / 2 * $squash * $px, $tiers[0] / 2 * $px, $angle, $color, true);
		$ellipse($cx, $cy, end($tiers) / 2 * $squash * $px, end($tiers) / 2 * $px, $angle, $color);
		imagefilledellipse($img, (int) $cx, (int) $cy, 10, 10, $color);
		pvText($img, (string) $elementId, $cx, $cy + 22, 24, $white);
	}
	pvText($img, 'slot template: Stadtknoten T1 dashed / T5 solid (projected), Netzlinien, Orbitalringe (dashed = outer)', $sphereSize / 2, 24, 16, $white);
	imagepng($img, $root.'/docs/planetview-slot-template.png', 9);
	imagedestroy($img);
}

// flush asset catalog cache
$cacheFile	= $root.'/cache/cache.planetviewAssets.php';
if(is_file($cacheFile))
{
	unlink($cacheFile);
	echo "Flushed $cacheFile\n";
}

echo "Wrote $count assets".($skipped ? ", kept $skipped existing spheres (use --force-spheres to overwrite)" : '')." (groups: ".implode(',', $groups).")\n";
