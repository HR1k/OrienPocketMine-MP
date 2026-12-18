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

final class MangrovePropagule extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:mangrove_propagule';
	protected const SHAPE = 'plant';
	protected const FLAME = 0;
	protected const FLAMMABILITY = 0;
	protected const PROPERTY_TYPES = ['hanging' => 'byte', 'propagule_stage' => 'int'];
	protected const STATE_TABLE = [
		['hanging' => 0, 'propagule_stage' => 0],
		['hanging' => 0, 'propagule_stage' => 1],
		['hanging' => 0, 'propagule_stage' => 2],
		['hanging' => 0, 'propagule_stage' => 3],
		['hanging' => 0, 'propagule_stage' => 4],
		['hanging' => 1, 'propagule_stage' => 0],
		['hanging' => 1, 'propagule_stage' => 1],
		['hanging' => 1, 'propagule_stage' => 2],
		['hanging' => 1, 'propagule_stage' => 3],
		['hanging' => 1, 'propagule_stage' => 4],
	];
}
