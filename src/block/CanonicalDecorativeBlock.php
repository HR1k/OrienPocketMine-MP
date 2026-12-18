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

use pocketmine\block\utils\SupportType;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\BlockStateDeserializeException;
use pocketmine\data\bedrock\block\convert\BlockStateReader;
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\item\Item;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\player\Player;
use pocketmine\utils\Utils;
use pocketmine\world\BlockTransaction;
use function count;
use function is_int;
use function is_string;
use function json_encode;
use function ksort;

/**
 * Native stateful decoration. Each concrete block has its own type ID and exact
 * canonical Bedrock states. Survival interactions and tile inventories are out
 * of scope; non-full collision boxes are decorative approximations.
 */
abstract class CanonicalDecorativeBlock extends Block{
	protected const BEDROCK_ID = "";
	/** @var array<string, string> */
	protected const PROPERTY_TYPES = [];
	/** @var list<array<string, int|string>> */
	protected const STATE_TABLE = [[]];
	protected const SHAPE = "full";
	protected const FLAME = 0;
	protected const FLAMMABILITY = 0;
	private int $canonicalIndex = 0;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$max = count(static::STATE_TABLE) - 1;
		if($max > 0) $w->boundedIntAuto(0, $max, $this->canonicalIndex);
	}

	/** @return array<string, int|string> */
	public function getCanonicalProperties() : array{
		return static::STATE_TABLE[$this->canonicalIndex];
	}

	/** @param array<string, int|string> $values */
	public function setCanonicalProperties(array $values) : self{
		ksort($values);
		foreach(static::STATE_TABLE as $i => $properties){
			if($properties === $values){
				$this->canonicalIndex = $i;
				return $this;
			}
		}
		throw new BlockStateDeserializeException("Unknown canonical state for " . static::BEDROCK_ID . ": " . json_encode($values));
	}

	public function decodeCanonicalState(BlockStateReader $in) : self{
		$values = [];
		foreach(Utils::stringifyKeys(static::PROPERTY_TYPES) as $key => $type){
			$values[$key] = match($type){
				"byte" => (int) $in->readBool($key),
				"int" => $in->readInt($key),
				"string" => $in->readString($key),
				default => throw new \LogicException("Unknown canonical property type")
			};
		}
		return $this->setCanonicalProperties($values);
	}

	public function serializeCanonicalState() : BlockStateData{
		$tags = [];
		foreach(Utils::stringifyKeys($this->getCanonicalProperties()) as $key => $value){
			$tags[$key] = match(static::PROPERTY_TYPES[$key]){
				"byte" => new ByteTag(is_int($value) ? $value : throw new \LogicException("Expected integer byte property")),
				"int" => new IntTag(is_int($value) ? $value : throw new \LogicException("Expected integer property")),
				"string" => new StringTag(is_string($value) ? $value : throw new \LogicException("Expected string property")),
				default => throw new \LogicException("Unknown canonical property type")
			};
		}
		return BlockStateData::current(static::BEDROCK_ID, $tags);
	}

	public function isTransparent() : bool{ return static::SHAPE !== "full"; }
	public function isSolid() : bool{ return static::SHAPE !== "plant"; }
	public function getSupportType(int $facing) : SupportType{
		return static::SHAPE === "full" ? SupportType::FULL : SupportType::NONE;
	}
	public function canClimb() : bool{ return static::SHAPE === "scaffolding"; }
	public function getFlameEncouragement() : int{ return static::FLAME; }
	public function getFlammability() : int{ return static::FLAMMABILITY; }

	protected function recalculateCollisionBoxes() : array{
		$p = $this->getCanonicalProperties();
		switch(static::SHAPE){
			case "plant": return [];
			case "full": return [AxisAlignedBB::one()];
			case "composter":
				return [
					new AxisAlignedBB(0,0,0,1,2 / 16,1),
					new AxisAlignedBB(0,2 / 16,0,2 / 16,1,1),
					new AxisAlignedBB(14 / 16,2 / 16,0,1,1,1),
					new AxisAlignedBB(2 / 16,2 / 16,0,14 / 16,1,2 / 16),
					new AxisAlignedBB(2 / 16,2 / 16,14 / 16,14 / 16,1,1)
				];
			case "shelf":
				return [match($p["minecraft:cardinal_direction"]){
					"north" => new AxisAlignedBB(0,0,0.5,1,1,1),
					"south" => new AxisAlignedBB(0,0,0,1,1,0.5),
					"west" => new AxisAlignedBB(0.5,0,0,1,1,1),
					"east" => new AxisAlignedBB(0,0,0,0.5,1,1),
					default => throw new \LogicException("Invalid shelf direction")
				}];
			case "scaffolding":
				$boxes = [new AxisAlignedBB(0,14 / 16,0,1,1,1)];
				if(($p["bottom"] ?? 0) === 1) $boxes[] = new AxisAlignedBB(0,0,0,1,2 / 16,1);
				return $boxes;
			case "grindstone":
				$direction = $p["direction"];
				if(!is_int($direction)){
					throw new \LogicException("Invalid grindstone direction");
				}
				$attachment = $p["attachment"];
				$low = $attachment === "hanging" ? 3 / 16 : 0;
				$high = $attachment === "standing" ? 13 / 16 : 1;
				return [$direction % 2 === 0
					? new AxisAlignedBB(1 / 16,$low,2 / 16,15 / 16,$high,14 / 16)
					: new AxisAlignedBB(2 / 16,$low,1 / 16,14 / 16,$high,15 / 16)];
			case "pot":
				return [new AxisAlignedBB(1 / 16,0,1 / 16,15 / 16,14 / 16,15 / 16),
					new AxisAlignedBB(4 / 16,14 / 16,4 / 16,12 / 16,1,12 / 16)];
			case "egg":
				return [$p["turtle_egg_count"] === "one_egg"
					? new AxisAlignedBB(3 / 16,0,3 / 16,12 / 16,7 / 16,12 / 16)
					: new AxisAlignedBB(1 / 16,0,1 / 16,15 / 16,7 / 16,15 / 16)];
			case "dripstone":
				$radius = match($p["dripstone_thickness"]){
					"base" => 6 / 16, "middle" => 4 / 16, "frustum" => 3 / 16,
					"tip", "merge" => 2 / 16,
					default => throw new \LogicException("Invalid dripstone thickness")
				};
				$hanging = $p["hanging"] === 1;
				$merged = $p["dripstone_thickness"] === "merge";
				$tip = $p["dripstone_thickness"] === "tip";
				$minY = $tip && !$merged && $hanging ? 5 / 16 : 0;
				$maxY = $tip && !$merged && !$hanging ? 11 / 16 : 1;
				return [new AxisAlignedBB(0.5 - $radius,$minY,0.5 - $radius,0.5 + $radius,$maxY,0.5 + $radius)];
		}
		return [];
	}

	public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null) : bool{
		$p = $this->getCanonicalProperties();
		if($player !== null){
			$facing = Facing::opposite($player->getHorizontalFacing());
			$cardinal = match($facing){
				Facing::NORTH => "north", Facing::SOUTH => "south",
				Facing::WEST => "west", Facing::EAST => "east",
				default => throw new \LogicException("Invalid horizontal facing")
			};
			if(isset($p["minecraft:cardinal_direction"])) $p["minecraft:cardinal_direction"] = $cardinal;
			if(isset($p["direction"])) $p["direction"] = match($cardinal){
				"south" => 0, "west" => 1, "north" => 2, "east" => 3
			};
		}
		if(isset($p["hanging"])) $p["hanging"] = (int) ($face === Facing::DOWN);
		if(isset($p["attachment"])) $p["attachment"] = match($face){
			Facing::UP => "standing", Facing::DOWN => "hanging", default => "side"
		};
		$this->setCanonicalProperties($p);
		return parent::place($tx,$item,$blockReplace,$blockClicked,$face,$clickVector,$player);
	}
}
