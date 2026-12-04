<?php

use PHPUnit\Framework\TestCase;

class PlanetViewInputTest extends TestCase
{
	private $resource	= array(1 => 'metal_mine', 2 => 'crystal_mine', 6 => 'university', 21 => 'hangar');

	private function planet(array $overrides = array())
	{
		return array_merge(array(
			'id'				=> 7,
			'id_owner'			=> 3,
			'planet_type'		=> 1,
			'image'				=> 'wasserplanet04',
			'metal_mine'		=> '12',
			'crystal_mine'		=> '0',
			'university'		=> '2',
			'hangar'			=> '0',
			'b_building_id'		=> '',
		), $overrides);
	}

	public function testOwnerMayViewOwnPlanet()
	{
		$this->assertTrue(PlanetViewInput::canView($this->planet(), 3));
	}

	public function testForeignPlanetMoonAndMissingPlanetAreDenied()
	{
		$this->assertFalse(PlanetViewInput::canView($this->planet(), 4));
		$this->assertFalse(PlanetViewInput::canView($this->planet(array('planet_type' => 3)), 3));
		$this->assertFalse(PlanetViewInput::canView(array(), 3));
		$this->assertFalse(PlanetViewInput::canView(false, 3));
	}

	public function testQueuedElementIdsAreReadFromSerializedQueue()
	{
		$queue	= serialize(array(
			array(1, 13, 100, 1000, 'build'),
			array(21, 1, 200, 1200, 'build'),
			array(1, 14, 300, 1500, 'build'),
		));
		$this->assertSame(array(1, 21), PlanetViewInput::queuedElementIds($queue));
	}

	public function testEmptyOrBrokenQueueYieldsNoQueuedElements()
	{
		$this->assertSame(array(), PlanetViewInput::queuedElementIds(''));
		$this->assertSame(array(), PlanetViewInput::queuedElementIds(null));
		$this->assertSame(array(), PlanetViewInput::queuedElementIds('garbage'));
		$this->assertSame(array(), PlanetViewInput::queuedElementIds(serialize('x')));
	}

	public function testFromPlanetCollectsServiceInputs()
	{
		$planet	= $this->planet(array('b_building_id' => serialize(array(array(2, 1, 10, 20, 'build')))));
		$input	= PlanetViewInput::fromPlanet($planet, $this->resource, array(1, 2, 6, 21, 99), function($elementId) {
			return $elementId !== 21;
		});

		$this->assertSame('wasserplanet04', $input['imageName']);
		$this->assertSame(array(1 => 12, 2 => 0, 6 => 2, 21 => 0, 99 => 0), $input['levels']);
		$this->assertSame(array(2), $input['queuedElementIds']);
		$this->assertSame(array(1, 2, 6, 99), $input['accessibleElementIds']);
	}

	public function testFromPlanetCollectsUrbanizationInputs()
	{
		$planet	= $this->planet(array('field_current' => '37'));
		$input	= PlanetViewInput::fromPlanet($planet, $this->resource, array(1), function() { return true; }, 180);

		$this->assertSame(array('planetId' => 7, 'fieldsUsed' => 37, 'fieldsMax' => 180), $input['urbanization']);
	}

	public function testUrbanizationInputsDefaultToZero()
	{
		$planet	= $this->planet();
		$input	= PlanetViewInput::fromPlanet($planet, $this->resource, array(1), function() { return true; });

		$this->assertSame(array('planetId' => 7, 'fieldsUsed' => 0, 'fieldsMax' => 0), $input['urbanization']);
	}
}
