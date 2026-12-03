<?php

use PHPUnit\Framework\TestCase;

class PlanetViewConfigTest extends TestCase
{
	private function config()
	{
		return require __DIR__.'/../../includes/planetview.config.php';
	}

	public function testEveryPlanetBuildingHasExactlyOneSlot()
	{
		$config		= $this->config();
		$surface	= array_keys($config['surfaceSlots']);
		$orbit		= array_keys($config['orbitSlots']);
		$this->assertEmpty(array_intersect($surface, $orbit));
		$this->assertEqualsCanonicalizing(array(1, 2, 3, 4, 6, 12, 14, 15, 21, 22, 23, 24, 31, 33, 34, 44), array_merge($surface, $orbit));
	}

	public function testSpaceBasedBuildingsUseOrbitSlots()
	{
		$this->assertEqualsCanonicalizing(array(4, 15, 21, 34), array_keys($this->config()['orbitSlots']));
	}

	public function testSurfaceSlotsLieInsideTheCentredSphere()
	{
		$config	= $this->config();
		$radius	= $config['scene']['sphereDiameter'] / 2;
		$this->assertEqualsWithDelta(35, $radius, 0.01);
		foreach($config['surfaceSlots'] as $elementId => $slot)
		{
			$distance	= sqrt(pow($slot['x'] - 50, 2) + pow($slot['y'] - 50, 2));
			$this->assertLessThan($radius, $distance, 'Slot '.$elementId.' lies outside the sphere');
		}
	}

	public function testOrbitSlotsReferenceExistingOrbitsOutsideTheSphere()
	{
		$config	= $this->config();
		foreach($config['orbitSlots'] as $elementId => $slot)
		{
			$this->assertArrayHasKey($slot['orbit'], $config['orbits'], 'Orbit-Slot '.$elementId);
			$this->assertGreaterThanOrEqual(0, $slot['phase']);
			$this->assertLessThan(1, $slot['phase']);
		}
		foreach($config['orbits'] as $name => $orbit)
		{
			$this->assertGreaterThan($config['scene']['sphereDiameter'] / 2, $orbit['radius'], $name);
			$this->assertLessThanOrEqual(50, $orbit['radius'], $name);
			$this->assertGreaterThan(0, $orbit['period'], $name);
			$this->assertGreaterThanOrEqual(0.35, $orbit['squash'], $name);
			$this->assertLessThanOrEqual(0.4, $orbit['squash'], $name);
		}
	}

	public function testLargestMegastructuresStayInsideTheScene()
	{
		// Square images; orbit images are centred on their orbit position,
		// surface images stand with their bottom centre on the slot.
		$config		= $this->config();
		$orbitMax	= max(max($config['sizes']['orbit']['tiers']), $config['sizes']['orbit']['site']);
		foreach($config['orbits'] as $name => $orbit)
		{
			$this->assertLessThanOrEqual(50, $orbit['radius'] + $orbitMax / 2, 'Orbit '.$name.' exceeds the scene');
			$this->assertLessThanOrEqual(50, $orbit['radius'] * $orbit['squash'] + $orbitMax / 2, 'Orbit '.$name.' exceeds the scene');
		}
		$surfaceMax	= max(max($config['sizes']['surface']['tiers']), $config['sizes']['surface']['site']);
		foreach($config['surfaceSlots'] as $elementId => $slot)
		{
			$this->assertGreaterThanOrEqual(0, $slot['x'] - $surfaceMax / 2, 'Slot '.$elementId);
			$this->assertLessThanOrEqual(100, $slot['x'] + $surfaceMax / 2, 'Slot '.$elementId);
			$this->assertGreaterThanOrEqual(0, $slot['y'] - $surfaceMax, 'Slot '.$elementId);
		}
	}

	public function testSizesCoverFiveTiersAndConstructionSitePerSlotType()
	{
		foreach(array('surface', 'orbit') as $slotType)
		{
			$sizes	= $this->config()['sizes'][$slotType];
			$this->assertCount(5, $sizes['tiers']);
			$this->assertGreaterThan(0, $sizes['site']);
			$sorted	= $sizes['tiers'];
			sort($sorted);
			$this->assertSame($sorted, $sizes['tiers'], $slotType.' sizes grow with the tier');
		}
	}

	public function testUniversityNaniteFactoryAndTerraformerReachTopTierEarlier()
	{
		$config	= $this->config();
		$this->assertSame(array(1, 5, 10, 15, 20), $config['tierThresholds']);
		foreach(array(6, 15, 33) as $elementId)
		{
			$this->assertCount(5, $config['tierOverrides'][$elementId]);
			$this->assertLessThan(20, end($config['tierOverrides'][$elementId]));
		}
	}

	public function testEveryBiomeHasTwoOrThreeModels()
	{
		$models	= $this->config()['modelsPerBiome'];
		$this->assertEqualsCanonicalizing(array('trocken', 'wuesten', 'dschjungel', 'normaltemp', 'wasser', 'eis', 'gas'), array_keys($models));
		foreach($models as $count)
		{
			$this->assertContains($count, array(2, 3));
		}
	}

	public function testDirectoryCatalogKnowsFilesInDirectory()
	{
		$dir	= sys_get_temp_dir().'/planetview_'.uniqid();
		mkdir($dir);
		touch($dir.'/1_t1.webp');
		$catalog	= new DirectoryAssetCatalog($dir);
		$this->assertTrue($catalog->has('1_t1.webp'));
		$this->assertFalse($catalog->has('1_t2.webp'));
		$this->assertSame(array('1_t1.webp'), $catalog->fileNames());
		unlink($dir.'/1_t1.webp');
		rmdir($dir);
	}

	public function testDirectoryCatalogIsEmptyForMissingDirectory()
	{
		$catalog	= new DirectoryAssetCatalog('/nonexistent/planetview');
		$this->assertFalse($catalog->has('1_t1.webp'));
	}
}
