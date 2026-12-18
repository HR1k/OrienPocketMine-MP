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

final class Kelp extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:kelp';
	protected const SHAPE = 'plant';
	protected const FLAME = 0;
	protected const FLAMMABILITY = 0;
	protected const PROPERTY_TYPES = ['kelp_age' => 'int'];
	protected const STATE_TABLE = [
		['kelp_age' => 0],
		['kelp_age' => 1],
		['kelp_age' => 2],
		['kelp_age' => 3],
		['kelp_age' => 4],
		['kelp_age' => 5],
		['kelp_age' => 6],
		['kelp_age' => 7],
		['kelp_age' => 8],
		['kelp_age' => 9],
		['kelp_age' => 10],
		['kelp_age' => 11],
		['kelp_age' => 12],
		['kelp_age' => 13],
		['kelp_age' => 14],
		['kelp_age' => 15],
		['kelp_age' => 16],
		['kelp_age' => 17],
		['kelp_age' => 18],
		['kelp_age' => 19],
		['kelp_age' => 20],
		['kelp_age' => 21],
		['kelp_age' => 22],
		['kelp_age' => 23],
		['kelp_age' => 24],
		['kelp_age' => 25],
	];
}
