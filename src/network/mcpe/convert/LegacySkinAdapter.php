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

use pocketmine\entity\InvalidSkinException;
use pocketmine\entity\Skin;
use pocketmine\network\mcpe\protocol\types\skin\SkinData;
use pocketmine\network\mcpe\protocol\types\skin\SkinImage;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function random_bytes;
use function str_repeat;
use const JSON_THROW_ON_ERROR;

class LegacySkinAdapter implements SkinAdapter{
	private const DEFAULT_GEOMETRY_NAME = "geometry.humanoid.custom";
	private const DEFAULT_RESOURCE_PATCH = '{"geometry":{"default":"geometry.humanoid.custom"}}';

	private static ?SkinImage $emptyCapeImage = null;

	/**
	 * @phpstan-var \WeakMap<Skin, SkinData>|null
	 */
	private ?\WeakMap $skinDataCache = null;

	public function toSkinData(Skin $skin) : SkinData{
		$cache = $this->skinDataCache ??= new \WeakMap();
		if(isset($cache[$skin])){
			return $cache[$skin];
		}

		$capeData = $skin->getCapeData();
		$capeImage = $capeData === "" ? (self::$emptyCapeImage ??= new SkinImage(0, 0, "")) : new SkinImage(32, 64, $capeData);
		$geometryName = $skin->getGeometryName();
		if($geometryName === "" || $geometryName === self::DEFAULT_GEOMETRY_NAME){
			$resourcePatch = self::DEFAULT_RESOURCE_PATCH;
		}else{
			$resourcePatch = json_encode(["geometry" => ["default" => $geometryName]], JSON_THROW_ON_ERROR);
		}
		$geometryData = $skin->getGeometryData();
		if($geometryData === ""){
			//the client drops the connection if it receives an empty geometry string
			$geometryData = SkinData::GEOMETRY_DATA_NONE;
		}
		return $cache[$skin] = new SkinData(
			$skin->getSkinId(),
			"", //TODO: playfab ID (only sent as part of the skin to protocols <= 1.26.50)
			$resourcePatch,
			SkinImage::fromLegacy($skin->getSkinData()),
			[],
			$capeImage,
			$geometryData
		);
	}

	public function fromSkinData(SkinData $data) : Skin{
		if($data->isPersona()){
			return new Skin("Standard_Custom", str_repeat(random_bytes(3) . "\xff", 4096));
		}

		$capeData = $data->isPersonaCapeOnClassic() ? "" : $data->getCapeImage()->getData();

		$resourcePatch = json_decode($data->getResourcePatch(), true);
		if(is_array($resourcePatch) && isset($resourcePatch["geometry"]["default"]) && is_string($resourcePatch["geometry"]["default"])){
			$geometryName = $resourcePatch["geometry"]["default"];
		}else{
			throw new InvalidSkinException("Missing geometry name field");
		}

		return new Skin($data->getSkinId(), $data->getSkinImage()->getData(), $capeData, $geometryName, $data->getGeometryDataJson());
	}
}
