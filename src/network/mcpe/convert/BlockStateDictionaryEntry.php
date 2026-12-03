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

namespace pocketmine\network\mcpe\convert;

use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\Tag;
use pocketmine\nbt\TreeRoot;
use pocketmine\utils\Utils;
use function count;
use function ksort;
use const SORT_STRING;

final class BlockStateDictionaryEntry{
	/**
	 * @var string[]
	 * @phpstan-var array<string, string>
	 */
	private static array $uniqueRawStates = [];

	/**
	 * @phpstan-var array<string, int>
	 */
	private static array $rawStateIds = [];
	private static int $nextRawStateId = 0;

	/**
	 * @var string[]
	 * @phpstan-var array<string, string>
	 */
	private static array $uniqueStateNames = [];

	/**
	 * @phpstan-var array<string, int>
	 */
	private static array $stateNameIds = [];
	private static int $nextStateNameId = 0;

	/**
	 * Interned entries without oldBlockStateData, keyed by bit-packed int (or string fallback for extreme IDs).
	 * @phpstan-var array<int|string, self>
	 */
	private static array $internedEntries = [];

	/**
	 * Interned entries with oldBlockStateData, keyed by compact integer-ID tuple string.
	 * @phpstan-var array<string, self>
	 */
	private static array $internedOldEntries = [];

	private static ?LittleEndianNbtSerializer $nbtSerializer = null;

	private string $rawStateProperties;
	private ?string $oldStateName = null;
	private ?string $oldRawStateProperties = null;
	private ?int $oldVersion = null;

	/**
	 * @param Tag[] $stateProperties
	 * @phpstan-param array<string, Tag> $stateProperties
	 */
	public function __construct(
		private string $stateName,
		array $stateProperties,
		private int $meta,
		?BlockStateData $oldBlockStateData
	){
		$this->stateName = self::$uniqueStateNames[$stateName] ??= $stateName;
		$rawStateProperties = self::encodeStateProperties($stateProperties);
		$this->rawStateProperties = self::$uniqueRawStates[$rawStateProperties] ??= $rawStateProperties;
		if($oldBlockStateData !== null){
			$oldName = $oldBlockStateData->getName();
			$this->oldStateName = self::$uniqueStateNames[$oldName] ??= $oldName;
			$oldRawStateProperties = self::encodeStateProperties($oldBlockStateData->getStates());
			$this->oldRawStateProperties = self::$uniqueRawStates[$oldRawStateProperties] ??= $oldRawStateProperties;
			$this->oldVersion = $oldBlockStateData->getVersion();
		}
	}

	/**
	 * @internal
	 *
	 * @param Tag[] $stateProperties
	 * @phpstan-param array<string, Tag> $stateProperties
	 */
	public static function intern(string $stateName, array $stateProperties, int $meta, ?BlockStateData $oldBlockStateData) : self{
		$stateName = self::$uniqueStateNames[$stateName] ??= $stateName;
		$nameId = self::$stateNameIds[$stateName] ??= self::$nextStateNameId++;

		$rawStateProperties = self::encodeStateProperties($stateProperties);
		$rawStateProperties = self::$uniqueRawStates[$rawStateProperties] ??= $rawStateProperties;
		$rawPropsId = self::$rawStateIds[$rawStateProperties] ??= self::$nextRawStateId++;

		if($oldBlockStateData === null){
			if($nameId < 0x100000 && $rawPropsId < 0x1000000 && $meta >= 0 && $meta < 0x10000){
				$key = ($nameId << 40) | ($rawPropsId << 16) | $meta;
			}else{
				$key = "$nameId:$rawPropsId:$meta";
			}
			if(isset(self::$internedEntries[$key])){
				return self::$internedEntries[$key];
			}
			$entry = new self($stateName, [], $meta, null);
			$entry->rawStateProperties = $rawStateProperties;
			return self::$internedEntries[$key] = $entry;
		}

		$oldName = $oldBlockStateData->getName();
		$oldName = self::$uniqueStateNames[$oldName] ??= $oldName;
		$oldNameId = self::$stateNameIds[$oldName] ??= self::$nextStateNameId++;

		$oldRawStateProperties = self::encodeStateProperties($oldBlockStateData->getStates());
		$oldRawStateProperties = self::$uniqueRawStates[$oldRawStateProperties] ??= $oldRawStateProperties;
		$oldRawPropsId = self::$rawStateIds[$oldRawStateProperties] ??= self::$nextRawStateId++;

		$oldVersion = $oldBlockStateData->getVersion();
		$key = "$nameId:$rawPropsId:$meta:$oldNameId:$oldRawPropsId:$oldVersion";
		if(isset(self::$internedOldEntries[$key])){
			return self::$internedOldEntries[$key];
		}

		$entry = new self($stateName, [], $meta, null);
		$entry->rawStateProperties = $rawStateProperties;
		$entry->oldStateName = $oldName;
		$entry->oldRawStateProperties = $oldRawStateProperties;
		$entry->oldVersion = $oldVersion;
		return self::$internedOldEntries[$key] = $entry;
	}

	public function getStateName() : string{ return $this->stateName; }

	public function getRawStateProperties() : string{ return $this->rawStateProperties; }

	public function generateStateData() : BlockStateData{
		if($this->oldStateName !== null && $this->oldRawStateProperties !== null && $this->oldVersion !== null){
			return new BlockStateData(
				$this->oldStateName,
				self::decodeStateProperties($this->oldRawStateProperties),
				$this->oldVersion
			);
		}
		return $this->generateCurrentStateData();
	}

	public function generateCurrentStateData() : BlockStateData{
		return new BlockStateData(
			$this->stateName,
			self::decodeStateProperties($this->rawStateProperties),
			BlockStateData::CURRENT_VERSION
		);
	}

	public function getMeta() : int{ return $this->meta; }

	/**
	 * @return Tag[]
	 */
	public static function decodeStateProperties(string $rawProperties) : array{
		if($rawProperties === ""){
			return [];
		}
		return (self::$nbtSerializer ??= new LittleEndianNbtSerializer())->read($rawProperties)->mustGetCompoundTag()->getValue();
	}

	/**
	 * @param Tag[] $properties
	 * @phpstan-param array<string, Tag> $properties
	 */
	public static function encodeStateProperties(array $properties) : string{
		if(count($properties) === 0){
			return "";
		}
		//TODO: make a more efficient encoding - NBT will do for now, but it's not very compact
		ksort($properties, SORT_STRING);
		$tag = new CompoundTag();
		foreach(Utils::stringifyKeys($properties) as $k => $v){
			$tag->setTag($k, $v);
		}
		return (self::$nbtSerializer ??= new LittleEndianNbtSerializer())->write(new TreeRoot($tag));
	}
}
