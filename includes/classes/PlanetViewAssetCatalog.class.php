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
 * Set of available planetview asset file names.
 */
interface PlanetViewAssetCatalog
{
	/**
	 * @param string $fileName
	 * @return bool
	 */
	public function has($fileName);
}

class ArrayAssetCatalog implements PlanetViewAssetCatalog
{
	private $files	= array();

	public function __construct(array $fileNames)
	{
		$this->files	= array_fill_keys($fileNames, true);
	}

	public function has($fileName)
	{
		return isset($this->files[$fileName]);
	}

	/**
	 * @return string[]
	 */
	public function fileNames()
	{
		return array_keys($this->files);
	}
}

/**
 * Reads the file names of an asset directory once. Caching across requests is left to the caller.
 */
class DirectoryAssetCatalog extends ArrayAssetCatalog
{
	public function __construct($directory)
	{
		$fileNames	= array();
		if(is_dir($directory))
		{
			foreach(scandir($directory) as $fileName)
			{
				if(is_file($directory.'/'.$fileName))
				{
					$fileNames[]	= $fileName;
				}
			}
		}
		parent::__construct($fileNames);
	}
}
