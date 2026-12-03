<?php

use PHPUnit\Framework\TestCase;

class PlanetViewConfigTest extends TestCase
{
	private function config()
	{
		return require __DIR__.'/../../includes/planetview.config.php';
	}

	public function testEveryPlanetBuildingHasASlotOnTheVisibleHemisphere()
	{
		$slots	= $this->config()['slots'];
		$this->assertEqualsCanonicalizing(array(1, 2, 3, 4, 6, 12, 14, 15, 21, 22, 23, 24, 31, 33, 34, 44), array_keys($slots));
		foreach($slots as $elementId => $slot)
		{
			$distance	= sqrt(pow($slot['x'] - 50, 2) + pow($slot['y'] - 50, 2));
			$this->assertLessThan(45, $distance, 'Slot '.$elementId.' lies outside the sphere');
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
