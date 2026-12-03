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
 * Planetview configuration (see docs/specs/planetview.md).
 *
 * slots:          element id => position of the slot centre in percent of the square scene (x, y).
 *                 Placeholder values; all inside the sphere (centre 50/50, radius < 45).
 * tierThresholds: minimum level for tier 1..5.
 * tierOverrides:  element id => own thresholds for tier 1..5.
 * modelsPerBiome: number of base sphere models per biome.
 *
 * Asset names: {elementId}_t{tier}.webp, {biome}_{model}.webp,
 * PlanetView::CONSTRUCTION_SITE, PlanetView::GENERIC_SPHERE.
 */

return array(
	'slots'				=> array(
		1	=> array('x' => 32, 'y' => 30),	// metal mine
		2	=> array('x' => 50, 'y' => 24),	// crystal mine
		3	=> array('x' => 68, 'y' => 30),	// deuterium synthesizer
		4	=> array('x' => 24, 'y' => 46),	// solar plant
		12	=> array('x' => 76, 'y' => 46),	// fusion reactor
		14	=> array('x' => 40, 'y' => 42),	// robot factory
		15	=> array('x' => 60, 'y' => 42),	// nanite factory
		21	=> array('x' => 50, 'y' => 55),	// shipyard
		31	=> array('x' => 34, 'y' => 60),	// research lab
		6	=> array('x' => 66, 'y' => 60),	// university
		22	=> array('x' => 26, 'y' => 66),	// metal storage
		23	=> array('x' => 42, 'y' => 72),	// crystal storage
		24	=> array('x' => 58, 'y' => 72),	// deuterium tank
		34	=> array('x' => 74, 'y' => 66),	// alliance depot
		33	=> array('x' => 50, 'y' => 82),	// terraformer
		44	=> array('x' => 64, 'y' => 80),	// missile silo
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
