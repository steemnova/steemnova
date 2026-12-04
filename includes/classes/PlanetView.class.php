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

	private $config;
	private $catalog;

	public function __construct(array $config, PlanetViewAssetCatalog $catalog)
	{
		$this->config	= $config;
		$this->catalog	= $catalog;
	}

	public function build($imageName, array $levels, array $queuedElementIds, array $accessibleElementIds)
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
		);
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
