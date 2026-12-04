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
 * Planetview configuration (see docs/specs/planetview.md, CONTEXT.md, docs/adr/0001-procedural-svg-megastructures.md).
 *
 * All lengths are percent of the square scene (width = height = 100, SVG viewBox 0 0 100 100).
 * Megastrukturen are drawn procedurally as SVG; the only image assets are the spheres.
 *
 * scene.sphereDiameter: diameter of the centred sphere (sphere centre 50/50).
 * categories:           Kategorie => glow colour (#rrggbb).
 * surfaceSlots:         element id => Stadtknoten: centre x, y (inside the sphere) and category.
 *                       The service projects the node: squash = sqrt(1 - r^2) (r = distance to the sphere
 *                       centre / sphere radius), rotation = direction of the short axis in degrees
 *                       (0 = right, 90 = below, -90 = above, 180 = left), zIndex from y.
 * orbitSlots:           element id => Orbitalring (one ring per building): category, radius (horizontal
 *                       semi-axis, outside the sphere, at most 48 so stroke and glow stay in the scene),
 *                       squash (height / width, 0.35..0.4), tilt (rotation of the ellipse in degrees,
 *                       distinct per ring), period (seconds per revolution of the traffic), phase (start
 *                       offset, fraction of a revolution 0..1).
 *                       Every building has exactly one slot: either in surfaceSlots or in orbitSlots.
 * network:              Netzlinien: pairs of surfaceSlots element ids (neighbours, 1..3 per Stadtknoten).
 *                       Only pairs whose both buildings are built (Stufe >= 1) are drawn.
 * nodeDiameters:        Stadtknoten diameter per tier 1..5 ('tiers') and for the Bauplatz ('site').
 * traffic:              number of traffic lights on an Orbitalring per tier 1..5 (Bauplatz: none).
 * tierThresholds:       minimum level for tier 1..5.
 * tierOverrides:        element id => own thresholds for tier 1..5.
 * modelsPerBiome:       number of base sphere models per biome.
 * urbanization:         Urbanisierung (Urbanisierungsgrad = fieldsUsed / fieldsMax, clamped 0..1):
 *   exponent            Darstellungsstärke = Grad ^ exponent (0.5 = square-root curve).
 *   maxNodes            number of Nebenknoten at Darstellungsstärke 1 (count = round(maxNodes * strength)).
 *   coverage            fraction of the sphere radius Nebenknoten may occupy (keeps the atmosphere rim free).
 *   natureSpots         number of deterministic nature patches that never get Nebenknoten.
 *   natureRadius        radius of a nature patch as fraction of the sphere radius.
 *   nodeSize            [min, max] Nebenknoten diameter in percent of the scene.
 *   nodeBrightness      [min, max] Nebenknoten opacity 0..1 (before gasFactor).
 *   lineLength          maximum length of a fine line (percent of the scene).
 *   linesPerNode        lines from each Nebenknoten to its nearest neighbours.
 *   gasFactor           gas giants: multiplier for Nebenknoten / line brightness (no tint).
 *
 * Asset names (spheres only): {biome}_{model}.webp, PlanetView::GENERIC_SPHERE.
 */

return array(
	'scene'				=> array(
		'sphereDiameter'	=> 70,
	),
	'categories'		=> array(
		'resources'		=> '#ffb02e',	// amber
		'energy'		=> '#ffd86b',	// pale yellow
		'storage'		=> '#c99a52',	// muted amber
		'production'	=> '#ff6a3d',	// orange-red
		'research'		=> '#4fd8ff',	// cyan
		'military'		=> '#ff3b3b',	// red
		'alliance'		=> '#b07cff',	// violet
	),
	'surfaceSlots'		=> array(
		6	=> array('x' => 52, 'y' => 22, 'category' => 'research'),	// university
		31	=> array('x' => 32, 'y' => 30, 'category' => 'research'),	// research lab
		23	=> array('x' => 70, 'y' => 30, 'category' => 'storage'),	// crystal storage
		1	=> array('x' => 41, 'y' => 42, 'category' => 'resources'),	// metal mine
		2	=> array('x' => 59, 'y' => 40, 'category' => 'resources'),	// crystal mine
		14	=> array('x' => 22, 'y' => 52, 'category' => 'production'),	// robot factory
		3	=> array('x' => 50, 'y' => 58, 'category' => 'resources'),	// deuterium synthesizer
		12	=> array('x' => 78, 'y' => 54, 'category' => 'energy'),	// fusion reactor
		22	=> array('x' => 30, 'y' => 68, 'category' => 'storage'),	// metal storage
		33	=> array('x' => 44, 'y' => 78, 'category' => 'production'),	// terraformer
		44	=> array('x' => 62, 'y' => 76, 'category' => 'military'),	// missile silo
		24	=> array('x' => 68, 'y' => 70, 'category' => 'storage'),	// deuterium tank
	),
	'orbitSlots'		=> array(
		4	=> array('category' => 'energy', 'radius' => 38, 'squash' => 0.38, 'tilt' => -8, 'period' => 40, 'phase' => 0.0),	// solar plant
		15	=> array('category' => 'production', 'radius' => 41.5, 'squash' => 0.36, 'tilt' => 5, 'period' => 55, 'phase' => 0.3),	// nanite factory
		21	=> array('category' => 'production', 'radius' => 45, 'squash' => 0.37, 'tilt' => -3, 'period' => 70, 'phase' => 0.6),	// shipyard
		34	=> array('category' => 'alliance', 'radius' => 48, 'squash' => 0.35, 'tilt' => 10, 'period' => 90, 'phase' => 0.85),	// alliance depot
	),
	'network'			=> array(
		array(31, 6), array(6, 23), array(31, 1), array(23, 2),
		array(14, 1), array(1, 2), array(2, 12),
		array(14, 22), array(12, 24), array(22, 3), array(3, 24),
		array(22, 33), array(24, 44), array(33, 44),
	),
	'nodeDiameters'		=> array('tiers' => array(6, 7.5, 9.5, 11.5, 13), 'site' => 5),
	'traffic'			=> array(1, 2, 3, 5, 8),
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
		'normaltemp'	=> 2,
		'wasser'		=> 3,
		'eis'			=> 2,
		'gas'			=> 2,
	),
	'urbanization'		=> array(
		'exponent'			=> 0.5,
		'maxNodes'			=> 180,
		'coverage'			=> 0.96,
		'natureSpots'		=> 5,
		'natureRadius'		=> 0.12,
		'nodeSize'			=> array(0.5, 1.6),
		'nodeBrightness'	=> array(0.2, 0.6),
		'lineLength'		=> 8,
		'linesPerNode'		=> 2,
		'gasFactor'			=> 0.5,
	),
);
