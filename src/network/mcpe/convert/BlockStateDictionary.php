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
use pocketmine\data\bedrock\block\BlockTypeNames;
use pocketmine\nbt\NbtDataException;
use pocketmine\nbt\tag\Tag;
use pocketmine\nbt\TreeRoot;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\utils\Utils;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use function array_diff_key;
use function array_fill;
use function array_filter;
use function array_key_first;
use function array_map;
use function array_merge;
use function count;
use function get_debug_type;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function pack;
use function strlen;
use function unpack;
use const JSON_THROW_ON_ERROR;

/**
 * Handles translation of network block runtime IDs into blockstate data, and vice versa
 */
final class BlockStateDictionary{
	private const MISSING_STATE_ID = 0xffffffff;

	/**
	 * Shared across all protocol dictionaries: stateName => [rawStateProperties => canonicalId]
	 * @phpstan-var array<string, array<string, int>>
	 */
	private static array $canonicalStateLookup = [];
	private static int $nextCanonicalId = 0;

	/**
	 * @var string[]|null
	 * @phpstan-var array<string, string>|null
	 */
	private static ?array $uniqueNames = null;

	/**
	 * Fast path for blocks with a single state in this dictionary.
	 * @phpstan-var array<string, int>
	 */
	private array $statelessStateIdLookup = [];

	/**
	 * Set of stateful block names present in this dictionary.
	 * @phpstan-var array<string, true>
	 */
	private array $statefulBlockNames = [];

	/**
	 * Aliases for legacy skull blocks missing from older palettes.
	 * @phpstan-var array<string, string>
	 */
	private array $nameAliases = [];

	/**
	 * Packed uint32 LE array indexed by canonicalId => networkRuntimeId (0xffffffff = absent).
	 */
	private string $canonicalIdTable = "";
	private int $canonicalIdTableLen = 0;

	/**
	 * @phpstan-var \WeakMap<BlockStateData, int|false>
	 */
	private \WeakMap $stateDataLookupCache;

	/**
	 * @var int[][]|null
	 * @phpstan-var array<string, array<int, int>|int>|null
	 */
	private ?array $idMetaToStateIdLookupCache = null;

	/**
	 * @param BlockStateDictionaryEntry[] $states
	 * @param Tag[][]                     $addedPropertyDefaults properties the upgrader added to all states of a block
	 *
	 * @phpstan-param list<BlockStateDictionaryEntry> $states
	 * @phpstan-param array<string, array<string, Tag>> $addedPropertyDefaults
	 */
	public function __construct(
		private array $states,
		private array $addedPropertyDefaults = []
	){
		$this->stateDataLookupCache = new \WeakMap();

		$table = [];
		foreach($this->states as $stateId => $stateNbt){
			$table[$stateNbt->getStateName()][$stateNbt->getRawStateProperties()] = $stateId;
		}

		/** @phpstan-var array<int, int> $canonicalToRuntime */
		$canonicalToRuntime = [];
		$maxCanonicalId = -1;

		//setup fast path for stateless blocks and compact canonical index for stateful blocks
		foreach(Utils::stringifyKeys($table) as $name => $stateIds){
			if(count($stateIds) === 1){
				$this->statelessStateIdLookup[$name] = $stateIds[array_key_first($stateIds)];
			}else{
				$this->statefulBlockNames[$name] = true;
				foreach(Utils::stringifyKeys($stateIds) as $rawProps => $stateId){
					$canonicalId = self::$canonicalStateLookup[$name][$rawProps] ??= self::$nextCanonicalId++;
					$canonicalToRuntime[$canonicalId] = $stateId;
					if($canonicalId > $maxCanonicalId){
						$maxCanonicalId = $canonicalId;
					}
				}
			}
		}

		if($maxCanonicalId >= 0){
			$packed = array_fill(0, $maxCanonicalId + 1, self::MISSING_STATE_ID);
			foreach($canonicalToRuntime as $canonicalId => $runtimeId){
				$packed[$canonicalId] = $runtimeId;
			}
			$this->canonicalIdTable = pack("V*", ...$packed);
			$this->canonicalIdTableLen = strlen($this->canonicalIdTable);
		}

		if(isset($this->statelessStateIdLookup[BlockTypeNames::SKELETON_SKULL]) || isset($this->statefulBlockNames[BlockTypeNames::SKELETON_SKULL])){
			foreach([
				BlockTypeNames::WITHER_SKELETON_SKULL,
				BlockTypeNames::ZOMBIE_HEAD,
				BlockTypeNames::PLAYER_HEAD,
				BlockTypeNames::CREEPER_HEAD,
				BlockTypeNames::DRAGON_HEAD,
				BlockTypeNames::PIGLIN_HEAD
			] as $skull){
				if(!isset($this->statelessStateIdLookup[$skull]) && !isset($this->statefulBlockNames[$skull])){
					$this->nameAliases[$skull] = BlockTypeNames::SKELETON_SKULL;
				}
			}
		}
	}

