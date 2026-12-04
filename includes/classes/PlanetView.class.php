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
 * Pure view-model builder for the planet view (no DB, Smarty or filesystem access).
 */
class PlanetView
{
	const FALLBACK_BIOME	= 'normaltemp';
	const GENERIC_SPHERE	= 'sphere_generic.webp';
	const SLOT_SURFACE		= 'surface';
	const SLOT_ORBIT		= 'orbit';
	const SPHERE_Z_INDEX	= 0;
	const GAS_BIOME			= 'gas';

	private $config;
	private $catalog;

	public function __construct(array $config, PlanetViewAssetCatalog $catalog)
	{
		$this->config	= $config;
		$this->catalog	= $catalog;
	}

	/**
	 * @param array $urbanization planetId, fieldsUsed, fieldsMax (maximum fields incl. Terraformer, computed by the caller)
	 */
	public function build($imageName, array $levels, array $queuedElementIds, array $accessibleElementIds, array $urbanization = array())
	{
		list($biome, $model)	= $this->parseImageName($imageName);

		return array(
			'scene'				=> array(
				'sphereDiameter'	=> $this->config['scene']['sphereDiameter'],
			),
			'sphere'			=> array(
				'biome'	=> $biome,
				'model'	=> $model,
				'image'	=> $this->sphereImage($biome, $model),
				'zIndex'	=> self::SPHERE_Z_INDEX,
			),
			'categories'		=> $this->config['categories'],
			'megastructures'	=> $this->buildMegastructures($levels, $queuedElementIds, $accessibleElementIds),
			'network'			=> $this->buildNetwork($levels),
			'urbanization'		=> $this->buildUrbanization($urbanization, $biome, $levels),
		);
	}

	/**
	 * Urbanisierung. A fixed, seeded candidate set of Nebenknoten (independent of the Grad) is ordered by
	 * distance to the nearest built Stadtknoten (plus jitter); the Darstellungsstärke selects a prefix of
	 * that order. So the city grows outward from the Stadtknoten and a higher Grad keeps all lower-Grad nodes.
	 */
	private function buildUrbanization(array $input, $biome, array $levels)
	{
		$config	= $this->config['urbanization'];
		$used	= isset($input['fieldsUsed']) ? (float) $input['fieldsUsed'] : 0.0;
		$max	= isset($input['fieldsMax']) ? (float) $input['fieldsMax'] : 0.0;
		$degree	= $max > 0 ? max(0.0, min(1.0, $used / $max)) : 0.0;

		$strength	= $degree > 0 ? pow($degree, $config['exponent']) : 0.0;
		$gas		= $biome === self::GAS_BIOME;

		$seeds	= $this->builtStadtknotenPositions($levels);
		$count	= (int) round($config['maxNodes'] * $strength);
		$nodes	= $count > 0
			? array_slice($this->nebenknotenCandidates($config, isset($input['planetId']) ? (int) $input['planetId'] : 0, $seeds), 0, $count)
			: array();

		$factor	= $gas ? $config['gasFactor'] : 1.0;
		foreach($nodes as $index => $node)
		{
			$nodes[$index]['brightness']	= round($node['brightness'] * $factor, 3);
		}

		return array(
			'degree'	=> $degree,
			'strength'	=> $strength,
			'gas'		=> $gas,
			'tint'		=> !$gas,
			'nodes'		=> $nodes,
			'lines'		=> $this->urbanLines($nodes, $seeds, $config),
		);
	}

	/**
	 * @return array[] x, y of every built Stadtknoten (Stufe >= 1); the sphere centre if none is built
	 */
	private function builtStadtknotenPositions(array $levels)
	{
		$seeds	= array();
		foreach($this->config['surfaceSlots'] as $elementId => $slot)
		{
			if(isset($levels[$elementId]) && (int) $levels[$elementId] >= 1)
			{
				$seeds[]	= array('x' => $slot['x'], 'y' => $slot['y']);
			}
		}
		return $seeds ? $seeds : array(array('x' => 50, 'y' => 50));
	}

