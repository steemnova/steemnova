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
	const CONSTRUCTION_SITE	= 'construction_site.webp';
	const ORBITAL_CONSTRUCTION_SITE	= 'orbital_construction_site.webp';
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
			'scene'		=> array(
				'sphereDiameter'	=> $this->config['scene']['sphereDiameter'],
			),
			'sphere'	=> array(
				'biome'	=> $biome,
				'model'	=> $model,
				'image'	=> $this->sphereImage($biome, $model),
				'zIndex'	=> self::SPHERE_Z_INDEX,
			),
			'orbits'	=> $this->buildOrbits(),
			'layers'	=> $this->buildLayers($levels, $queuedElementIds, $accessibleElementIds),
		);
	}

	private function buildOrbits()
	{
		$orbits	= array();
		foreach($this->config['orbits'] as $name => $orbit)
		{
			$orbits[]	= array(
				'name'		=> $name,
				'radius'	=> $orbit['radius'],
				'squash'	=> $orbit['squash'],
				'period'	=> $orbit['period'],
			);
		}
		return $orbits;
	}

	private function buildLayers(array $levels, array $queuedElementIds, array $accessibleElementIds)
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

		$layers	= array();
		foreach($slots as $elementId => $typedSlot)
		{
			list($slotType, $slot)	= $typedSlot;
			$sizes				= $this->config['sizes'][$slotType];
			$level				= isset($levels[$elementId]) ? (int) $levels[$elementId] : 0;
			$tier				= $this->tierFor($elementId, $level);
			$underConstruction	= isset($queued[$elementId]);
			$constructionSite	= $level === 0 && ($underConstruction || isset($accessible[$elementId]));
			$size				= null;

			if($constructionSite)
			{
				// Bauplatz: scaffold on a Oberflächen-Slot, holographic outline on a Orbit-Slot
				$marker	= $slotType === self::SLOT_ORBIT ? self::ORBITAL_CONSTRUCTION_SITE : self::CONSTRUCTION_SITE;
				$image	= $this->catalog->has($marker) ? $marker : null;
				if($image !== null)
				{
					$size	= $sizes['site'];
				}
			}
			else
			{
				// size follows the image actually used (fallback tier)
				list($image, $imageTier)	= $this->tierImage($elementId, $tier);
				if($image !== null)
				{
					$size	= $sizes['tiers'][$imageTier - 1];
				}
			}

			$layer	= array(
				'elementId'			=> $elementId,
				'slotType'			=> $slotType,
				'image'				=> $image,
				'size'				=> $size,
				'level'				=> $level,
				'tier'				=> $tier,
				'underConstruction'	=> $underConstruction,
				'constructionSite'	=> $constructionSite,
			);

			if($slotType === self::SLOT_SURFACE)
			{
				$layer['x']			= $slot['x'];
				$layer['y']			= $slot['y'];
				$layer['zIndex']	= self::SPHERE_Z_INDEX + 1 + (int) round($slot['y'] * 10);
				$layer['tilt']		= $this->tiltFor($slot['x']);
			}
			else
			{
				$orbit				= $this->config['orbits'][$slot['orbit']];
				$layer['orbit']		= $slot['orbit'];
				$layer['radius']	= $orbit['radius'];
				$layer['squash']	= $orbit['squash'];
				$layer['period']	= $orbit['period'];
				$layer['phase']		= $slot['phase'];
			}

			$layers[]	= $layer;
		}
		return $layers;
	}

	/**
	 * Tilt in degrees of a Megastruktur on a Oberflächen-Slot: real surface angle from the horizontal
	 * offset to the sphere centre, damped. Negative = left of centre, positive = right.
	 */
	private function tiltFor($x)
	{
		$radius		= $this->config['scene']['sphereDiameter'] / 2;
		$offset		= max(-1, min(1, ($x - 50) / $radius));
		return round(rad2deg(asin($offset)) * $this->config['scene']['tiltDamping'], 2);
	}

	private function tierImage($elementId, $tier)
	{
		for(; $tier > 0; $tier--)
		{
			$fileName	= $elementId.'_t'.$tier.'.webp';
			if($this->catalog->has($fileName))
			{
				return array($fileName, $tier);
			}
		}
		return array(null, 0);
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
