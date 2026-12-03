<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PlanetViewTest extends TestCase
{
	private function config(array $overrides = array())
	{
		return array_replace(array(
			'slots'				=> array(
				1	=> array('x' => 40, 'y' => 30),
				2	=> array('x' => 60, 'y' => 70),
				6	=> array('x' => 50, 'y' => 50),
			),
			'tierThresholds'	=> array(1, 5, 10, 15, 20),
			'tierOverrides'		=> array(6 => array(1, 2, 3, 4, 5)),
			'modelsPerBiome'	=> array(
				'trocken'		=> 3,
				'wuesten'		=> 2,
				'dschjungel'	=> 3,
				'normaltemp'	=> 3,
				'wasser'		=> 2,
				'eis'			=> 2,
				'gas'			=> 3,
			),
		), $overrides);
	}

	private function allSpheres()
	{
		$files	= array();
		foreach($this->config()['modelsPerBiome'] as $biome => $count)
		{
			for($i = 0; $i < $count; $i++)
			{
				$files[]	= $biome.'_'.$i.'.webp';
			}
		}
		return $files;
	}

	private function build($imageName, array $levels = array(), array $queue = array(), array $accessible = array(), $assets = null)
	{
		$catalog	= new ArrayAssetCatalog($assets === null ? $this->allSpheres() : $assets);
		$service	= new PlanetView($this->config(), $catalog);
		return $service->build($imageName, $levels, $queue, $accessible);
	}

	private function layer(array $view, $elementId)
	{
		foreach($view['layers'] as $layer)
		{
			if($layer['elementId'] === $elementId)
			{
				return $layer;
			}
		}
		$this->fail('No layer for element '.$elementId);
	}

	public static function imageNames()
	{
		return array(
			array('trockenplanet01', 'trocken', 0),
			array('trockenplanet03', 'trocken', 2),
			array('trockenplanet04', 'trocken', 0),
			array('trockenplanet10', 'trocken', 0),
			array('wuestenplanet02', 'wuesten', 1),
			array('wuestenplanet03', 'wuesten', 0),
			array('dschjungelplanet08', 'dschjungel', 1),
			array('normaltempplanet07', 'normaltemp', 0),
			array('wasserplanet09', 'wasser', 0),
			array('eisplanet06', 'eis', 1),
			array('gasplanet05', 'gas', 1),
		);
	}

	#[DataProvider('imageNames')]
	public function testDerivesBiomeAndModelFromImageName($imageName, $biome, $model)
	{
		$sphere	= $this->build($imageName)['sphere'];
		$this->assertSame($biome, $sphere['biome']);
		$this->assertSame($model, $sphere['model']);
		$this->assertSame($biome.'_'.$model.'.webp', $sphere['image']);
	}

	public static function invalidImageNames()
	{
		return array(
			array(''),
			array(null),
			array('mond'),
			array('lavaplanet03'),
			array('trockenplanet00'),
			array('trockenplanet'),
			array('TROCKENPLANET03'),
		);
	}

	#[DataProvider('invalidImageNames')]
	public function testFallsBackToNormaltempModelZeroForInvalidImageName($imageName)
	{
		$sphere	= $this->build($imageName)['sphere'];
		$this->assertSame('normaltemp', $sphere['biome']);
		$this->assertSame(0, $sphere['model']);
		$this->assertSame('normaltemp_0.webp', $sphere['image']);
	}

	public function testUsesModelZeroSphereWhenModelSphereIsMissing()
	{
		$sphere	= $this->build('eisplanet02', array(), array(), array(), array('eis_0.webp'))['sphere'];
		$this->assertSame('eis', $sphere['biome']);
		$this->assertSame(1, $sphere['model']);
		$this->assertSame('eis_0.webp', $sphere['image']);
	}

	public function testUsesGenericSphereWhenBiomeHasNoSphere()
	{
		$sphere	= $this->build('eisplanet02', array(), array(), array(), array(PlanetView::GENERIC_SPHERE))['sphere'];
		$this->assertSame(PlanetView::GENERIC_SPHERE, $sphere['image']);
	}

	public function testSphereImageIsNullWhenNoSphereAssetExists()
	{
		$sphere	= $this->build('eisplanet02', array(), array(), array(), array())['sphere'];
		$this->assertNull($sphere['image']);
	}

	private function allTierAssets()
	{
		$files	= array();
		foreach(array(1, 2, 6) as $elementId)
		{
			for($tier = 1; $tier <= 5; $tier++)
			{
				$files[]	= $elementId.'_t'.$tier.'.webp';
			}
		}
		return $files;
	}

	public static function defaultTiers()
	{
		return array(
			array(1, 1), array(4, 1), array(5, 2), array(9, 2), array(10, 3),
			array(14, 3), array(15, 4), array(19, 4), array(20, 5), array(255, 5),
		);
	}

	#[DataProvider('defaultTiers')]
	public function testMapsLevelToTierWithDefaultThresholds($level, $tier)
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(1 => $level), array(), array(), $this->allTierAssets()), 1);
		$this->assertSame($level, $layer['level']);
		$this->assertSame($tier, $layer['tier']);
		$this->assertSame('1_t'.$tier.'.webp', $layer['image']);
		$this->assertFalse($layer['constructionSite']);
	}

	public static function overrideTiers()
	{
		return array(array(1, 1), array(2, 2), array(3, 3), array(4, 4), array(5, 5), array(20, 5));
	}

	#[DataProvider('overrideTiers')]
	public function testMapsLevelToTierWithBuildingSpecificThresholds($level, $tier)
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(6 => $level), array(), array(), $this->allTierAssets()), 6);
		$this->assertSame($tier, $layer['tier']);
		$this->assertSame('6_t'.$tier.'.webp', $layer['image']);
	}

	public function testLayerCarriesSlotPosition()
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(2 => 3), array(), array(), $this->allTierAssets()), 2);
		$this->assertEquals(60, $layer['x']);
		$this->assertEquals(70, $layer['y']);
	}

	public function testFallsBackToHighestAvailableLowerTierImage()
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(1 => 20), array(), array(), array('1_t1.webp', '1_t3.webp')), 1);
		$this->assertSame(5, $layer['tier']);
		$this->assertSame('1_t3.webp', $layer['image']);
	}

	public function testDoesNotUseHigherTierImageThanCalculated()
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(1 => 5), array(), array(), array('1_t3.webp')), 1);
		$this->assertNull($layer['image']);
	}

	public function testLayerImageIsNullWhenNoTierImageExists()
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(1 => 12), array(), array(), array()), 1);
		$this->assertSame(3, $layer['tier']);
		$this->assertNull($layer['image']);
	}

	public function testUnbuiltAccessibleBuildingShowsConstructionSite()
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(1 => 0), array(), array(1), array(PlanetView::CONSTRUCTION_SITE, '1_t1.webp')), 1);
		$this->assertSame(0, $layer['level']);
		$this->assertSame(0, $layer['tier']);
		$this->assertTrue($layer['constructionSite']);
		$this->assertSame(PlanetView::CONSTRUCTION_SITE, $layer['image']);
	}

	public function testUnbuiltInaccessibleBuildingIsEmpty()
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(), array(), array(), array(PlanetView::CONSTRUCTION_SITE, '1_t1.webp')), 1);
		$this->assertSame(0, $layer['tier']);
		$this->assertFalse($layer['constructionSite']);
		$this->assertNull($layer['image']);
	}

	public function testConstructionSiteImageIsNullWhenMarkerAssetIsMissing()
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(), array(), array(1), array()), 1);
		$this->assertTrue($layer['constructionSite']);
		$this->assertNull($layer['image']);
	}

	public function testBuildingInQueueIsUnderConstruction()
	{
		$view	= $this->build('trockenplanet01', array(1 => 7, 2 => 7), array(1), array(1, 2), $this->allTierAssets());
		$this->assertTrue($this->layer($view, 1)['underConstruction']);
		$this->assertFalse($this->layer($view, 2)['underConstruction']);
	}

	public function testFirstBuildInQueueIsUnderConstructionOnConstructionSite()
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(), array(6), array(6), array(PlanetView::CONSTRUCTION_SITE)), 6);
		$this->assertTrue($layer['underConstruction']);
		$this->assertTrue($layer['constructionSite']);
		$this->assertSame(PlanetView::CONSTRUCTION_SITE, $layer['image']);
	}

	public function testFirstBuildInQueueShowsConstructionSiteEvenWithoutAccessibility()
	{
		$layer	= $this->layer($this->build('trockenplanet01', array(), array(6), array(), array(PlanetView::CONSTRUCTION_SITE)), 6);
		$this->assertTrue($layer['underConstruction']);
		$this->assertTrue($layer['constructionSite']);
	}

	public function testZIndexFollowsYPosition()
	{
		$view	= $this->build('trockenplanet01', array(1 => 1, 2 => 1, 6 => 1), array(), array(), $this->allTierAssets());
		$back	= $this->layer($view, 1)['zIndex'];
		$middle	= $this->layer($view, 6)['zIndex'];
		$front	= $this->layer($view, 2)['zIndex'];
		$this->assertIsInt($back);
		$this->assertGreaterThan($back, $middle);
		$this->assertGreaterThan($middle, $front);
	}

	public function testZIndexOfSphereIsBelowAllLayers()
	{
		$view	= $this->build('trockenplanet01', array(1 => 1), array(), array(), $this->allTierAssets());
		foreach($view['layers'] as $layer)
		{
			$this->assertGreaterThan($view['sphere']['zIndex'], $layer['zIndex']);
		}
	}
}
