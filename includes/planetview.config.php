<?php

/**
 *  2Moons 
 *   by Jan-Otto Kröpke 2009-2016
 *
 * For the full copyright and license information, please view the LICENSE
 *
 * @package 2Moons
 * @author Jan-Otto Kröpke <slaver7@gmail.com>
 * @copyright 2009 Lucky
 * @copyright 2016 Jan-Otto Kröpke <slaver7@gmail.com>
 * @licence MIT
 * @version 1.8.0
 * @link https://github.com/jkroepke/2Moons
 */
/**
 * Planetview configuration (see docs/specs/planetview.md, CONTEXT.md).
 *
 * All lengths are percent of the square scene (width = height = 100).
 *
 * scene.sphereDiameter: diameter of the centred sphere (sphere centre 50/50).
 * scene.tiltDamping:    factor applied to the real surface angle for the tilt of a Megastruktur
 *                       on a Oberflächen-Slot (tilt = asin((x - 50) / radius) * factor, in degrees).
 * surfaceSlots:         element id => centre of the Oberflächen-Slot (x, y), inside the sphere.
 * orbits:               name => radius (horizontal semi-axis of the orbit ellipse), squash (height / width
 *                       of the ellipse, shared orbit plane), period (seconds per revolution).
 * orbitSlots:           element id => orbit name and phase (start offset, fraction of a revolution 0..1).
 *                       Every building has exactly one slot: either in surfaceSlots or in orbitSlots.
 * sizes:                slot type (surface|orbit) => rendered width per tier 1..5 ('tiers') and of the
 *                       Bauplatz marker ('site').
 * tierThresholds:       minimum level for tier 1..5.
 * tierOverrides:        element id => own thresholds for tier 1..5.
 * modelsPerBiome:       number of base sphere models per biome.
 *
 * Placement in the scene (square images, width = size): a Oberflächen-Megastruktur stands with the
 * bottom centre of its image on the slot and is rotated by its tilt around that point; an
 * Orbit-Megastruktur is centred on its orbit position. Orbit radius + half the largest orbit size
 * must stay within 50 so nothing is clipped by the scene (see PlanetViewConfigTest).
 *
 * Asset names: {elementId}_t{tier}.webp, {biome}_{model}.webp, PlanetView::CONSTRUCTION_SITE,
 * PlanetView::ORBITAL_CONSTRUCTION_SITE, PlanetView::GENERIC_SPHERE.
 */

return array(
	'scene'				=> array(
		'sphereDiameter'	=> 70,
		'tiltDamping'		=> 0.5,
	),
	'surfaceSlots'		=> array(
		1	=> array('x' => 36, 'y' => 34),	// metal mine
		2	=> array('x' => 50, 'y' => 28),	// crystal mine
		3	=> array('x' => 64, 'y' => 34),	// deuterium synthesizer
		14	=> array('x' => 28, 'y' => 47),	// robot factory
		31	=> array('x' => 42, 'y' => 45),	// research lab
		6	=> array('x' => 58, 'y' => 45),	// university
		12	=> array('x' => 72, 'y' => 47),	// fusion reactor
		22	=> array('x' => 34, 'y' => 60),	// metal storage
		23	=> array('x' => 50, 'y' => 58),	// crystal storage
		24	=> array('x' => 66, 'y' => 60),	// deuterium tank
		33	=> array('x' => 42, 'y' => 72),	// terraformer
		44	=> array('x' => 58, 'y' => 72),	// missile silo
	),
	'orbits'			=> array(
		'inner'	=> array('radius' => 38, 'squash' => 0.38, 'period' => 50),
		'outer'	=> array('radius' => 41, 'squash' => 0.38, 'period' => 75),
	),
	'orbitSlots'		=> array(
		4	=> array('orbit' => 'inner', 'phase' => 0.0),	// solar plant (orbital solar sail)
		15	=> array('orbit' => 'inner', 'phase' => 0.5),	// nanite factory
		21	=> array('orbit' => 'outer', 'phase' => 0.25),	// shipyard
		34	=> array('orbit' => 'outer', 'phase' => 0.75),	// alliance depot
	),
	'sizes'				=> array(
		'surface'	=> array('tiers' => array(12, 14.5, 17, 19.5, 22), 'site' => 12),
		'orbit'		=> array('tiers' => array(10, 12, 14, 16, 18), 'site' => 12),
	),
	'tierThresholds'	=> array(1, 5, 10, 15, 20),
	'tierOverrides'		=> array(
		6	=> array(1, 2, 3, 5, 8),		// university
		15	=> array(1, 2, 4, 6, 10),		// nanite factory
		33	=> array(1, 2, 4, 6, 10),		// terraformer
	),
	'modelsPerBiome'	=> array(
		'trocken'		=> 3,
		'wuesten'		=> 2,
		'dschjungel'	=> 3,
		'normaltemp'	=> 3,
		'wasser'		=> 3,
		'eis'			=> 2,
		'gas'			=> 2,
	),
);
