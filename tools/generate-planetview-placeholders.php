<?php
/**
 * Generates the planetview placeholder assets (see docs/planetview-assets.md).
 *
 * Usage (from the repo root):
 *   php tools/generate-planetview-placeholders.php                       all groups (spheres: only missing files)
 *   php tools/generate-planetview-placeholders.php --only=buildings,markers
 *   php tools/generate-planetview-placeholders.php --only=spheres --force-spheres
 *
 * Groups (written into styles/resource/images/planetview/ unless noted):
 *   buildings  {elementId}_t{tier}.webp     512x512 Megastruktur placeholder per building and tier, overwritten.
 *              Oberfläche: anchor = bottom centre of the canvas (foundation + contact shadow there, building grows up).
 *              Orbit: anchor = canvas centre (floating station, no shadow).
 *   markers    construction_site.webp, orbital_construction_site.webp   512x512, overwritten.
 *   template   docs/planetview-slot-template.png (scene with sphere, slots and orbits from the config), overwritten.
 *   spheres    {biome}_{model}.webp, sphere_generic.webp   1200x1200. PROTECTED: only missing files are written,
 *              existing spheres (real art) are kept unless --force-spheres is given.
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
$canvas		= 512;
$quality	= 80;

$allGroups		= array('buildings', 'markers', 'template', 'spheres');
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

function pvHsv($h, $s, $v)
{
	$c	= $v * $s;
	$x	= $c * (1 - abs(fmod($h / 60, 2) - 1));
	$m	= $v - $c;
	$map	= array(array($c, $x, 0), array($x, $c, 0), array(0, $c, $x), array(0, $x, $c), array($x, 0, $c), array($c, 0, $x));
	list($r, $g, $b)	= $map[(int) ($h / 60) % 6];
	return array((int) (($r + $m) * 255), (int) (($g + $m) * 255), (int) (($b + $m) * 255));
}

/** Soft glow: concentric translucent circles. */
function pvGlow($img, $x, $y, $radius, array $rgb)
{
	for($r = $radius; $r > 0; $r -= max(1, (int) ($radius / 6)))
	{
		imagefilledellipse($img, (int) $x, (int) $y, 2 * $r, 2 * $r, pvColor($img, $rgb, (int) (90 + 30 * $r / $radius)));
	}
	imagefilledellipse($img, (int) $x, (int) $y, max(2, (int) ($radius * 0.5)), max(2, (int) ($radius * 0.5)), pvColor($img, array(255, 255, 255)));
}

