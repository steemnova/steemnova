<?php

use PHPUnit\Framework\TestCase;

class PlanetViewTest extends TestCase
{
	private function config(array $overrides = array())
	{
		return array_replace(array(
			'scene'				=> array('sphereDiameter' => 70),
			'categories'		=> array('resources' => '#ffaa00', 'research' => '#00ddff', 'energy' => '#ffeeaa', 'production' => '#ff5522'),
			'surfaceSlots'		=> array(
				1	=> array('x' => 40, 'y' => 30, 'category' => 'resources'),
				2	=> array('x' => 60, 'y' => 70, 'category' => 'resources'),
				6	=> array('x' => 50, 'y' => 50, 'category' => 'research'),
			),
			'orbitSlots'		=> array(
				4	=> array('category' => 'energy', 'radius' => 40, 'squash' => 0.38, 'tilt' => -6, 'period' => 50, 'phase' => 0.25),
				21	=> array('category' => 'production', 'radius' => 46, 'squash' => 0.36, 'tilt' => 4, 'period' => 75, 'phase' => 0.5),
			),
			'network'			=> array(array(1, 6), array(6, 2), array(1, 2)),
			'nodeDiameters'		=> array('tiers' => array(6, 9, 12, 16, 20), 'site' => 7),
			'traffic'			=> array(1, 2, 3, 5, 8),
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
			'urbanization'		=> array(
				'exponent' => 0.5, 'maxNodes' => 40, 'coverage' => 0.95, 'natureSpots' => 3, 'natureRadius' => 0.13,
				'nodeSize' => array(0.5, 1.4), 'nodeBrightness' => array(0.25, 0.7), 'lineLength' => 9, 'linesPerNode' => 2, 'gasFactor' => 0.5,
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

	private function megastructure(array $view, $elementId)
	{
		foreach($view['megastructures'] as $megastructure)
		{
			if($megastructure['elementId'] === $elementId)
			{
				return $megastructure;
			}
		}
		$this->fail('No Megastruktur for element '.$elementId);
	}

	private function elementIds(array $view)
	{
		return array_map(function($megastructure) { return $megastructure['elementId']; }, $view['megastructures']);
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

	/** @dataProvider imageNames */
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

	/** @dataProvider invalidImageNames */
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

	public function testUnbuiltBuildingWithoutPrerequisitesHasNoMegastructure()
	{
		$view	= $this->build('trockenplanet01', array(1 => 0, 2 => 3));
		$this->assertSame(array(2), $this->elementIds($view));
	}

	public function testUnbuiltAccessibleBuildingIsConstructionSite()
	{
		$site	= $this->megastructure($this->build('trockenplanet01', array(1 => 0), array(), array(1)), 1);
		$this->assertSame(0, $site['level']);
		$this->assertSame(0, $site['tier']);
		$this->assertTrue($site['constructionSite']);
		$this->assertFalse($site['underConstruction']);
	}

	public function testQueuedUnbuiltBuildingIsConstructionSiteUnderConstructionEvenWithoutPrerequisites()
	{
		$site	= $this->megastructure($this->build('trockenplanet01', array(), array(4), array()), 4);
		$this->assertTrue($site['constructionSite']);
		$this->assertTrue($site['underConstruction']);
	}

	public function testQueuedBuiltBuildingIsUnderConstruction()
	{
		$view	= $this->build('trockenplanet01', array(1 => 7, 2 => 7), array(1), array(1, 2));
		$this->assertTrue($this->megastructure($view, 1)['underConstruction']);
		$this->assertFalse($this->megastructure($view, 1)['constructionSite']);
		$this->assertFalse($this->megastructure($view, 2)['underConstruction']);
	}

	public function testBuiltBuildingsOfBothSlotTypesAreMegastructures()
	{
		$view	= $this->build('trockenplanet01', array(1 => 1, 2 => 1, 6 => 1, 4 => 1, 21 => 1));
		$this->assertEqualsCanonicalizing(array(1, 2, 4, 6, 21), $this->elementIds($view));
	}

	public function testViewCarriesSphereDiameter()
	{
		$this->assertEquals(70, $this->build('trockenplanet01')['scene']['sphereDiameter']);
	}

	public static function defaultTiers()
	{
		return array(
			array(1, 1), array(4, 1), array(5, 2), array(9, 2), array(10, 3),
			array(14, 3), array(15, 4), array(19, 4), array(20, 5), array(255, 5),
		);
	}

	/** @dataProvider defaultTiers */
	public function testMapsLevelToTierWithDefaultThresholds($level, $tier)
	{
		$megastructure	= $this->megastructure($this->build('trockenplanet01', array(1 => $level)), 1);
		$this->assertSame($level, $megastructure['level']);
		$this->assertSame($tier, $megastructure['tier']);
		$this->assertFalse($megastructure['constructionSite']);
	}

	public static function overrideTiers()
	{
		return array(array(1, 1), array(2, 2), array(3, 3), array(4, 4), array(5, 5), array(20, 5));
	}

	/** @dataProvider overrideTiers */
	public function testMapsLevelToTierWithBuildingSpecificThresholds($level, $tier)
	{
		$this->assertSame($tier, $this->megastructure($this->build('trockenplanet01', array(6 => $level)), 6)['tier']);
	}

	public function testMegastructureCarriesSlotTypeAndCategoryFromConfig()
	{
		$view	= $this->build('trockenplanet01', array(1 => 1, 6 => 1, 4 => 1, 21 => 1));
		$this->assertSame(array('surface', 'resources'), array($this->megastructure($view, 1)['slotType'], $this->megastructure($view, 1)['category']));
		$this->assertSame(array('surface', 'research'), array($this->megastructure($view, 6)['slotType'], $this->megastructure($view, 6)['category']));
		$this->assertSame(array('orbit', 'energy'), array($this->megastructure($view, 4)['slotType'], $this->megastructure($view, 4)['category']));
		$this->assertSame(array('orbit', 'production'), array($this->megastructure($view, 21)['slotType'], $this->megastructure($view, 21)['category']));
	}

	public function testViewCarriesCategoryColours()
	{
		$this->assertSame(
			array('resources' => '#ffaa00', 'research' => '#00ddff', 'energy' => '#ffeeaa', 'production' => '#ff5522'),
			$this->build('trockenplanet01')['categories']
		);
	}

	public static function nodeDiameters()
	{
		return array(array(1, 6), array(5, 9), array(10, 12), array(15, 16), array(20, 20), array(255, 20));
	}

	/** @dataProvider nodeDiameters */
	public function testStadtknotenDiameterFollowsTier($level, $diameter)
	{
		$this->assertEquals($diameter, $this->megastructure($this->build('trockenplanet01', array(1 => $level)), 1)['diameter']);
	}

	public function testBauplatzStadtknotenUsesSiteDiameter()
	{
		$this->assertEquals(7, $this->megastructure($this->build('trockenplanet01', array(), array(), array(1)), 1)['diameter']);
	}

	public function testStadtknotenCarriesSlotPosition()
	{
		$node	= $this->megastructure($this->build('trockenplanet01', array(2 => 3)), 2);
		$this->assertEquals(60, $node['x']);
		$this->assertEquals(70, $node['y']);
	}

	private function nodesAt(array $slots)
	{
		$config	= $this->config();
		$config['surfaceSlots']	= $slots;
		$service	= new PlanetView($config, new ArrayAssetCatalog(array()));
		$levels		= array_fill_keys(array_keys($slots), 1);
		$nodes		= array();
		foreach($service->build('trockenplanet01', $levels, array(), array())['megastructures'] as $megastructure)
		{
			if($megastructure['slotType'] === 'surface')
			{
				$nodes[$megastructure['elementId']]	= $megastructure;
			}
		}
		return $nodes;
	}

	public function testStadtknotenInSphereCentreIsNotSquashed()
	{
		$node	= $this->nodesAt(array(1 => array('x' => 50, 'y' => 50, 'category' => 'resources')))[1];
		$this->assertEqualsWithDelta(1, $node['squash'], 0.0001);
		$this->assertEqualsWithDelta(0, $node['rotation'], 0.0001);
	}

	public function testStadtknotenSquashShrinksWithDistanceToCentre()
	{
		// sphere radius 35: r = 0.6 -> sqrt(1 - 0.36) = 0.8; r = 0.8 -> 0.6
		$nodes	= $this->nodesAt(array(
			1	=> array('x' => 71, 'y' => 50, 'category' => 'resources'),
			2	=> array('x' => 50, 'y' => 22, 'category' => 'resources'),
		));
		$this->assertEqualsWithDelta(0.8, $nodes[1]['squash'], 0.0001);
		$this->assertEqualsWithDelta(0.6, $nodes[2]['squash'], 0.0001);
	}

	public function testStadtknotenRotationPointsRadiallyAwayFromCentre()
	{
		// degrees, screen coordinates (y down): 0 = right, 90 = below, -90 = above, 180 = left
		$nodes	= $this->nodesAt(array(
			1	=> array('x' => 70, 'y' => 50, 'category' => 'resources'),
			2	=> array('x' => 50, 'y' => 70, 'category' => 'resources'),
			3	=> array('x' => 50, 'y' => 30, 'category' => 'resources'),
			6	=> array('x' => 30, 'y' => 50, 'category' => 'resources'),
			12	=> array('x' => 60, 'y' => 40, 'category' => 'resources'),
		));
		$this->assertEqualsWithDelta(0, $nodes[1]['rotation'], 0.0001);
		$this->assertEqualsWithDelta(90, $nodes[2]['rotation'], 0.0001);
		$this->assertEqualsWithDelta(-90, $nodes[3]['rotation'], 0.0001);
		$this->assertEqualsWithDelta(180, $nodes[6]['rotation'], 0.0001);
		$this->assertEqualsWithDelta(-45, $nodes[12]['rotation'], 0.0001);
	}

	public function testStadtknotenOnTheSphereEdgeIsFullySquashed()
	{
		$node	= $this->nodesAt(array(1 => array('x' => 85, 'y' => 50, 'category' => 'resources')))[1];
		$this->assertEqualsWithDelta(0, $node['squash'], 0.0001);
	}

	public function testZIndexFollowsYPosition()
	{
		$view	= $this->build('trockenplanet01', array(1 => 1, 2 => 1, 6 => 1));
		$back	= $this->megastructure($view, 1)['zIndex'];
		$middle	= $this->megastructure($view, 6)['zIndex'];
		$front	= $this->megastructure($view, 2)['zIndex'];
		$this->assertIsInt($back);
		$this->assertGreaterThan($view['sphere']['zIndex'], $back);
		$this->assertGreaterThan($back, $middle);
		$this->assertGreaterThan($middle, $front);
	}

	public function testOrbitalringCarriesRingParametersFromConfig()
	{
		$view	= $this->build('trockenplanet01', array(4 => 1, 21 => 1));
		$inner	= $this->megastructure($view, 4);
		$this->assertEquals(array(40, 0.38, -6, 50, 0.25), array($inner['radius'], $inner['squash'], $inner['tilt'], $inner['period'], $inner['phase']));
		$outer	= $this->megastructure($view, 21);
		$this->assertEquals(array(46, 0.36, 4, 75, 0.5), array($outer['radius'], $outer['squash'], $outer['tilt'], $outer['period'], $outer['phase']));
	}

	public static function trafficPerTier()
	{
		return array(array(1, 1), array(5, 2), array(10, 3), array(15, 5), array(20, 8));
	}

	/** @dataProvider trafficPerTier */
	public function testOrbitalringTrafficFollowsTier($level, $traffic)
	{
		$this->assertSame($traffic, $this->megastructure($this->build('trockenplanet01', array(21 => $level)), 21)['traffic']);
	}

	public function testBauplatzOrbitalringHasNoTraffic()
	{
		$site	= $this->megastructure($this->build('trockenplanet01', array(), array(), array(4)), 4);
		$this->assertTrue($site['constructionSite']);
		$this->assertSame(0, $site['traffic']);
		$this->assertEquals(40, $site['radius']);
	}

	public function testNetzlinienConnectOnlyBuiltNeighbours()
	{
		$view	= $this->build('trockenplanet01', array(1 => 3, 6 => 1, 2 => 0), array(), array(2));
		$this->assertSame(array(array(1, 6)), $view['network']);
	}

	public function testAllNetzlinienAppearWhenAllNeighboursAreBuilt()
	{
		$view	= $this->build('trockenplanet01', array(1 => 1, 2 => 1, 6 => 1));
		$this->assertEqualsCanonicalizing(array(array(1, 6), array(6, 2), array(1, 2)), $view['network']);
	}

	public function testBauplatzAndQueuedUnbuiltBuildingsCreateNoNetzlinie()
	{
		$view	= $this->build('trockenplanet01', array(1 => 5), array(6), array(2, 6));
		$this->assertSame(array(), $view['network']);
	}
}
