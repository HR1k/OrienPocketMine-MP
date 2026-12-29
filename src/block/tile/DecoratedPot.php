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

use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\convert\TypeConverter;

final class DecoratedPot extends PreservedDecorationTile{

	private const TAG_SHERDS = "sherds";

	protected function addAdditionalSpawnData(CompoundTag $nbt, TypeConverter $typeConverter) : void{
		$sherds = $this->savedData?->getTag(self::TAG_SHERDS);
		if($sherds instanceof ListTag && $sherds->getTagType() === NBT::TAG_String && $sherds->getCount() === 4){
			$nbt->setTag(self::TAG_SHERDS, clone $sherds);
		}else{
			$nbt->setTag(self::TAG_SHERDS, new ListTag([
				new StringTag("minecraft:brick"),
				new StringTag("minecraft:brick"),
				new StringTag("minecraft:brick"),
				new StringTag("minecraft:brick")
			], NBT::TAG_String));
		}
	}
}
