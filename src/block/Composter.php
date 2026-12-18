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

final class Composter extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:composter';
	protected const SHAPE = 'composter';
	protected const FLAME = 5;
	protected const FLAMMABILITY = 20;
	protected const PROPERTY_TYPES = ['composter_fill_level' => 'int'];
	protected const STATE_TABLE = [
		['composter_fill_level' => 0],
		['composter_fill_level' => 1],
		['composter_fill_level' => 2],
		['composter_fill_level' => 3],
		['composter_fill_level' => 4],
		['composter_fill_level' => 5],
		['composter_fill_level' => 6],
		['composter_fill_level' => 7],
		['composter_fill_level' => 8],
	];
}
