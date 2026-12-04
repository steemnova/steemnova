<?php

use PHPUnit\Framework\TestCase;

class PlanetViewUrbanizationTest extends TestCase
{
	private function config(array $urbanization = array())
	{
		return array(
			'scene'				=> array('sphereDiameter' => 70),
			'categories'		=> array('resources' => '#ffaa00'),
			'surfaceSlots'		=> array(
				1	=> array('x' => 35, 'y' => 35, 'category' => 'resources'),
				2	=> array('x' => 65, 'y' => 65, 'category' => 'resources'),
			),
			'orbitSlots'		=> array(),
			'network'			=> array(array(1, 2)),
			'nodeDiameters'		=> array('tiers' => array(6, 9, 12, 16, 20), 'site' => 7),
			'traffic'			=> array(1, 2, 3, 5, 8),
			'tierThresholds'	=> array(1, 5, 10, 15, 20),
			'tierOverrides'		=> array(),
			'modelsPerBiome'	=> array('normaltemp' => 3, 'gas' => 2),
			'urbanization'		=> array_replace(array(
				'exponent'			=> 0.5,
				'maxNodes'			=> 160,
				'coverage'			=> 0.95,
				'natureSpots'		=> 4,
				'natureRadius'		=> 0.13,
				'nodeSize'			=> array(0.5, 1.4),
				'nodeBrightness'	=> array(0.25, 0.7),
				'lineLength'		=> 9,
				'linesPerNode'		=> 2,
				'gasFactor'			=> 0.5,
			), $urbanization),
		);
	}

	private function urbanization($fieldsUsed, $fieldsMax, array $levels = array(1 => 3), $planetId = 42, $image = 'normaltempplanet01', array $config = array())
	{
		$service	= new PlanetView($this->config($config), new ArrayAssetCatalog(array()));
		$view		= $service->build($image, $levels, array(), array(), array(
			'planetId'		=> $planetId,
			'fieldsUsed'	=> $fieldsUsed,
			'fieldsMax'		=> $fieldsMax,
		));
		return $view['urbanization'];
	}

	public static function degrees()
	{
		return array(
			array(0, 160, 0.0),
			array(40, 160, 0.25),
			array(160, 160, 1.0),
			array(200, 160, 1.0),
			array(10, 0, 0.0),
			array(10, -5, 0.0),
		);
	}

	/**
	 * @dataProvider degrees
	 */
	public function testDegreeIsUsedFieldsDividedByMaxFieldsClampedToOne($used, $max, $degree)
	{
		$this->assertEqualsWithDelta($degree, $this->urbanization($used, $max)['degree'], 1e-9);
	}

	public function testStrengthFollowsTheConfiguredExponent()
	{
		$this->assertEqualsWithDelta(0.5, $this->urbanization(40, 160)['strength'], 1e-9);
		$this->assertEqualsWithDelta(0.125, $this->urbanization(80, 160, array(1 => 3), 42, 'normaltempplanet01', array('exponent' => 3))['strength'], 1e-9);
		$this->assertSame(0.0, $this->urbanization(0, 160)['strength']);
	}

	public function testRockyPlanetsAreTintedGasGiantsAreNot()
	{
		$rocky	= $this->urbanization(80, 160);
		$gas	= $this->urbanization(80, 160, array(1 => 3), 42, 'gasplanet01');
		$this->assertFalse($rocky['gas']);
		$this->assertTrue($rocky['tint']);
		$this->assertTrue($gas['gas']);
		$this->assertFalse($gas['tint']);
	}

	public function testNoNebenknotenWithoutUrbanization()
	{
		$this->assertSame(array(), $this->urbanization(0, 160)['nodes']);
		$this->assertSame(array(), $this->urbanization(0, 160)['lines']);
	}

	public function testSameInputsAndPlanetIdGiveIdenticalNebenknoten()
	{
		$this->assertNotEmpty($this->urbanization(60, 160)['nodes']);
		$this->assertSame($this->urbanization(60, 160), $this->urbanization(60, 160));
	}

	public function testOtherPlanetIdGivesOtherNebenknoten()
	{
		$this->assertNotEquals($this->urbanization(60, 160, array(1 => 3), 42)['nodes'], $this->urbanization(60, 160, array(1 => 3), 43)['nodes']);
	}