	/**
	 * @return int[][]
	 * @phpstan-return array<string, array<int, int>|int>
	 */
	private function getIdMetaToStateIdLookup() : array{
		if($this->idMetaToStateIdLookupCache === null){
			$table = [];
			//TODO: if we ever allow mutating the dictionary, this would need to be rebuilt on modification

			foreach($this->states as $i => $state){
				$table[$state->getStateName()][$state->getMeta()] = $i;
			}

			$this->idMetaToStateIdLookupCache = [];
			foreach(Utils::stringifyKeys($table) as $name => $metaToStateId){
				//if only one meta value exists
				if(count($metaToStateId) === 1){
					$this->idMetaToStateIdLookupCache[$name] = $metaToStateId[array_key_first($metaToStateId)];
				}else{
					$this->idMetaToStateIdLookupCache[$name] = $metaToStateId;
				}
			}
		}

		return $this->idMetaToStateIdLookupCache;
	}

	public function generateDataFromStateId(int $networkRuntimeId) : ?BlockStateData{
		return ($this->states[$networkRuntimeId] ?? null)?->generateStateData();
	}

	public function generateCurrentDataFromStateId(int $networkRuntimeId) : ?BlockStateData{
		return ($this->states[$networkRuntimeId] ?? null)?->generateCurrentStateData();
	}

	private function lookupCanonicalStateId(int $canonicalId) : ?int{
		$offset = $canonicalId * 4;
		if($offset >= $this->canonicalIdTableLen){
			return null;
		}
		/** @var array{1: int}|false $unpacked */
		$unpacked = unpack("V", $this->canonicalIdTable, $offset);
		if($unpacked === false || $unpacked[1] === self::MISSING_STATE_ID){
			return null;
		}
		return $unpacked[1];
	}

	/**
	 * Searches for the appropriate state ID which matches the given blockstate NBT.
	 * Returns null if there were no matches.
	 */
	public function lookupStateIdFromData(BlockStateData $data) : ?int{
		if(isset($this->stateDataLookupCache[$data])){
			$cached = $this->stateDataLookupCache[$data];
			return $cached === false ? null : $cached;
		}

		$rawName = $data->getName();
		$name = $this->nameAliases[$rawName] ?? $rawName;

		if(isset($this->statelessStateIdLookup[$name])){
			$result = $this->statelessStateIdLookup[$name];
			$this->stateDataLookupCache[$data] = $result;
			return $result;
		}

		$result = null;
		if(isset($this->statefulBlockNames[$name])){
			$canonicalMap = self::$canonicalStateLookup[$name] ?? null;
			if($canonicalMap !== null){
				$canonicalId = $canonicalMap[BlockStateDictionaryEntry::encodeStateProperties($data->getStates())] ?? null;
				if($canonicalId !== null){
					$result = $this->lookupCanonicalStateId($canonicalId);
				}
				if($result === null && isset($this->addedPropertyDefaults[$rawName])){
					//this palette predates some properties of the block (e.g. stair corners), so look for the state with their defaults
					$canonicalId = $canonicalMap[BlockStateDictionaryEntry::encodeStateProperties(array_merge($data->getStates(), $this->addedPropertyDefaults[$rawName]))] ?? null;
					if($canonicalId !== null){
						$result = $this->lookupCanonicalStateId($canonicalId);
					}
				}
			}
		}

		$this->stateDataLookupCache[$data] = $result ?? false;
		return $result;
	}

