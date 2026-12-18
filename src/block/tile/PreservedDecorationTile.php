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
use pocketmine\VersionInfo;

/**
 * Preserves block-entity save data without exposing arbitrary NBT to clients.
 * This is compatibility support, not an implementation of container or bee AI.
 */
abstract class PreservedDecorationTile extends Spawnable{

	protected ?CompoundTag $savedData = null;

	public function readSaveData(CompoundTag $nbt) : void{
		$this->savedData = clone $nbt;
		$this->savedData->removeTag(self::TAG_ID, self::TAG_X, self::TAG_Y, self::TAG_Z, VersionInfo::TAG_WORLD_DATA_VERSION);
		$this->clearSpawnCompoundCache();
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		if($this->savedData !== null){
			foreach($this->savedData as $name => $tag){
				$nbt->setTag($name, clone $tag);
			}
		}
	}
}
