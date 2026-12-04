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
 * Maps raw planet data to the inputs of the PlanetView service (no DB, Smarty or filesystem access).
 */
class PlanetViewInput
{
	const PLANET_TYPE_PLANET	= 1;

	/**
	 * @param array|false $planet planet row
	 * @param int $userId
	 * @return bool
	 */
	public static function canView($planet, $userId)
	{
		return is_array($planet)
			&& isset($planet['id_owner'], $planet['planet_type'])
			&& (int) $planet['id_owner'] === (int) $userId
			&& (int) $planet['planet_type'] === self::PLANET_TYPE_PLANET;
	}

	/**
	 * @param string|null $serializedQueue content of b_building_id ([elementId, level, time, endTime, mode], ...)
	 * @return int[] unique element ids in queue order
	 */
	public static function queuedElementIds($serializedQueue)
	{
		if(!is_string($serializedQueue) || $serializedQueue === '')
		{
			return array();
		}

		$queue	= @unserialize($serializedQueue, array('allowed_classes' => false));
		if(!is_array($queue))
		{
			return array();
		}

		$elementIds	= array();
		foreach($queue as $entry)
		{
			if(is_array($entry) && isset($entry[0]))
			{
				$elementIds[(int) $entry[0]]	= true;
			}
		}
		return array_keys($elementIds);
	}

	/**
	 * @param array $planet planet row
	 * @param array $resource element id => column name
	 * @param int[] $elementIds buildings to collect
	 * @param callable $isAccessible function(int $elementId): bool
	 * @param int $fieldsMax maximum fields of the planet (CalculateMaxPlanetFields, computed by the caller)
	 * @return array imageName, levels, queuedElementIds, accessibleElementIds, urbanization (planetId, fieldsUsed, fieldsMax)
	 */
	public static function fromPlanet(array $planet, array $resource, array $elementIds, $isAccessible, $fieldsMax = 0)
	{
		$levels		= array();
		$accessible	= array();
		foreach($elementIds as $elementId)
		{
			$column				= isset($resource[$elementId]) ? $resource[$elementId] : null;
			$levels[$elementId]	= $column !== null && isset($planet[$column]) ? (int) $planet[$column] : 0;
			if(call_user_func($isAccessible, $elementId))
			{
				$accessible[]	= $elementId;
			}
		}

		return array(
			'imageName'				=> isset($planet['image']) ? $planet['image'] : null,
			'levels'				=> $levels,
			'queuedElementIds'		=> self::queuedElementIds(isset($planet['b_building_id']) ? $planet['b_building_id'] : null),
			'accessibleElementIds'	=> $accessible,
			'urbanization'			=> array(
				'planetId'		=> isset($planet['id']) ? (int) $planet['id'] : 0,
				'fieldsUsed'	=> isset($planet['field_current']) ? (int) $planet['field_current'] : 0,
				'fieldsMax'		=> (int) $fieldsMax,
			),
		);
	}
}
