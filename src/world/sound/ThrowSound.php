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

namespace pocketmine\world\sound;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;

class ThrowSound extends ProtocolSound{

	public function __construct(private ?string $projectileType = null){}

	public function encode(Vector3 $pos) : array{
		// Since 26.70, PLAYER + THROW plays the ender eye launch sound.
		// Keep older clients and direct encode() calls compatible. On newer
		// clients, use the projectile's sound mapping, or the legacy generic
		// bow-like throw sound (SNOWBALL) for callers without a known type.
		$entityType = EntityIds::PLAYER;
		if(isset($this->protocolId) && $this->protocolId >= ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26){
			$entityType = match($this->projectileType){
				EntityIds::EGG,
				EntityIds::ENDER_PEARL,
				EntityIds::EYE_OF_ENDER_SIGNAL,
				EntityIds::FISHING_HOOK,
				EntityIds::ICE_BOMB,
				EntityIds::LINGERING_POTION,
				EntityIds::SNOWBALL,
				EntityIds::SPLASH_POTION,
				EntityIds::WIND_CHARGE_PROJECTILE,
				EntityIds::XP_BOTTLE => $this->projectileType,
				default => EntityIds::SNOWBALL
			};
		}
		return [LevelSoundEventPacket::create(LevelSoundEvent::THROW, $pos, -1, $entityType, false, false, -1, null)];
	}
}
