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
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\item\Item;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\BlockTransaction;
use function abs;

class Observer extends Opaque implements AnyFacing{
	use AnyFacingTrait;

	protected bool $powered = false;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->facing($this->facing);
		$w->bool($this->powered);
	}

	public function isPowered() : bool{
		return $this->powered;
	}

	public function setPowered(bool $powered) : self{
		$this->powered = $powered;
		return $this;
	}

	public function place(
		BlockTransaction $tx,
		Item $item,
		Block $blockReplace,
		Block $blockClicked,
		int $face,
		Vector3 $clickVector,
		?Player $player = null
	) : bool{
		if($player !== null){
			$eye = $player->getEyePos();
			$pos = $blockReplace->getPosition();

			$near =
				abs($eye->x - ($pos->x + 0.5)) < 2.0 &&
				abs($eye->z - ($pos->z + 0.5)) < 2.0;

			if($near && $eye->y - $pos->y > 2.0){
				$this->facing = Facing::DOWN;
			}elseif($near && $pos->y > $eye->y){
				$this->facing = Facing::UP;
			}else{
				$this->facing = $player->getHorizontalFacing();
			}
		}else{
			$this->facing = Facing::opposite($face);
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