	public function testNebenknotenLieInsideTheSphereWithSizeAndBrightness()
	{
		foreach($this->urbanization(160, 160)['nodes'] as $node)
		{
			$this->assertLessThan(35, sqrt(pow($node['x'] - 50, 2) + pow($node['y'] - 50, 2)));
			$this->assertGreaterThanOrEqual(0.5, $node['size']);
			$this->assertLessThanOrEqual(1.4, $node['size']);
			$this->assertGreaterThanOrEqual(0.25, $node['brightness']);
			$this->assertLessThanOrEqual(0.7, $node['brightness']);
		}
	}

	public function testCityGrowsMonotonicallyAndKeepsItsNebenknoten()
	{
		$previous	= array();
		foreach(array(1, 10, 40, 80, 120, 160) as $used)
		{
			$nodes	= $this->urbanization($used, 160)['nodes'];
			$this->assertGreaterThan(count($previous), count($nodes));
			foreach($previous as $node)
			{
				$this->assertContains($node, $nodes);
			}
			$previous	= $nodes;
		}
		$this->assertLessThanOrEqual(160, count($previous));
	}

	public function testNebenknotenClusterAroundBuiltStadtknoten()
	{
		// only Stadtknoten 1 (35/35) is built: at low Grad the nodes stay near it, not near unbuilt 2 (65/65)
		$nodes	= $this->urbanization(8, 160, array(1 => 3, 2 => 0))['nodes'];
		$near	= 0;
		foreach($nodes as $node)
		{
			$toBuilt	= sqrt(pow($node['x'] - 35, 2) + pow($node['y'] - 35, 2));
			$toUnbuilt	= sqrt(pow($node['x'] - 65, 2) + pow($node['y'] - 65, 2));
			$near		+= $toBuilt < $toUnbuilt ? 1 : 0;
		}
		$this->assertGreaterThanOrEqual(0.9 * count($nodes), $near);
	}

	public function testCityGrowsAroundTheCentreWithoutBuiltStadtknoten()
	{
		$nodes	= $this->urbanization(8, 160, array())['nodes'];
		$this->assertNotEmpty($nodes);
		$average	= 0;
		foreach($nodes as $node)
		{
			$average	+= sqrt(pow($node['x'] - 50, 2) + pow($node['y'] - 50, 2)) / count($nodes);
		}
		$this->assertLessThan(20, $average);
	}

	public function testFullUrbanizationCoversMostOfTheSphereButLeavesNature()
	{
		$nodes	= $this->urbanization(160, 160)['nodes'];
		$inside	= 0;
		$covered	= 0;
		for($x = 16; $x <= 84; $x += 2)
		{
			for($y = 16; $y <= 84; $y += 2)
			{
				if(sqrt(pow($x - 50, 2) + pow($y - 50, 2)) > 32)
				{
					continue;
				}
				$inside++;
				foreach($nodes as $node)
				{
					if(sqrt(pow($node['x'] - $x, 2) + pow($node['y'] - $y, 2)) < 6)
					{
						$covered++;
						break;
					}
				}
			}
		}
		$this->assertGreaterThan(0.85, $covered / $inside);
		$this->assertLessThan(1.0, $covered / $inside);
	}

	public function testLinesAreShortAndEndAtNebenknotenOrStadtknoten()
	{
		$view	= $this->urbanization(100, 160, array(1 => 3, 2 => 1));
		$this->assertNotEmpty($view['lines']);
		$points	= array(array(35, 35), array(65, 65));
		foreach($view['nodes'] as $node)
		{
			$points[]	= array($node['x'], $node['y']);
		}
		foreach($view['lines'] as $line)
		{
			$this->assertLessThanOrEqual(9, sqrt(pow($line['x1'] - $line['x2'], 2) + pow($line['y1'] - $line['y2'], 2)));
			$this->assertContains(array($line['x1'], $line['y1']), $points);
			$this->assertContains(array($line['x2'], $line['y2']), $points);
		}
	}

	public function testGasGiantNebenknotenAreWeaker()
	{
		$rocky	= $this->urbanization(100, 160, array(1 => 3), 42);
		$gas	= $this->urbanization(100, 160, array(1 => 3), 42, 'gasplanet01');
		$this->assertCount(count($rocky['nodes']), $gas['nodes']);
		foreach($gas['nodes'] as $index => $node)
		{
			$this->assertEqualsWithDelta($rocky['nodes'][$index]['brightness'] * 0.5, $node['brightness'], 0.001);
		}
	}
}