	private function nebenknotenCandidates(array $config, $planetId, array $seeds)
	{
		$random	= new PlanetViewRandom($planetId);
		$radius	= $this->config['scene']['sphereDiameter'] / 2;

		$nature	= array();
		for($i = 0; $i < $config['natureSpots']; $i++)
		{
			$nature[]	= $this->pointInDisc($random, $radius * 0.85);
		}
		$natureRadius	= $config['natureRadius'] * $radius;

		$candidates	= array();
		for($attempt = 0; count($candidates) < $config['maxNodes'] && $attempt < $config['maxNodes'] * 20; $attempt++)
		{
			$point		= $this->pointInDisc($random, $radius * $config['coverage']);
			$size		= $config['nodeSize'][0] + $random->next() * ($config['nodeSize'][1] - $config['nodeSize'][0]);
			$brightness	= $config['nodeBrightness'][0] + $random->next() * ($config['nodeBrightness'][1] - $config['nodeBrightness'][0]);
			$jitter		= $random->next();
			if($this->nearestDistance($point, $nature) < $natureRadius)
			{
				continue;
			}
			$candidates[]	= array(
				'score'		=> $this->nearestDistance($point, $seeds) / $radius + 0.35 * $jitter,
				'node'		=> array(
					'x'				=> round($point['x'], 2),
					'y'				=> round($point['y'], 2),
					'size'			=> round($size, 2),
					'brightness'	=> $brightness,
				),
			);
		}

		usort($candidates, function($a, $b) {
			return $a['score'] < $b['score'] ? -1 : ($a['score'] > $b['score'] ? 1 : 0);
		});
		return array_map(function($candidate) { return $candidate['node']; }, $candidates);
	}

	/**
	 * Fine lines: each Nebenknoten to its nearest neighbours and to the nearest built Stadtknoten,
	 * only if shorter than lineLength. Endpoints in scene percent.
	 */
	private function urbanLines(array $nodes, array $seeds, array $config)
	{
		$lines	= array();
		$seen	= array();
		foreach($nodes as $i => $node)
		{
			$distances	= array();
			foreach($nodes as $j => $other)
			{
				if($i !== $j)
				{
					$distances[$j]	= $this->distance($node, $other);
				}
			}
			asort($distances);
			foreach(array_slice($distances, 0, $config['linesPerNode'], true) as $j => $length)
			{
				$key	= min($i, $j).'-'.max($i, $j);
				if($length <= $config['lineLength'] && !isset($seen[$key]))
				{
					$seen[$key]	= true;
					$lines[]	= $this->line($node, $nodes[$j]);
				}
			}

			$nearestSeed	= null;
			foreach($seeds as $seed)
			{
				if($nearestSeed === null || $this->distance($node, $seed) < $this->distance($node, $nearestSeed))
				{
					$nearestSeed	= $seed;
				}
			}
			if($this->distance($node, $nearestSeed) <= $config['lineLength'])
			{
				$lines[]	= $this->line($node, $nearestSeed);
			}
		}
		return $lines;
	}

	private function line(array $a, array $b)
	{
		return array('x1' => $a['x'], 'y1' => $a['y'], 'x2' => $b['x'], 'y2' => $b['y']);
	}

	private function pointInDisc(PlanetViewRandom $random, $radius)
	{
		$r		= $radius * sqrt($random->next());
		$angle	= 2 * M_PI * $random->next();
		return array('x' => 50 + $r * cos($angle), 'y' => 50 + $r * sin($angle));
	}

	private function nearestDistance(array $point, array $points)
	{
		$nearest	= INF;
		foreach($points as $other)
		{
			$nearest	= min($nearest, $this->distance($point, $other));
		}
		return $nearest;
	}

	private function distance(array $a, array $b)
	{
		return sqrt(pow($a['x'] - $b['x'], 2) + pow($a['y'] - $b['y'], 2));
	}

	/**
	 * Netzlinien: configured neighbour pairs whose both Stadtknoten are built (Stufe >= 1).
	 */
	private function buildNetwork(array $levels)
	{
		$network	= array();
		foreach($this->config['network'] as $pair)
		{
			list($a, $b)	= $pair;
			if(isset($levels[$a], $levels[$b]) && (int) $levels[$a] >= 1 && (int) $levels[$b] >= 1)
			{
				$network[]	= array($a, $b);
			}
		}
		return $network;
	}

