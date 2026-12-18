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

final class Grindstone extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:grindstone';
	protected const SHAPE = 'grindstone';
	protected const FLAME = 0;
	protected const FLAMMABILITY = 0;
	protected const PROPERTY_TYPES = ['attachment' => 'string', 'direction' => 'int'];
	protected const STATE_TABLE = [
		['attachment' => 'standing', 'direction' => 0],
		['attachment' => 'standing', 'direction' => 1],
		['attachment' => 'standing', 'direction' => 2],
		['attachment' => 'standing', 'direction' => 3],
		['attachment' => 'hanging', 'direction' => 0],
		['attachment' => 'hanging', 'direction' => 1],
		['attachment' => 'hanging', 'direction' => 2],
		['attachment' => 'hanging', 'direction' => 3],
		['attachment' => 'side', 'direction' => 0],
		['attachment' => 'side', 'direction' => 1],
		['attachment' => 'side', 'direction' => 2],
		['attachment' => 'side', 'direction' => 3],
		['attachment' => 'multiple', 'direction' => 0],
		['attachment' => 'multiple', 'direction' => 1],
		['attachment' => 'multiple', 'direction' => 2],
		['attachment' => 'multiple', 'direction' => 3],
	];
}
