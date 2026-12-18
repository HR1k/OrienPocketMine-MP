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

final class Scaffolding extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:scaffolding';
	protected const SHAPE = 'scaffolding';
	protected const FLAME = 60;
	protected const FLAMMABILITY = 20;
	protected const PROPERTY_TYPES = ['bottom' => 'byte', 'stability' => 'int', 'stability_check' => 'byte'];
	protected const STATE_TABLE = [
		['bottom' => 0, 'stability' => 0, 'stability_check' => 0],
		['bottom' => 0, 'stability' => 1, 'stability_check' => 0],
		['bottom' => 0, 'stability' => 2, 'stability_check' => 0],
		['bottom' => 0, 'stability' => 3, 'stability_check' => 0],
		['bottom' => 0, 'stability' => 4, 'stability_check' => 0],
		['bottom' => 0, 'stability' => 5, 'stability_check' => 0],
		['bottom' => 0, 'stability' => 6, 'stability_check' => 0],
		['bottom' => 0, 'stability' => 7, 'stability_check' => 0],
		['bottom' => 0, 'stability' => 0, 'stability_check' => 1],
		['bottom' => 0, 'stability' => 1, 'stability_check' => 1],
		['bottom' => 0, 'stability' => 2, 'stability_check' => 1],
		['bottom' => 0, 'stability' => 3, 'stability_check' => 1],
		['bottom' => 0, 'stability' => 4, 'stability_check' => 1],
		['bottom' => 0, 'stability' => 5, 'stability_check' => 1],
		['bottom' => 0, 'stability' => 6, 'stability_check' => 1],
		['bottom' => 0, 'stability' => 7, 'stability_check' => 1],
		['bottom' => 1, 'stability' => 0, 'stability_check' => 0],
		['bottom' => 1, 'stability' => 1, 'stability_check' => 0],
		['bottom' => 1, 'stability' => 2, 'stability_check' => 0],
		['bottom' => 1, 'stability' => 3, 'stability_check' => 0],
		['bottom' => 1, 'stability' => 4, 'stability_check' => 0],
		['bottom' => 1, 'stability' => 5, 'stability_check' => 0],
		['bottom' => 1, 'stability' => 6, 'stability_check' => 0],
		['bottom' => 1, 'stability' => 7, 'stability_check' => 0],
		['bottom' => 1, 'stability' => 0, 'stability_check' => 1],
		['bottom' => 1, 'stability' => 1, 'stability_check' => 1],
		['bottom' => 1, 'stability' => 2, 'stability_check' => 1],
		['bottom' => 1, 'stability' => 3, 'stability_check' => 1],
		['bottom' => 1, 'stability' => 4, 'stability_check' => 1],
		['bottom' => 1, 'stability' => 5, 'stability_check' => 1],
		['bottom' => 1, 'stability' => 6, 'stability_check' => 1],
		['bottom' => 1, 'stability' => 7, 'stability_check' => 1],
	];
}
