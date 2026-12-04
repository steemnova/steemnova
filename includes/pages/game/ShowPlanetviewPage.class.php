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

require_once 'includes/classes/PlanetViewAssetCatalog.class.php';
require_once 'includes/classes/PlanetView.class.php';
require_once 'includes/classes/PlanetViewInput.class.php';

class ShowPlanetviewPage extends AbstractGamePage
{
	const ASSET_DIRECTORY	= 'styles/resource/images/planetview';
	const CACHE_KEY			= 'planetviewAssets';

	public static $requireModule = 0;

	function __construct()
	{
		parent::__construct();
		$this->setWindow('ajax');
		$this->initTemplate();
	}

	public function show()
	{
		global $USER, $PLANET, $LNG, $resource;

		$planetID	= HTTP::_GP('planetID', 0);
		$planet		= $this->loadPlanet($planetID);

		if(!PlanetViewInput::canView($planet, $USER['id']))
		{
			$this->printMessage($LNG['pv_not_available']);
		}

		$config		= require 'includes/planetview.config.php';
		$input		= PlanetViewInput::fromPlanet($planet, $resource, array_keys($config['surfaceSlots'] + $config['orbitSlots']), function($elementId) use ($USER, $planet) {
			return BuildFunctions::isTechnologieAccessible($USER, $planet, $elementId);
		}, CalculateMaxPlanetFields($planet));

		Cache::get()->add(self::CACHE_KEY, 'PlanetviewAssetBuildCache');
		$catalog	= new ArrayAssetCatalog(Cache::get()->getData(self::CACHE_KEY));

		$service	= new PlanetView($config, $catalog);
		$view		= $service->build($input['imageName'], $input['levels'], $input['queuedElementIds'], $input['accessibleElementIds'], $input['urbanization']);

		$megastructures	= array();
		foreach($view['megastructures'] as $megastructure)
		{
			$megastructure['name']		= $LNG['tech'][$megastructure['elementId']];
			$megastructure['tooltip']	= sprintf($LNG['pv_tooltip'], $megastructure['name'], $megastructure['level']);
			$megastructures[]			= $megastructure;
		}

		$this->assign(array(
			'planetName'		=> $planet['name'],
			'planetTitle'		=> sprintf($LNG['pv_title_built'], $planet['name'], round($view['urbanization']['degree'] * 100)),
			'assetPath'			=> self::ASSET_DIRECTORY.'/',
			'scene'				=> $view['scene'],
			'sphere'			=> $view['sphere'],
			'categories'		=> $view['categories'],
			'megastructures'	=> $megastructures,
			'network'			=> $view['network'],
			// Scene data for the client-side SVG renderer (overview.js); json_encode is locale independent.
			'sceneJson'			=> json_encode(array(
				'sphereDiameter'	=> $view['scene']['sphereDiameter'],
				'categories'		=> $view['categories'],
				'megastructures'	=> $megastructures,
				'network'			=> $view['network'],
				'urbanization'		=> $view['urbanization'],
				'href'				=> 'game.php?page=buildings',
			)),
		));

		$this->display('page.planetview.default.tpl');
	}

	private function loadPlanet($planetID)
	{
		global $USER, $PLANET;

		if(empty($planetID) || $planetID == $PLANET['id'])
		{
			return $PLANET;
		}

		$sql	= "SELECT * FROM %%PLANETS%% WHERE id = :planetID AND id_owner = :userID AND planet_type = :type AND destruyed = 0;";
		return Database::get()->selectSingle($sql, array(
			':planetID'	=> $planetID,
			':userID'	=> $USER['id'],
			':type'		=> PlanetViewInput::PLANET_TYPE_PLANET,
		));
	}
}
