<?php

use PHPUnit\Framework\TestCase;

/**
 * The shipped sphere assets cover every configured biome and model and are found by the service.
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

	public function testGenericSphereExists(): void
	{
		$this->assertTrue($this->catalog->has(PlanetView::GENERIC_SPHERE));
	}

	public function testSpheresAre1200SquareWebp(): void
	{
		$info	= getimagesize($this->directory.'/normaltemp_0.webp');
		$this->assertSame(array(1200, 1200), array($info[0], $info[1]));
		$this->assertSame('image/webp', $info['mime']);
	}

	public function testAssetDirectoryContainsOnlySpheres(): void
	{
		$expected	= array(PlanetView::GENERIC_SPHERE);
		foreach($this->config['modelsPerBiome'] as $biome => $models)
		{
			for($model = 0; $model < $models; $model++)
			{
				$expected[]	= $biome.'_'.$model.'.webp';
			}
		}
		$this->assertEqualsCanonicalizing($expected, $this->catalog->fileNames(), 'Megastrukturen are drawn as SVG, no building images');
	}
}
