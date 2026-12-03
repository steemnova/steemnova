<?php

use PHPUnit\Framework\TestCase;

/**
 * The shipped placeholder assets cover every configured combination and are found by the service.
 */
class PlanetViewAssetsTest extends TestCase
{
	private $config;
	private $catalog;
	private $directory;

	protected function setUp(): void
	{
		$this->directory	= __DIR__.'/../../styles/resource/images/planetview';
		$this->config		= require __DIR__.'/../../includes/planetview.config.php';
		$this->catalog		= new DirectoryAssetCatalog($this->directory);
	}

	public function testEverySphereModelOfEveryBiomeIsFoundByTheService(): void
	{
		$service	= new PlanetView($this->config, $this->catalog);
		foreach($this->config['modelsPerBiome'] as $biome => $models)
		{
			for($model = 0; $model < $models; $model++)
			{
				$name	= sprintf('%splanet%02d', $biome, $model + 1);
				$view	= $service->build($name, array(), array(), array());
				$this->assertSame($biome.'_'.$model.'.webp', $view['sphere']['image'], $name);
			}
		}
	}

	public function testEveryBuildingHasAnImageForEveryTier(): void
	{
		$service	= new PlanetView($this->config, $this->catalog);
		foreach(array_keys($this->config['surfaceSlots'] + $this->config['orbitSlots']) as $elementId)
		{
			for($tier = 1; $tier <= 5; $tier++)
			{
				$this->assertTrue($this->catalog->has($elementId.'_t'.$tier.'.webp'), $elementId.'_t'.$tier);
			}
			$view	= $service->build('normaltempplanet01', array($elementId => 100), array(), array());
			foreach($view['layers'] as $layer)
			{
				if($layer['elementId'] === $elementId)
				{
					$this->assertSame($elementId.'_t5.webp', $layer['image']);
				}
			}
		}
	}

	public function testConstructionSiteMarkersAndGenericSphereExist(): void
	{
		$this->assertTrue($this->catalog->has(PlanetView::CONSTRUCTION_SITE));
		$this->assertTrue($this->catalog->has(PlanetView::ORBITAL_CONSTRUCTION_SITE));
		$this->assertTrue($this->catalog->has(PlanetView::GENERIC_SPHERE));
	}

	public function testServiceUsesTheMatchingMarkerForSurfaceAndOrbitSites(): void
	{
		$service	= new PlanetView($this->config, $this->catalog);
		$surfaceId	= array_keys($this->config['surfaceSlots'])[0];
		$orbitId	= array_keys($this->config['orbitSlots'])[0];
		$view		= $service->build('normaltempplanet01', array(), array(), array($surfaceId, $orbitId));
		$images		= array();
		foreach($view['layers'] as $layer)
		{
			$images[$layer['elementId']]	= $layer['image'];
		}
		$this->assertSame(PlanetView::CONSTRUCTION_SITE, $images[$surfaceId]);
		$this->assertSame(PlanetView::ORBITAL_CONSTRUCTION_SITE, $images[$orbitId]);
	}

	public function testMegastructuresAndMarkersAre512SquareWebp(): void
	{
		$files	= array(PlanetView::CONSTRUCTION_SITE, PlanetView::ORBITAL_CONSTRUCTION_SITE);
		foreach(array_keys($this->config['surfaceSlots'] + $this->config['orbitSlots']) as $elementId)
		{
			for($tier = 1; $tier <= 5; $tier++)
			{
				$files[]	= $elementId.'_t'.$tier.'.webp';
			}
		}
		foreach($files as $file)
		{
			$info	= getimagesize($this->directory.'/'.$file);
			$this->assertSame(array(512, 512, 'image/webp'), array($info[0], $info[1], $info['mime']), $file);
		}
	}

	public function testSpheresAre1200SquareWebp(): void
	{
		$info	= getimagesize($this->directory.'/normaltemp_0.webp');
		$this->assertSame(array(1200, 1200), array($info[0], $info[1]));
		$this->assertSame('image/webp', $info['mime']);
	}
}
