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

final class TurtleEgg extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:turtle_egg';
	protected const SHAPE = 'egg';
	protected const FLAME = 0;
	protected const FLAMMABILITY = 0;
	protected const PROPERTY_TYPES = ['cracked_state' => 'string', 'turtle_egg_count' => 'string'];
	protected const STATE_TABLE = [
		['cracked_state' => 'no_cracks', 'turtle_egg_count' => 'one_egg'],
		['cracked_state' => 'no_cracks', 'turtle_egg_count' => 'two_egg'],
		['cracked_state' => 'no_cracks', 'turtle_egg_count' => 'three_egg'],
		['cracked_state' => 'no_cracks', 'turtle_egg_count' => 'four_egg'],
		['cracked_state' => 'cracked', 'turtle_egg_count' => 'one_egg'],
		['cracked_state' => 'cracked', 'turtle_egg_count' => 'two_egg'],
		['cracked_state' => 'cracked', 'turtle_egg_count' => 'three_egg'],
		['cracked_state' => 'cracked', 'turtle_egg_count' => 'four_egg'],
		['cracked_state' => 'max_cracked', 'turtle_egg_count' => 'one_egg'],
		['cracked_state' => 'max_cracked', 'turtle_egg_count' => 'two_egg'],
		['cracked_state' => 'max_cracked', 'turtle_egg_count' => 'three_egg'],
		['cracked_state' => 'max_cracked', 'turtle_egg_count' => 'four_egg'],
	];
}
