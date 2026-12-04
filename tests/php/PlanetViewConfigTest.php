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

	public function testEveryBuildingHasAConfiguredCategoryWithColour()
	{
		$config	= $this->config();
		$this->assertEqualsCanonicalizing(array('resources', 'energy', 'storage', 'production', 'research', 'military', 'alliance'), array_keys($config['categories']));
		foreach($config['categories'] as $name => $colour)
		{
			$this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $colour, $name);
		}
		$expected	= array(
			1 => 'resources', 2 => 'resources', 3 => 'resources',
			4 => 'energy', 12 => 'energy',
			22 => 'storage', 23 => 'storage', 24 => 'storage',
			14 => 'production', 15 => 'production', 21 => 'production', 33 => 'production',
			6 => 'research', 31 => 'research',
			44 => 'military',
			34 => 'alliance',
		);
		foreach($config['surfaceSlots'] + $config['orbitSlots'] as $elementId => $slot)
		{
			$this->assertSame($expected[$elementId], $slot['category'], 'Gebäude '.$elementId);
		}
	}

	public function testStadtknotenLieInsideTheCentredSphere()
	{
		$config	= $this->config();
		$radius	= $config['scene']['sphereDiameter'] / 2;
		$this->assertEqualsWithDelta(35, $radius, 0.01);
		foreach($config['surfaceSlots'] as $elementId => $slot)
		{
			$distance	= sqrt(pow($slot['x'] - 50, 2) + pow($slot['y'] - 50, 2));
			$this->assertLessThan($radius, $distance, 'Stadtknoten '.$elementId.' lies outside the sphere');
		}
	}

	public function testOrbitalringeLieOutsideTheSphereAndInsideTheScene()
	{
		$config	= $this->config();
		$tilts	= array();
		foreach($config['orbitSlots'] as $elementId => $ring)
		{
			// a tilted ellipse stays within the circle of its major radius
			$this->assertGreaterThan($config['scene']['sphereDiameter'] / 2, $ring['radius'], 'Orbitalring '.$elementId);
			$this->assertLessThanOrEqual(48, $ring['radius'], 'Orbitalring '.$elementId.' (leaves room for stroke and glow)');
			$this->assertGreaterThanOrEqual(0.35, $ring['squash'], 'Orbitalring '.$elementId);
			$this->assertLessThanOrEqual(0.4, $ring['squash'], 'Orbitalring '.$elementId);
			$this->assertLessThanOrEqual(15, abs($ring['tilt']), 'Orbitalring '.$elementId);
			$this->assertGreaterThan(0, $ring['period'], 'Orbitalring '.$elementId);
			$this->assertGreaterThanOrEqual(0, $ring['phase']);
			$this->assertLessThan(1, $ring['phase']);
			$tilts[]	= $ring['tilt'];
		}
		$this->assertCount(count($tilts), array_unique($tilts), 'every Orbitalring has its own tilt');
	}

	public function testNetzlinienConnectSurfaceBuildingsWithOneToThreeNeighbours()
	{
		$config		= $this->config();
		$neighbours	= array_fill_keys(array_keys($config['surfaceSlots']), array());
		foreach($config['network'] as $pair)
		{
			$this->assertCount(2, $pair);
			list($a, $b)	= $pair;
			$this->assertArrayHasKey($a, $config['surfaceSlots'], 'Netzlinie '.$a.'-'.$b);
			$this->assertArrayHasKey($b, $config['surfaceSlots'], 'Netzlinie '.$a.'-'.$b);
			$this->assertNotSame($a, $b);
			$this->assertNotContains($b, $neighbours[$a], 'duplicate Netzlinie '.$a.'-'.$b);
			$neighbours[$a][]	= $b;
			$neighbours[$b][]	= $a;
		}
		foreach($neighbours as $elementId => $list)
		{
			$this->assertGreaterThanOrEqual(1, count($list), 'Stadtknoten '.$elementId);
			$this->assertLessThanOrEqual(3, count($list), 'Stadtknoten '.$elementId);
		}
	}

	public function testNodeDiametersAndTrafficGrowWithTheTier()
	{
		$config	= $this->config();
		foreach(array($config['nodeDiameters']['tiers'], $config['traffic']) as $values)
		{
			$this->assertCount(5, $values);
			$sorted	= $values;
			sort($sorted);
			$this->assertSame($sorted, $values);
		}
		$this->assertGreaterThan(0, $config['nodeDiameters']['site']);
		$this->assertGreaterThan(0, $config['traffic'][0]);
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
		touch($dir.'/eis_0.webp');
		$catalog	= new DirectoryAssetCatalog($dir);
		$this->assertTrue($catalog->has('eis_0.webp'));
		$this->assertFalse($catalog->has('eis_1.webp'));
		$this->assertSame(array('eis_0.webp'), $catalog->fileNames());
		unlink($dir.'/eis_0.webp');
		rmdir($dir);
	}

	public function testDirectoryCatalogIsEmptyForMissingDirectory()
	{
		$catalog	= new DirectoryAssetCatalog('/nonexistent/planetview');
		$this->assertFalse($catalog->has('eis_0.webp'));
	}
}
