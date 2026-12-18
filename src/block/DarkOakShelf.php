<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\block;

final class DarkOakShelf extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:dark_oak_shelf';
	protected const SHAPE = 'shelf';
	protected const FLAME = 30;
	protected const FLAMMABILITY = 20;
	protected const PROPERTY_TYPES = ['minecraft:cardinal_direction' => 'string', 'powered_bit' => 'byte', 'powered_shelf_type' => 'int'];
	protected const STATE_TABLE = [
		['minecraft:cardinal_direction' => 'south', 'powered_bit' => 0, 'powered_shelf_type' => 0],
		['minecraft:cardinal_direction' => 'south', 'powered_bit' => 0, 'powered_shelf_type' => 1],
		['minecraft:cardinal_direction' => 'south', 'powered_bit' => 0, 'powered_shelf_type' => 2],
		['minecraft:cardinal_direction' => 'south', 'powered_bit' => 0, 'powered_shelf_type' => 3],
		['minecraft:cardinal_direction' => 'south', 'powered_bit' => 1, 'powered_shelf_type' => 0],
		['minecraft:cardinal_direction' => 'south', 'powered_bit' => 1, 'powered_shelf_type' => 1],
		['minecraft:cardinal_direction' => 'south', 'powered_bit' => 1, 'powered_shelf_type' => 2],
		['minecraft:cardinal_direction' => 'south', 'powered_bit' => 1, 'powered_shelf_type' => 3],
		['minecraft:cardinal_direction' => 'west', 'powered_bit' => 0, 'powered_shelf_type' => 0],
		['minecraft:cardinal_direction' => 'west', 'powered_bit' => 0, 'powered_shelf_type' => 1],
		['minecraft:cardinal_direction' => 'west', 'powered_bit' => 0, 'powered_shelf_type' => 2],
		['minecraft:cardinal_direction' => 'west', 'powered_bit' => 0, 'powered_shelf_type' => 3],
		['minecraft:cardinal_direction' => 'west', 'powered_bit' => 1, 'powered_shelf_type' => 0],
		['minecraft:cardinal_direction' => 'west', 'powered_bit' => 1, 'powered_shelf_type' => 1],
		['minecraft:cardinal_direction' => 'west', 'powered_bit' => 1, 'powered_shelf_type' => 2],
		['minecraft:cardinal_direction' => 'west', 'powered_bit' => 1, 'powered_shelf_type' => 3],
		['minecraft:cardinal_direction' => 'north', 'powered_bit' => 0, 'powered_shelf_type' => 0],
		['minecraft:cardinal_direction' => 'north', 'powered_bit' => 0, 'powered_shelf_type' => 1],
		['minecraft:cardinal_direction' => 'north', 'powered_bit' => 0, 'powered_shelf_type' => 2],
		['minecraft:cardinal_direction' => 'north', 'powered_bit' => 0, 'powered_shelf_type' => 3],
		['minecraft:cardinal_direction' => 'north', 'powered_bit' => 1, 'powered_shelf_type' => 0],
		['minecraft:cardinal_direction' => 'north', 'powered_bit' => 1, 'powered_shelf_type' => 1],
		['minecraft:cardinal_direction' => 'north', 'powered_bit' => 1, 'powered_shelf_type' => 2],
		['minecraft:cardinal_direction' => 'north', 'powered_bit' => 1, 'powered_shelf_type' => 3],
		['minecraft:cardinal_direction' => 'east', 'powered_bit' => 0, 'powered_shelf_type' => 0],
		['minecraft:cardinal_direction' => 'east', 'powered_bit' => 0, 'powered_shelf_type' => 1],
		['minecraft:cardinal_direction' => 'east', 'powered_bit' => 0, 'powered_shelf_type' => 2],
		['minecraft:cardinal_direction' => 'east', 'powered_bit' => 0, 'powered_shelf_type' => 3],
		['minecraft:cardinal_direction' => 'east', 'powered_bit' => 1, 'powered_shelf_type' => 0],
		['minecraft:cardinal_direction' => 'east', 'powered_bit' => 1, 'powered_shelf_type' => 1],
		['minecraft:cardinal_direction' => 'east', 'powered_bit' => 1, 'powered_shelf_type' => 2],
		['minecraft:cardinal_direction' => 'east', 'powered_bit' => 1, 'powered_shelf_type' => 3],
	];
}
