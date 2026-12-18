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

final class PointedDripstone extends CanonicalDecorativeBlock{
	protected const BEDROCK_ID = 'minecraft:pointed_dripstone';
	protected const SHAPE = 'dripstone';
	protected const FLAME = 0;
	protected const FLAMMABILITY = 0;
	protected const PROPERTY_TYPES = ['dripstone_thickness' => 'string', 'hanging' => 'byte'];
	protected const STATE_TABLE = [
		['dripstone_thickness' => 'tip', 'hanging' => 0],
		['dripstone_thickness' => 'frustum', 'hanging' => 0],
		['dripstone_thickness' => 'middle', 'hanging' => 0],
		['dripstone_thickness' => 'base', 'hanging' => 0],
		['dripstone_thickness' => 'merge', 'hanging' => 0],
		['dripstone_thickness' => 'tip', 'hanging' => 1],
		['dripstone_thickness' => 'frustum', 'hanging' => 1],
		['dripstone_thickness' => 'middle', 'hanging' => 1],
		['dripstone_thickness' => 'base', 'hanging' => 1],
		['dripstone_thickness' => 'merge', 'hanging' => 1],
	];
}
