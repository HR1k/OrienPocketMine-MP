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

namespace pocketmine\block\tile;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\network\mcpe\convert\TypeConverter;

final class PistonArm extends Spawnable{

	private bool $sticky = false;

	public function readSaveData(CompoundTag $nbt) : void{
		$this->sticky = $nbt->getByte("Sticky", 0) !== 0;
		$this->clearSpawnCompoundCache();
	}

	private function writeRetractedState(CompoundTag $nbt) : void{
		$nbt->setFloat("Progress", 0.0);
		$nbt->setFloat("LastProgress", 0.0);
		$nbt->setByte("State", 0);
		$nbt->setByte("NewState", 0);
		$nbt->setByte("Sticky", $this->sticky ? 1 : 0);
		$nbt->setTag("AttachedBlocks", new ListTag([], 3));
		$nbt->setTag("BreakBlocks", new ListTag([], 3));
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		$this->writeRetractedState($nbt);
	}

	protected function addAdditionalSpawnData(
		CompoundTag $nbt,
		TypeConverter $typeConverter
	) : void{
		$this->writeRetractedState($nbt);
	}
}
