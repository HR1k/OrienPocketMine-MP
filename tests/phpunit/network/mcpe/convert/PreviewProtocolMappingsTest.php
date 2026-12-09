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

use PHPUnit\Framework\TestCase;
use pocketmine\block\VanillaBlocks;
use pocketmine\crafting\ExactRecipeIngredient;
use pocketmine\data\bedrock\ItemTagDowngrader;
use pocketmine\data\bedrock\ItemTagToIdMap;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;
use pocketmine\world\sound\ThrowSound;

final class PreviewProtocolMappingsTest extends TestCase{

	public function testCurrentAndLegacyProtocolMappingsAreSeparate() : void{
		self::assertSame(2259, ProtocolInfo::CURRENT_PROTOCOL);
		self::assertContains(2225, ProtocolInfo::ACCEPTED_PROTOCOL);
		self::assertContains(2259, ProtocolInfo::ACCEPTED_PROTOCOL);
		self::assertSame(291, ItemTranslator::getItemSchemaId(2259));
		self::assertNotSame(
			ItemTypeDictionaryFromDataHelper::loadFromProtocolId(2225),
			ItemTypeDictionaryFromDataHelper::loadFromProtocolId(2259)
		);
		self::assertNotSame(
			BlockTranslator::loadFromProtocolId(2225),
			BlockTranslator::loadFromProtocolId(2259)
		);
		self::assertFalse(BlockTranslator::loadFromProtocolId(2225)->usesHashedNetworkIds());
		self::assertTrue(BlockTranslator::loadFromProtocolId(2259)->usesHashedNetworkIds());
	}

	public function testPreview2259ItemTagsAndRecipeDowngraderInitialize() : void{
		// Regression: a 2259 player previously crashed when the crafting cache constructed ItemTagDowngrader.
		$oldTags = ItemTagToIdMap::getInstance(ProtocolInfo::PROTOCOL_1_26_60);
		$previewTags = ItemTagToIdMap::getInstance(ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26);
		// The pinned 26.70 data changes existing tags; preserve the 26.60 membership.
		$tag = "minecraft:sulfur_cube_archetype_fast_sliding";
		self::assertSame(["minecraft:blue_ice", "minecraft:packed_ice", "minecraft:snow"], $oldTags->getIdsForTag($tag));
		self::assertSame([
			"minecraft:chiseled_packed_ice",
			"minecraft:packed_ice",
			"minecraft:packed_ice_bricks",
			"minecraft:snow",
			"minecraft:snow_bricks",
		], $previewTags->getIdsForTag($tag));
		self::assertSame([$tag => ["minecraft:blue_ice"]], $oldTags->diff($previewTags));
		self::assertSame([
			"minecraft:music_disc" => ["minecraft:music_disc_flurry"],
			"minecraft:sulfur_cube_archetype_cold" => ["minecraft:blue_ice"],
			$tag => ["minecraft:chiseled_packed_ice", "minecraft:packed_ice_bricks", "minecraft:snow_bricks"],
			"minecraft:sulfur_cube_archetype_slow_bouncy" => [
				"minecraft:calcite_pillar",
				"minecraft:chiseled_soulshale",
				"minecraft:polished_calcite",
				"minecraft:polished_calcite_bricks",
			],
		], $previewTags->diff($oldTags));

		$downgrader = ItemTagDowngrader::getInstance(ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26);
		self::assertSame(ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26, $downgrader->getProtocolId());
	}

	public function testThrowSoundUsesProjectileMappingOn2259() : void{
		foreach([
			EntityIds::EGG,
			EntityIds::ENDER_PEARL,
			EntityIds::EYE_OF_ENDER_SIGNAL,
			EntityIds::FISHING_HOOK,
			EntityIds::ICE_BOMB,
			EntityIds::LINGERING_POTION,
			EntityIds::SNOWBALL,
			EntityIds::SPLASH_POTION,
			EntityIds::WIND_CHARGE_PROJECTILE,
			EntityIds::XP_BOTTLE
		] as $entityType){
			$sound = new ThrowSound($entityType);
			foreach([ProtocolInfo::PROTOCOL_1_26_60 => EntityIds::PLAYER, ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26 => $entityType] as $protocolId => $expectedEntityType){
				$sound->setProtocolId($protocolId);
				$packet = $sound->encode(new Vector3(0, 64, 0))[0];
				self::assertInstanceOf(LevelSoundEventPacket::class, $packet);
				self::assertSame(LevelSoundEvent::THROW, $packet->sound);
				self::assertSame($expectedEntityType, $packet->entityType);
			}
		}
	}

	public function testGenericThrowSoundPreservesLegacyMappingAndAvoidsEnderEyeOn2259() : void{
		foreach([null, EntityIds::PLAYER, "orien:custom_projectile"] as $projectileType){
			$sound = new ThrowSound($projectileType);
			$packet = $sound->encode(new Vector3(0, 64, 0))[0];
			self::assertInstanceOf(LevelSoundEventPacket::class, $packet);
			self::assertSame(EntityIds::PLAYER, $packet->entityType);
			foreach([ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26 => EntityIds::SNOWBALL, ProtocolInfo::PROTOCOL_1_26_60 => EntityIds::PLAYER] as $protocolId => $expectedEntityType){
				$sound->setProtocolId($protocolId);
				$packet = $sound->encode(new Vector3(0, 64, 0))[0];
				self::assertInstanceOf(LevelSoundEventPacket::class, $packet);
				self::assertSame(LevelSoundEvent::THROW, $packet->sound);
				self::assertSame($expectedEntityType, $packet->entityType);
			}
		}
	}

	public function testExactRecipeIngredientsRoundTripWithProtocolSpecificBlockIds() : void{
		foreach([ProtocolInfo::PROTOCOL_1_26_60, ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26] as $protocolId){
			$converter = TypeConverter::getInstance($protocolId);
			foreach([VanillaBlocks::STONE()->asItem(), VanillaItems::STICK()] as $item){
				$encoded = $converter->coreRecipeIngredientToNet(new ExactRecipeIngredient($item));
				$decoded = $converter->netRecipeIngredientToCore($encoded);
				self::assertInstanceOf(ExactRecipeIngredient::class, $decoded);
				self::assertTrue($decoded->accepts($item), "Recipe ingredient mismatch for protocol $protocolId");
			}
		}
	}
}
