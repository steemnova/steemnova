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
 * Cache builder for the planetview asset catalog: file names in styles/resource/images/planetview/.
 * Flush the key 'planetviewAssets' after adding or replacing assets.
 */
class PlanetviewAssetBuildCache implements BuildCache
{
	function buildCache()
	{
		require_once 'includes/classes/PlanetViewAssetCatalog.class.php';

		$catalog	= new DirectoryAssetCatalog(ShowPlanetviewPage::ASSET_DIRECTORY);
		return $catalog->fileNames();
	}
}