	/**
	 * Returns the blockstate meta value associated with the given blockstate runtime ID.
	 * This is used for serializing crafting recipe inputs.
	 */
	public function getMetaFromStateId(int $networkRuntimeId) : ?int{
		return ($this->states[$networkRuntimeId] ?? null)?->getMeta();
	}

	/**
	 * Returns the blockstate data associated with the given block ID and meta value.
	 * This is used for deserializing crafting recipe inputs.
	 */
	public function lookupStateIdFromIdMeta(string $id, int $meta) : ?int{
		$metas = $this->getIdMetaToStateIdLookup()[$id] ?? null;
		return match(true){
			$metas === null => null,
			is_int($metas) => $metas,
			is_array($metas) => $metas[$meta] ?? null
		};
	}

	/**
	 * Returns an array mapping runtime ID => blockstate data.
	 * @return BlockStateDictionaryEntry[]
	 * @phpstan-return array<int, BlockStateDictionaryEntry>
	 */
	public function getStates() : array{ return $this->states; }

	/**
	 * @return BlockStateData[]
	 * @phpstan-return list<BlockStateData>
	 *
	 * @throws NbtDataException
	 */
	public static function loadPaletteFromString(string $blockPaletteContents) : array{
		return array_map(
			fn(TreeRoot $root) => BlockStateData::fromNbt($root->mustGetCompoundTag()),
			(new NetworkNbtSerializer())->readMultiple($blockPaletteContents)
		);
	}

	public static function loadFromString(string $blockPaletteContents, string $metaMapContents) : self{
		$upgrader = GlobalBlockStateHandlers::getUpgrader()->getBlockStateUpgrader();
		$metaMap = json_decode($metaMapContents, flags: JSON_THROW_ON_ERROR);
		if(!is_array($metaMap)){
			throw new \InvalidArgumentException("Invalid metaMap, expected array for root type, got " . get_debug_type($metaMap));
		}

		$entries = [];
		$addedPropertyDefaults = [];

		if(self::$uniqueNames === null){
			self::$uniqueNames = [];
			//this hack allows the internal cache index to use interned strings which are already available in the
			//core code anyway, saving around 40 KB of memory
			foreach((new \ReflectionClass(BlockTypeNames::class))->getConstants() as $value){
				if(is_string($value)){
					self::$uniqueNames[$value] = $value;
				}
			}
		}

		foreach(self::loadPaletteFromString($blockPaletteContents) as $i => $state){
			$meta = $metaMap[$i] ?? null;
			if($meta === null){
				throw new \InvalidArgumentException("Missing associated meta value for state $i (" . $state->toNbt() . ")");
			}
			if(!is_int($meta)){
				throw new \InvalidArgumentException("Invalid metaMap offset $i, expected int, got " . get_debug_type($meta));
			}
			$newState = $upgrader->upgrade($state);
			$uniqueName = self::$uniqueNames[$newState->getName()] ??= $newState->getName();
			$changed = $newState !== $state && !$newState->equals($state);
			$entries[$i] = BlockStateDictionaryEntry::intern($uniqueName, $newState->getStates(), $meta, $changed ? $state : null);

			//properties added by the upgrader with the same value in every state of the block are defaults
			$added = $changed ? array_diff_key($newState->getStates(), $state->getStates()) : [];
			if(!isset($addedPropertyDefaults[$uniqueName])){
				$addedPropertyDefaults[$uniqueName] = $added;
				continue;
			}
			foreach(Utils::stringifyKeys($addedPropertyDefaults[$uniqueName]) as $propertyName => $default){
				if(!isset($added[$propertyName]) || !$added[$propertyName]->equals($default)){
					unset($addedPropertyDefaults[$uniqueName][$propertyName]);
				}
			}
		}

		return new self($entries, array_filter($addedPropertyDefaults, fn(array $properties) => count($properties) !== 0));
	}
}