	private function buildMegastructures(array $levels, array $queuedElementIds, array $accessibleElementIds)
	{
		$queued		= array_flip(array_map('intval', $queuedElementIds));
		$accessible	= array_flip(array_map('intval', $accessibleElementIds));

		$slots	= array();
		foreach($this->config['surfaceSlots'] as $elementId => $slot)
		{
			$slots[$elementId]	= array(self::SLOT_SURFACE, $slot);
		}
		foreach($this->config['orbitSlots'] as $elementId => $slot)
		{
			$slots[$elementId]	= array(self::SLOT_ORBIT, $slot);
		}

		$megastructures	= array();
		foreach($slots as $elementId => $typedSlot)
		{
			list($slotType, $slot)	= $typedSlot;
			$level				= isset($levels[$elementId]) ? (int) $levels[$elementId] : 0;
			$underConstruction	= isset($queued[$elementId]);
			$constructionSite	= $level === 0 && ($underConstruction || isset($accessible[$elementId]));

			// Stufe 0 without prerequisites and not in the queue: no Megastruktur at all
			if($level === 0 && !$constructionSite)
			{
				continue;
			}

			$tier			= $this->tierFor($elementId, $level);
			$megastructure	= array(
				'elementId'			=> $elementId,
				'slotType'			=> $slotType,
				'category'			=> $slot['category'],
				'level'				=> $level,
				'tier'				=> $tier,
				'underConstruction'	=> $underConstruction,
				'constructionSite'	=> $constructionSite,
			);

			if($slotType === self::SLOT_SURFACE)
			{
				$megastructure	+= $this->stadtknoten($slot, $tier, $constructionSite);
			}
			else
			{
				// Orbitalring: own ring per building; a Bauplatz ring carries no traffic
				$megastructure	+= array(
					'radius'	=> $slot['radius'],
					'squash'	=> $slot['squash'],
					'tilt'		=> $slot['tilt'],
					'period'	=> $slot['period'],
					'phase'		=> $slot['phase'],
					'traffic'	=> $constructionSite ? 0 : $this->config['traffic'][$tier - 1],
				);
			}

			$megastructures[]	= $megastructure;
		}
		return $megastructures;
	}

	/**
	 * Stadtknoten lying flat on the sphere, projected as an ellipse: the short axis points radially
	 * away from the sphere centre and shrinks to squash = sqrt(1 - r^2), r = distance / sphere radius.
	 * rotation = direction of the short axis in degrees, screen coordinates (y down):
	 * 0 = right of centre, 90 = below, -90 = above, 180 = left (range -180..180, 0 in the centre).
	 */
	private function stadtknoten(array $slot, $tier, $constructionSite)
	{
		$diameters	= $this->config['nodeDiameters'];
		$radius		= $this->config['scene']['sphereDiameter'] / 2;
		$dx			= $slot['x'] - 50;
		$dy			= $slot['y'] - 50;
		$r			= min(1, sqrt($dx * $dx + $dy * $dy) / $radius);

		return array(
			'x'			=> $slot['x'],
			'y'			=> $slot['y'],
			'diameter'	=> $constructionSite ? $diameters['site'] : $diameters['tiers'][$tier - 1],
			'squash'	=> round(sqrt(1 - $r * $r), 4),
			'rotation'	=> ($dx == 0 && $dy == 0) ? 0.0 : round(rad2deg(atan2($dy, $dx)), 2),
			'zIndex'	=> self::SPHERE_Z_INDEX + 1 + (int) round($slot['y'] * 10),
		);
	}

	private function tierFor($elementId, $level)
	{
		$thresholds	= isset($this->config['tierOverrides'][$elementId])
			? $this->config['tierOverrides'][$elementId]
			: $this->config['tierThresholds'];

		$tier	= 0;
		foreach($thresholds as $index => $minLevel)
		{
			if($level >= $minLevel)
			{
				$tier	= $index + 1;
			}
		}
		return $tier;
	}

	private function sphereImage($biome, $model)
	{
		foreach(array($biome.'_'.$model.'.webp', $biome.'_0.webp', self::GENERIC_SPHERE) as $fileName)
		{
			if($this->catalog->has($fileName))
			{
				return $fileName;
			}
		}
		return null;
	}

	private function parseImageName($imageName)
	{
		$models	= $this->config['modelsPerBiome'];
		if(!is_string($imageName)
			|| !preg_match('/^([a-z]+)planet(\d+)$/', $imageName, $match)
			|| !isset($models[$match[1]])
			|| (int) $match[2] < 1)
		{
			return array(self::FALLBACK_BIOME, 0);
		}

		return array($match[1], ((int) $match[2] - 1) % $models[$match[1]]);
	}
}

/**
 * Seedable xorshift32 PRNG (no global state like mt_rand), deterministic per planet.
 */
class PlanetViewRandom
{
	const MASK	= 0xFFFFFFFF;

	private $state;

	public function __construct($seed)
	{
		$state			= ((int) $seed * 2654435761 + 0x9E3779B9) & self::MASK;
		$this->state	= $state === 0 ? 0x6D2B79F5 : $state;
	}

	/**
	 * @return float 0 <= x < 1
	 */
	public function next()
	{
		$x	= $this->state;
		$x	^= ($x << 13) & self::MASK;
		$x	^= $x >> 17;
		$x	^= ($x << 5) & self::MASK;
		$this->state	= $x & self::MASK;
		return $this->state / 4294967296;
	}
}
