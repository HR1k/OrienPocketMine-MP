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

final class LeafLitter extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:leaf_litter';
	protected const SHAPE = 'plant';
	protected const FLAME = 60;
	protected const FLAMMABILITY = 100;
	protected const PROPERTY_TYPES = ['growth' => 'int', 'minecraft:cardinal_direction' => 'string'];
	protected const STATE_TABLE = [
		['growth' => 0, 'minecraft:cardinal_direction' => 'south'],
		['growth' => 1, 'minecraft:cardinal_direction' => 'south'],
		['growth' => 2, 'minecraft:cardinal_direction' => 'south'],
		['growth' => 3, 'minecraft:cardinal_direction' => 'south'],
		['growth' => 4, 'minecraft:cardinal_direction' => 'south'],
		['growth' => 5, 'minecraft:cardinal_direction' => 'south'],
		['growth' => 6, 'minecraft:cardinal_direction' => 'south'],
		['growth' => 7, 'minecraft:cardinal_direction' => 'south'],
		['growth' => 0, 'minecraft:cardinal_direction' => 'west'],
		['growth' => 1, 'minecraft:cardinal_direction' => 'west'],
		['growth' => 2, 'minecraft:cardinal_direction' => 'west'],
		['growth' => 3, 'minecraft:cardinal_direction' => 'west'],
		['growth' => 4, 'minecraft:cardinal_direction' => 'west'],
		['growth' => 5, 'minecraft:cardinal_direction' => 'west'],
		['growth' => 6, 'minecraft:cardinal_direction' => 'west'],
		['growth' => 7, 'minecraft:cardinal_direction' => 'west'],
		['growth' => 0, 'minecraft:cardinal_direction' => 'north'],
		['growth' => 1, 'minecraft:cardinal_direction' => 'north'],
		['growth' => 2, 'minecraft:cardinal_direction' => 'north'],
		['growth' => 3, 'minecraft:cardinal_direction' => 'north'],
		['growth' => 4, 'minecraft:cardinal_direction' => 'north'],
		['growth' => 5, 'minecraft:cardinal_direction' => 'north'],
		['growth' => 6, 'minecraft:cardinal_direction' => 'north'],
		['growth' => 7, 'minecraft:cardinal_direction' => 'north'],
		['growth' => 0, 'minecraft:cardinal_direction' => 'east'],
		['growth' => 1, 'minecraft:cardinal_direction' => 'east'],
		['growth' => 2, 'minecraft:cardinal_direction' => 'east'],
		['growth' => 3, 'minecraft:cardinal_direction' => 'east'],
		['growth' => 4, 'minecraft:cardinal_direction' => 'east'],
		['growth' => 5, 'minecraft:cardinal_direction' => 'east'],
		['growth' => 6, 'minecraft:cardinal_direction' => 'east'],
		['growth' => 7, 'minecraft:cardinal_direction' => 'east'],
	];
}
