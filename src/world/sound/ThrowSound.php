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
use pocketmine\network\mcpe\protocol\PlaySoundPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;
use function mt_rand;

class ThrowSound extends ProtocolSound{

	public function __construct(private ?string $projectileType = null){}

	public function encode(Vector3 $pos) : array{
		// The generic player THROW event resolves to the ender-eye sound on newer clients.
		// Send the vanilla throwable sound directly, retaining the dedicated pearl event.
		if(isset($this->protocolId) && $this->protocolId >= ProtocolInfo::PROTOCOL_1_26_70 && $this->projectileType !== EntityIds::ENDER_PEARL){
			return [PlaySoundPacket::create("random.bow", $pos->x, $pos->y, $pos->z, 0.5, mt_rand(33, 50) / 100, 0, false, null, null, null, null)];
		}

		// Preview has a distinct ender pearl throw sound; the player throw event
		// resolves to the ender eye launch sound. Preserve legacy behavior.
		$entityType = isset($this->protocolId) && $this->protocolId >= ProtocolInfo::PROTOCOL_1_26_70 && $this->projectileType === EntityIds::ENDER_PEARL ?
			EntityIds::ENDER_PEARL : EntityIds::PLAYER;
		return [LevelSoundEventPacket::create(LevelSoundEvent::THROW, $pos, -1, $entityType, false, false, -1, null)];
	}
}