function pvPoly($img, array $points, $color, $filled = true)
{
	$flat	= array();
	foreach($points as $p)
	{
		$flat[]	= (int) round($p[0]);
		$flat[]	= (int) round($p[1]);
	}
	$filled ? imagefilledpolygon($img, $flat, $color) : imagepolygon($img, $flat, $color);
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

/**
 * Oberflächen-Megastruktur placeholder: hex foundation + contact shadow at the bottom centre, hard metal
 * silhouette growing up, glowing accents. Variant (0..3) gives each building its own silhouette; tier 1 is
 * core + scaffold of the final outline, tier 5 is complete and lit.
 */
function pvSurfaceMegastructure($s, $variant, array $accent, $tier, $label)
{
	$img	= pvCanvas($s);
	$cx		= $s / 2;
	$metal	= array(150, 160, 175);
	$dark	= array(45, 50, 62);
	$frame	= array(230, 190, 60);
	$done	= ($tier - 1) / 4; // 0 = Kern/Gerüst, 1 = vollendet

	// contact shadow on the planet (only surface), touching the bottom edge
	for($i = 0; $i < 6; $i++)
	{
		imagefilledellipse($img, (int) $cx, $s - 22, (int) ($s * (0.86 - 0.08 * $i)), (int) (44 - 5 * $i), pvColor($img, array(0, 0, 0), 112 - 6 * $i));
	}
	// hex foundation (artificial platform)
	$fw	= $s * 0.36; $fy = $s - 30; $fh = 26;
	pvPoly($img, array(array($cx - $fw, $fy), array($cx - $fw * 0.8, $fy - $fh), array($cx + $fw * 0.8, $fy - $fh), array($cx + $fw, $fy), array($cx + $fw * 0.8, $fy + 14), array($cx - $fw * 0.8, $fy + 14)), pvColor($img, $dark));
	imagefilledrectangle($img, (int) ($cx - $fw * 0.8), (int) ($fy - $fh), (int) ($cx + $fw * 0.8), (int) ($fy - $fh + 6), pvColor($img, $metal));
	for($i = -3; $i <= 3; $i++)
	{
		imagefilledellipse($img, (int) ($cx + $i * $fw * 0.24), (int) ($fy - 4), 8, 8, pvColor($img, $accent, $tier >= 2 ? 0 : 80));
	}

	// silhouette as a stack of blocks (x-centre offset, half width, height), bottom to top
	$base	= $fy - $fh;
	$shapes	= array(
		0	=> array(array(0, 0.30, 0.18), array(0, 0.20, 0.22), array(0, 0.11, 0.22), array(0, 0.03, 0.12)),	// tower / spire
		1	=> array(array(0, 0.34, 0.12), array(-0.17, 0.09, 0.42), array(0.17, 0.09, 0.42), array(0, 0.06, 0.30)),	// twin towers + bridge core
		2	=> array(array(0, 0.33, 0.16), array(0, 0.27, 0.16), array(0, 0.18, 0.16), array(0, 0.08, 0.20)),	// stepped ziggurat / reactor
		3	=> array(array(0, 0.24, 0.14), array(-0.22, 0.07, 0.30), array(0.22, 0.07, 0.30), array(0, 0.13, 0.40)),	// silo with pylons
	);
	$shape	= $shapes[$variant % 4];
	$height	= $s * 0.62; // full height of the finished building (label stays above)
	$blocks	= array();
	$y		= $base;
	foreach($shape as $i => $b)
	{
		$h	= $b[2] * $height;
		// side pylons start at the base again (variants 1 and 3)
		$y0	= ($b[0] != 0) ? $base - $shape[0][2] * $height : $y;
		$blocks[]	= array($cx + $b[0] * $s - $b[1] * $s, $y0 - $h, $cx + $b[0] * $s + $b[1] * $s, $y0);
		if($b[0] == 0)
		{
			$y	= $y0 - $h;
		}
	}

	// scaffold of the final outline (fades out as the building completes)
	imagesetthickness($img, 3);
	foreach($blocks as $bl)
	{
		$col	= pvColor($img, $frame, (int) (20 + 90 * $done));
		imagerectangle($img, (int) $bl[0], (int) $bl[1], (int) $bl[2], (int) $bl[3], $col);
		if($tier < 5)
		{
			imageline($img, (int) $bl[0], (int) $bl[1], (int) $bl[2], (int) $bl[3], $col);
			imageline($img, (int) $bl[0], (int) $bl[3], (int) $bl[2], (int) $bl[1], $col);
		}
	}
	imagesetthickness($img, 1);

	// built part: core column at T1, then block by block; light from top left = right side darker
	$built	= array_slice($blocks, 0, max(1, (int) ceil(count($blocks) * $tier / 5)));
	foreach($built as $i => $bl)
	{
		$coreOnly	= $tier === 1;
		$x0	= $bl[0]; $x1 = $bl[2];
		if($coreOnly)
		{
			$mid	= ($x0 + $x1) / 2;
			$half	= ($x1 - $x0) * 0.22;
			$x0		= $mid - $half;
			$x1		= $mid + $half;
		}
		$split	= $x0 + ($x1 - $x0) * 0.62;
		imagefilledrectangle($img, (int) $x0, (int) $bl[1], (int) $split, (int) $bl[3], pvColor($img, $metal));
		imagefilledrectangle($img, (int) $split, (int) $bl[1], (int) $x1, (int) $bl[3], pvColor($img, pvShade($metal, 0.55)));
		imagesetthickness($img, 3);
		imagerectangle($img, (int) $x0, (int) $bl[1], (int) $x1, (int) $bl[3], pvColor($img, array(15, 18, 25)));
		imagesetthickness($img, 1);
		// window rows / energy veins
		$rows	= max(1, (int) (($bl[3] - $bl[1]) / 22));
		for($r = 1; $r <= $rows; $r++)
		{
			$wy	= $bl[1] + ($bl[3] - $bl[1]) * $r / ($rows + 1);
			for($wx = $x0 + 10; $wx < $x1 - 10; $wx += 16)
			{
				if(((int) (($wx + $wy) / 16)) % 3 < ($tier >= 3 ? 2 : 1))
				{
					imagefilledrectangle($img, (int) $wx, (int) $wy - 2, (int) $wx + 6, (int) $wy + 2, pvColor($img, $accent));
				}
			}
		}
	}

	// position lights on top, beacon at T5
	$top	= end($built);
	pvGlow($img, ($top[0] + $top[2]) / 2, $top[1] - 6, $tier >= 4 ? 18 : 9, $accent);
	if($tier === 5)
	{
		foreach($blocks as $bl)
		{
			pvGlow($img, $bl[0] + 4, $bl[1] + 4, 8, $accent);
			pvGlow($img, $bl[2] - 4, $bl[1] + 4, 8, $accent);
		}
	}

	pvText($img, $label, $cx, 34, 44, array(255, 255, 255));
	return $img;
}

/**
 * Orbit-Megastruktur placeholder centred on the canvas, no shadow: hub, ring and sails per variant.
 * Tier 1 = hub + ring scaffold, tier 5 = complete ring, all sails, lit.
 */
function pvOrbitMegastructure($s, $variant, array $accent, $tier, $label)
{
	$img	= pvCanvas($s);
	$c		= $s / 2;
	$metal	= array(150, 160, 175);
	$frame	= array(230, 190, 60);
	$ringW	= $s * 0.80; $ringH = $s * 0.34;

	// ring: scaffold of the full ring, built arc grows with tier
	imagesetthickness($img, 4);
	imageellipse($img, (int) $c, (int) $c, (int) $ringW, (int) $ringH, pvColor($img, $frame, 60));
	imagesetthickness($img, 14);
	$arc	= (int) (360 * $tier / 5);
	if($arc > 0)
	{
		imagearc($img, (int) $c, (int) $c, (int) $ringW, (int) $ringH, 180, 180 + $arc, pvColor($img, pvShade($metal, 0.8)));
	}
	imagesetthickness($img, 3);
	imagearc($img, (int) $c, (int) $c, (int) $ringW, (int) $ringH, 180, 180 + $arc, pvColor($img, $accent, $tier >= 3 ? 0 : 70));
	imagesetthickness($img, 1);

	// sails / docking arms per variant (0 = sails, 1 = docks, 2 = spokes, 3 = cargo pods)
	$arms	= array(array(-1, 0), array(1, 0), array(0, -1), array(0, 1));
	$n		= min(4, max(0, $tier - 1));
	for($i = 0; $i < $n; $i++)
	{
		list($dx, $dy)	= $arms[$i];
		$ex	= $c + $dx * $ringW * 0.48; $ey = $c + $dy * $ringH * 0.42;
		imagesetthickness($img, 6);
		imageline($img, (int) $c, (int) $c, (int) $ex, (int) $ey, pvColor($img, pvShade($metal, 0.7)));
		imagesetthickness($img, 1);
		if($variant % 4 === 0 && $dy === 0)
		{
			// large solar sails left/right of the ring
			$sx	= $c + $dx * $s * 0.30;
			pvPoly($img, array(array($sx, $c - $s * 0.22), array($sx + $dx * $s * 0.16, $c - $s * 0.16), array($sx + $dx * $s * 0.16, $c + $s * 0.16), array($sx, $c + $s * 0.22)), pvColor($img, array(40, 70, 140)));
			pvPoly($img, array(array($sx, $c - $s * 0.22), array($sx + $dx * $s * 0.16, $c - $s * 0.16), array($sx + $dx * $s * 0.16, $c + $s * 0.16), array($sx, $c + $s * 0.22)), pvColor($img, $accent), false);
		}
		else
		{
			imagefilledrectangle($img, (int) $ex - 16, (int) $ey - 12, (int) $ex + 16, (int) $ey + 12, pvColor($img, $metal));
			imagerectangle($img, (int) $ex - 16, (int) $ey - 12, (int) $ex + 16, (int) $ey + 12, pvColor($img, array(15, 18, 25)));
		}
		pvGlow($img, $ex, $ey, 9, $accent);
	}

	// hub (Kern), present from tier 1, grows a little
	$hub	= $s * (0.16 + 0.02 * $tier);
	$shapes	= array(
		0	=> array(array(0, -1), array(0.87, -0.5), array(0.87, 0.5), array(0, 1), array(-0.87, 0.5), array(-0.87, -0.5)),
		1	=> array(array(-1, -0.6), array(1, -0.6), array(1, 0.6), array(-1, 0.6)),
		2	=> array(array(0, -1), array(1, 0), array(0, 1), array(-1, 0)),
		3	=> array(array(-0.6, -1), array(0.6, -1), array(1, 0), array(0.6, 1), array(-0.6, 1), array(-1, 0)),
	);
	$pts	= array();
	foreach($shapes[$variant % 4] as $p)
	{
		$pts[]	= array($c + $p[0] * $hub / 2, $c + $p[1] * $hub / 2);
	}
	pvPoly($img, $pts, pvColor($img, $metal));
	imagefilledrectangle($img, (int) $c, (int) ($c - $hub / 2), (int) ($c + $hub / 2), (int) ($c + $hub / 2), pvColor($img, pvShade($metal, 0.55), 60));
	imagesetthickness($img, 3);
	pvPoly($img, $pts, pvColor($img, array(15, 18, 25)), false);
	imagesetthickness($img, 1);
	pvGlow($img, $c, $c, $tier >= 4 ? 20 : 10, $accent);

	pvText($img, $label, $c, 34, 44, array(255, 255, 255));
	return $img;
}

/** Bauplatz marker (surface): foundation outline + scaffold, anchor bottom centre. */
function pvConstructionSite($s)
{
	$img	= pvCanvas($s);
	$cx		= $s / 2;
	$yellow	= array(240, 200, 40);
	for($i = 0; $i < 5; $i++)
	{
		imagefilledellipse($img, (int) $cx, $s - 22, (int) ($s * (0.8 - 0.08 * $i)), (int) (40 - 5 * $i), pvColor($img, array(0, 0, 0), 115 - 6 * $i));
	}
	$fw	= $s * 0.34; $fy = $s - 30;
	pvPoly($img, array(array($cx - $fw, $fy), array($cx - $fw * 0.8, $fy - 22), array($cx + $fw * 0.8, $fy - 22), array($cx + $fw, $fy), array($cx + $fw * 0.8, $fy + 12), array($cx - $fw * 0.8, $fy + 12)), pvColor($img, array(55, 60, 70)));
	imagesetthickness($img, 5);
	$top	= $s * 0.35;
	foreach(array(-0.24, -0.08, 0.08, 0.24) as $dx)
	{
		imageline($img, (int) ($cx + $dx * $s), (int) ($fy - 22), (int) ($cx + $dx * $s), (int) $top, pvColor($img, $yellow));
	}
	for($y = $fy - 22; $y > $top; $y -= 60)
	{
		imageline($img, (int) ($cx - 0.24 * $s), (int) $y, (int) ($cx + 0.24 * $s), (int) $y, pvColor($img, $yellow));
		imageline($img, (int) ($cx - 0.24 * $s), (int) $y, (int) ($cx + 0.24 * $s), (int) max($top, $y - 60), pvColor($img, $yellow, 50));
	}
	// crane
	imageline($img, (int) ($cx + 0.24 * $s), (int) $top, (int) ($cx + 0.24 * $s), (int) ($top - 70), pvColor($img, $yellow));
	imageline($img, (int) ($cx - 0.30 * $s), (int) ($top - 70), (int) ($cx + 0.34 * $s), (int) ($top - 70), pvColor($img, $yellow));
	imagesetthickness($img, 1);
	pvGlow($img, $cx + 0.24 * $s, $top - 76, 10, array(255, 80, 60));
	return $img;
}

/** Orbital marker: holographic dashed outline of a station, centred. */
function pvOrbitalConstructionSite($s)
{
	$img	= pvCanvas($s);
	$c		= $s / 2;
	$holo	= array(110, 220, 255);
	imagesetthickness($img, 5);
	for($a = 0; $a < 360; $a += 20)
	{
		imagearc($img, (int) $c, (int) $c, (int) ($s * 0.80), (int) ($s * 0.34), $a, $a + 11, pvColor($img, $holo, 20));
	}
	for($a = 0; $a < 360; $a += 30)
	{
		imagearc($img, (int) $c, (int) $c, (int) ($s * 0.24), (int) ($s * 0.24), $a, $a + 18, pvColor($img, $holo, 20));
	}
	imagesetthickness($img, 3);
	foreach(array(array(-1, 0), array(1, 0)) as $d)
	{
		for($t = 0.14; $t < 0.40; $t += 0.06)
		{
			imageline($img, (int) ($c + $d[0] * $s * $t), (int) $c, (int) ($c + $d[0] * $s * ($t + 0.03)), (int) $c, pvColor($img, $holo, 30));
		}
	}
	imagesetthickness($img, 1);
	imagefilledellipse($img, (int) $c, (int) $c, (int) ($s * 0.24), (int) ($s * 0.24), pvColor($img, $holo, 105));
	pvGlow($img, $c, $c, 12, $holo);
	return $img;
}

$count		= 0;
$skipped	= 0;
$slots		= $config['surfaceSlots'] + $config['orbitSlots'];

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

if(in_array('buildings', $groups))
{
	$variant	= 0;
	foreach($slots as $elementId => $slot)
	{
		$accent	= pvHsv(($elementId * 47) % 360, 0.55, 1.0);
		for($tier = 1; $tier <= 5; $tier++)
		{
			$label	= $elementId.' T'.$tier;
			$img	= isset($config['orbitSlots'][$elementId])
				? pvOrbitMegastructure($canvas, $variant, $accent, $tier, $label)
				: pvSurfaceMegastructure($canvas, $variant, $accent, $tier, $label);
			pvSave($img, "$outDir/{$elementId}_t{$tier}.webp", $quality);
			$count++;
		}
		$variant++;
	}
}

if(in_array('markers', $groups))
{
	pvSave(pvConstructionSite($canvas), $outDir.'/construction_site.webp', $quality);
	pvSave(pvOrbitalConstructionSite($canvas), $outDir.'/orbital_construction_site.webp', $quality);
	$count += 2;
}

if(in_array('template', $groups))
{
	// scene 1200x1200 (100 % = 1200 px): dark space, generic sphere at sphereDiameter, orbits, slots
	$px		= $sphereSize / 100;
	$img	= imagecreatetruecolor($sphereSize, $sphereSize);
	imagefill($img, 0, 0, imagecolorallocate($img, 8, 11, 22));
	$sphere	= pvSphere($sphereSize, $biomeColors['generic'], '', $config['scene']['sphereDiameter'] / 100);
	imagecopy($img, $sphere, 0, 0, 0, 0, $sphereSize, $sphereSize);
	imagedestroy($sphere);

	$cyan	= imagecolorallocate($img, 120, 200, 255);
	$red	= imagecolorallocate($img, 230, 40, 40);
	$orange	= imagecolorallocate($img, 255, 160, 40);
	$white	= array(255, 255, 255);
	imagesetthickness($img, 2);
	foreach($config['orbits'] as $name => $orbit)
	{
		$w	= 2 * $orbit['radius'] * $px;
		imageellipse($img, $sphereSize / 2, $sphereSize / 2, (int) $w, (int) ($w * $orbit['squash']), $cyan);
	}
	// orbit slots at their phase (angle = 2*PI*phase, as overview.js at t = 0), T5 square centred
	$t5	= end($config['sizes']['orbit']['tiers']) * $px;
	foreach($config['orbitSlots'] as $elementId => $slot)
	{
		$orbit	= $config['orbits'][$slot['orbit']];
		$angle	= 2 * M_PI * $slot['phase'];
		$x		= (50 + $orbit['radius'] * cos($angle)) * $px;
		$y		= (50 + $orbit['radius'] * $orbit['squash'] * sin($angle)) * $px;
		imagerectangle($img, (int) ($x - $t5 / 2), (int) ($y - $t5 / 2), (int) ($x + $t5 / 2), (int) ($y + $t5 / 2), $orange);
		imagefilledellipse($img, (int) $x, (int) $y, 14, 14, $orange);
		pvText($img, $elementId.' '.$slot['orbit'].' '.$slot['phase'], $x, $y - $t5 / 2 - 18, 26, $white);
	}
	// surface slots: anchor = bottom centre, T1 (dashed) and T5 square, rotated by the damped tilt
	$tiers	= $config['sizes']['surface']['tiers'];
	$radius	= $config['scene']['sphereDiameter'] / 2;
	foreach($config['surfaceSlots'] as $elementId => $slot)
	{
		$tilt	= deg2rad(rad2deg(asin(max(-1, min(1, ($slot['x'] - 50) / $radius)))) * $config['scene']['tiltDamping']);
		$ax		= $slot['x'] * $px;
		$ay		= $slot['y'] * $px;
		foreach(array(array($tiers[0], true), array(end($tiers), false)) as $square)
		{
			$w		= $square[0] * $px;
			$pts	= array();
			foreach(array(array(-0.5, 0), array(0.5, 0), array(0.5, -1), array(-0.5, -1)) as $p)
			{
				$dx	= $p[0] * $w; $dy = $p[1] * $w;
				$pts[]	= array($ax + $dx * cos($tilt) - $dy * sin($tilt), $ay + $dx * sin($tilt) + $dy * cos($tilt));
			}
			if($square[1])
			{
				imagesetstyle($img, array($red, $red, $red, $red, $red, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT));
				imagesetthickness($img, 1);
				pvPoly($img, $pts, IMG_COLOR_STYLED, false);
				imagesetthickness($img, 2);
			}
			else
			{
				pvPoly($img, $pts, $red, false);
			}
		}
		imagefilledellipse($img, (int) $ax, (int) $ay, 14, 14, $red);
		pvText($img, (string) $elementId, $ax, $ay + 20, 26, $white);
	}
	pvText($img, 'slot template: red = surface (anchor bottom centre, dashed T1, solid T5), orange = orbit T5', $sphereSize / 2, 24, 18, $white);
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
