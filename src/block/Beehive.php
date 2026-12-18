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

final class Beehive extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:beehive';
	protected const SHAPE = 'full';
	protected const FLAME = 5;
	protected const FLAMMABILITY = 20;
	protected const PROPERTY_TYPES = ['direction' => 'int', 'honey_level' => 'int'];
	protected const STATE_TABLE = [
		['direction' => 0, 'honey_level' => 0],
		['direction' => 1, 'honey_level' => 0],
		['direction' => 2, 'honey_level' => 0],
		['direction' => 3, 'honey_level' => 0],
		['direction' => 0, 'honey_level' => 1],
		['direction' => 1, 'honey_level' => 1],
		['direction' => 2, 'honey_level' => 1],
		['direction' => 3, 'honey_level' => 1],
		['direction' => 0, 'honey_level' => 2],
		['direction' => 1, 'honey_level' => 2],
		['direction' => 2, 'honey_level' => 2],
		['direction' => 3, 'honey_level' => 2],
		['direction' => 0, 'honey_level' => 3],
		['direction' => 1, 'honey_level' => 3],
		['direction' => 2, 'honey_level' => 3],
		['direction' => 3, 'honey_level' => 3],
		['direction' => 0, 'honey_level' => 4],
		['direction' => 1, 'honey_level' => 4],
		['direction' => 2, 'honey_level' => 4],
		['direction' => 3, 'honey_level' => 4],
		['direction' => 0, 'honey_level' => 5],
		['direction' => 1, 'honey_level' => 5],
		['direction' => 2, 'honey_level' => 5],
		['direction' => 3, 'honey_level' => 5],
	];
}
