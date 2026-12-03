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
			'sphere'	=> array(
				'biome'	=> $biome,
				'model'	=> $model,
				'image'	=> $this->sphereImage($biome, $model),
				'zIndex'	=> self::SPHERE_Z_INDEX,
			),
			'layers'	=> $this->buildLayers($levels, $queuedElementIds, $accessibleElementIds),
		);
	}

	private function buildLayers(array $levels, array $queuedElementIds, array $accessibleElementIds)
	{
		$queued		= array_flip(array_map('intval', $queuedElementIds));
		$accessible	= array_flip(array_map('intval', $accessibleElementIds));

		$layers	= array();
		foreach($this->config['slots'] as $elementId => $slot)
		{
			$level				= isset($levels[$elementId]) ? (int) $levels[$elementId] : 0;
			$tier				= $this->tierFor($elementId, $level);
			$underConstruction	= isset($queued[$elementId]);
			$constructionSite	= $level === 0 && ($underConstruction || isset($accessible[$elementId]));

			if($constructionSite)
			{
				$image	= $this->catalog->has(self::CONSTRUCTION_SITE) ? self::CONSTRUCTION_SITE : null;
			}
			else
			{
				$image	= $this->tierImage($elementId, $tier);
			}

			$layers[]	= array(
				'elementId'			=> $elementId,
				'image'				=> $image,
				'x'					=> $slot['x'],
				'y'					=> $slot['y'],
				'zIndex'			=> self::SPHERE_Z_INDEX + 1 + (int) round($slot['y'] * 10),
				'level'				=> $level,
				'tier'				=> $tier,
				'underConstruction'	=> $underConstruction,
				'constructionSite'	=> $constructionSite,
			);
		}
		return $layers;
	}

	private function tierImage($elementId, $tier)
	{
		for(; $tier > 0; $tier--)
		{
			$fileName	= $elementId.'_t'.$tier.'.webp';
			if($this->catalog->has($fileName))
			{
				return $fileName;
			}
		}
		return null;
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
