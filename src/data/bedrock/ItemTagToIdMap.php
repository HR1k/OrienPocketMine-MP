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

namespace pocketmine\data\bedrock;

use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\Filesystem;
use pocketmine\utils\ProtocolSingletonTrait;
use pocketmine\utils\Utils;
use function array_keys;
use function count;
use function gettype;
use function is_array;
use function is_string;
use function json_decode;
use function str_replace;
use const JSON_THROW_ON_ERROR;

/**
 * Tracks Minecraft Bedrock item tags, and the item IDs which belong to them
 *
 * @internal
 */
final class ItemTagToIdMap{
	use ProtocolSingletonTrait;

	private const PATHS = [
		ProtocolInfo::CURRENT_PROTOCOL => "",
		ProtocolInfo::PROTOCOL_1_26_50 => "",
		ProtocolInfo::PROTOCOL_1_26_45 => "",
		ProtocolInfo::PROTOCOL_1_26_44 => "",
		ProtocolInfo::PROTOCOL_1_26_40 => "",
		ProtocolInfo::PROTOCOL_1_26_30 => "",
		ProtocolInfo::PROTOCOL_1_26_20 => "",
		ProtocolInfo::PROTOCOL_1_26_10 => "",
		ProtocolInfo::PROTOCOL_1_26_0 => "",
		ProtocolInfo::PROTOCOL_1_21_130 => "",
		ProtocolInfo::PROTOCOL_1_21_124 => "",
		ProtocolInfo::PROTOCOL_1_21_120 => "",
		ProtocolInfo::PROTOCOL_1_21_111 => "",
		ProtocolInfo::PROTOCOL_1_21_100 => "",
		ProtocolInfo::PROTOCOL_1_21_93 => "",
		ProtocolInfo::PROTOCOL_1_21_90 => "",
		ProtocolInfo::PROTOCOL_1_21_80 => "",
		ProtocolInfo::PROTOCOL_1_21_70 => "",
		ProtocolInfo::PROTOCOL_1_21_60 => "",
		ProtocolInfo::PROTOCOL_1_21_50 => "",
		ProtocolInfo::PROTOCOL_1_21_40 => "",
		ProtocolInfo::PROTOCOL_1_21_30 => "",
		ProtocolInfo::PROTOCOL_1_21_20 => "",
		ProtocolInfo::PROTOCOL_1_21_2 => "",
		ProtocolInfo::PROTOCOL_1_21_0 => "",
		ProtocolInfo::PROTOCOL_1_20_80 => "",
		ProtocolInfo::PROTOCOL_1_20_70 => "",
		ProtocolInfo::PROTOCOL_1_20_60 => "",
		ProtocolInfo::PROTOCOL_1_20_50 => "",
		ProtocolInfo::PROTOCOL_1_20_40 => "-1.20.0",
		ProtocolInfo::PROTOCOL_1_20_30 => "-1.20.0",
		ProtocolInfo::PROTOCOL_1_20_10 => "-1.20.0",
		ProtocolInfo::PROTOCOL_1_20_0 => "-1.20.0",
	];

	/**
	 * Cached pre-built tag => [id => true] lookup maps keyed by PATHS suffix so loading multiple protocols
	 * reads and decodes each distinct JSON file once while copy-on-write arrays keep instances independently mutable.
	 *
	 * @phpstan-var array<string, array<string, array<string, true>>>
	 */
	private static array $cachedTagMaps = [];

	private static function make(int $protocolId) : self{
		$pathSuffix = self::PATHS[$protocolId];
		if(!isset(self::$cachedTagMaps[$pathSuffix])){
			$map = json_decode(Filesystem::fileGetContents(str_replace(".json", $pathSuffix . ".json", BedrockDataFiles::ITEM_TAGS_JSON)), true, flags: JSON_THROW_ON_ERROR);
			if(!is_array($map)){
				throw new AssumptionFailedError("Invalid item tag map, expected array");
			}
			$tagToIdsMap = [];
			foreach(Utils::promoteKeys($map) as $tagName => $ids){
				if(!is_string($tagName)){
					throw new AssumptionFailedError("Invalid item tag name $tagName, expected string as key");
				}
				if(!is_array($ids)){
					throw new AssumptionFailedError("Invalid item tag $tagName, expected array of IDs as value");
				}
				foreach($ids as $id){
					if(!is_string($id)){
						throw new AssumptionFailedError("Invalid item tag $tagName, expected string as ID, got " . gettype($id));
					}
					$tagToIdsMap[$tagName][$id] = true;
				}
			}
			self::$cachedTagMaps[$pathSuffix] = $tagToIdsMap;
		}

		$instance = new self([]);
		$instance->tagToIdsMap = self::$cachedTagMaps[$pathSuffix];
		return $instance;
	}

	/**
	 * @var true[][]
	 * @phpstan-var array<string, array<string, true>>
	 */
	private array $tagToIdsMap = [];

	/**
	 * @param string[][] $tagToIds
	 * @phpstan-param array<string, list<string>> $tagToIds
	 */
	public function __construct(
		array $tagToIds
	){
		foreach(Utils::stringifyKeys($tagToIds) as $tag => $ids){
			foreach($ids as $id){
				$this->tagToIdsMap[$tag][$id] = true;
			}
		}
	}

	/**
	 * @return string[]
	 * @phpstan-return list<string>
	 */
	public function getIdsForTag(string $tag) : array{
		return array_keys($this->tagToIdsMap[$tag] ?? []);
	}

	public function hasTag(string $tag) : bool{
		return isset($this->tagToIdsMap[$tag]) && count($this->tagToIdsMap[$tag]) > 0;
	}

	public function tagContainsId(string $tag, string $id) : bool{
		return isset($this->tagToIdsMap[$tag][$id]);
	}

	public function addIdToTag(string $tag, string $id) : void{
		$this->tagToIdsMap[$tag][$id] = true;
	}

	/**
	 * $this - $other
	 *
	 * @return array<string, list<string>>
	 */
	public function diff(ItemTagToIdMap $other) : array{
		if($this === $other || $this->tagToIdsMap === $other->tagToIdsMap){
			return [];
		}
		$diff = [];
		foreach(Utils::stringifyKeys($this->tagToIdsMap) as $tag => $ids){
			foreach(Utils::stringifyKeys($ids) as $id => $_){
				if(!$other->tagContainsId($tag, $id)){
					$diff[$tag][] = $id;
				}
			}
		}
		return $diff;
	}
}
