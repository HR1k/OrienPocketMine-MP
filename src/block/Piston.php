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

use pocketmine\block\utils\AnyFacing;
use pocketmine\block\utils\AnyFacingTrait;
use function abs;

class Piston extends Opaque implements AnyFacing{
	use AnyFacingTrait;

	public function place(
					\pocketmine\world\BlockTransaction $tx,
					\pocketmine\item\Item $item,
					Block $blockReplace,
					Block $blockClicked,
					int $face,
					\pocketmine\math\Vector3 $clickVector,
					?\pocketmine\player\Player $player = null
				) : bool{
					if($player !== null){
						$eye = $player->getEyePos();
$pos = $blockReplace->getPosition();

$near = abs($eye->x - ($pos->x + 0.5)) < 2.0 &&
		abs($eye->z - ($pos->z + 0.5)) < 2.0;

$pitch = 0;

if($near){
	if($eye->y - $pos->y > 2.0){
		$pitch = 90;
	}elseif($pos->y > $eye->y){
		$pitch = -90;
	}
}

						if($pitch > 45){
							$this->facing = \pocketmine\math\Facing::UP;
						}elseif($pitch < -45){
							$this->facing = \pocketmine\math\Facing::DOWN;
						}else{
							$this->facing = \pocketmine\math\Facing::opposite(
								$player->getHorizontalFacing()
							);
						}
					}else{
						$this->facing = $face;
					}

					if($player !== null &&
	$this->facing !== \pocketmine\math\Facing::UP &&
	$this->facing !== \pocketmine\math\Facing::DOWN
){
	$this->facing = \pocketmine\math\Facing::opposite($this->facing);
}

					return parent::place(
						$tx,
						$item,
						$blockReplace,
						$blockClicked,
						$face,
						$clickVector,
						$player
					);
				}
}
