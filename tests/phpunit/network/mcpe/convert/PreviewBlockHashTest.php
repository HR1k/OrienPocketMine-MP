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
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\block\VanillaBlocks;
use pocketmine\crafting\ExactRecipeIngredient;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\LevelEvent;
use pocketmine\network\mcpe\protocol\types\recipe\StringIdMetaItemDescriptor;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use pocketmine\world\particle\BlockPunchParticle;

final class PreviewBlockHashTest extends TestCase{

	public function testBlockPunchParticlesKeepFaceAndBlockIdForEachProtocol() : void{
		$preview = BlockTranslator::loadFromProtocolId(ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26);
		$legacy = BlockTranslator::loadFromProtocolId(ProtocolInfo::PROTOCOL_1_26_60);
		$pos = new Vector3(1, 2, 3);
		$faceEvents = [
			Facing::DOWN => LevelEvent::PARTICLE_PUNCH_BLOCK_DOWN,
			Facing::UP => LevelEvent::PARTICLE_PUNCH_BLOCK_UP,
			Facing::NORTH => LevelEvent::PARTICLE_PUNCH_BLOCK_NORTH,
			Facing::SOUTH => LevelEvent::PARTICLE_PUNCH_BLOCK_SOUTH,
			Facing::WEST => LevelEvent::PARTICLE_PUNCH_BLOCK_WEST,
			Facing::EAST => LevelEvent::PARTICLE_PUNCH_BLOCK_EAST,
		];

		foreach([VanillaBlocks::OBSIDIAN(), VanillaBlocks::BEDROCK()] as $block){
			foreach($faceEvents as $face => $eventId){
				$particle = new BlockPunchParticle($block, $face);
				$particle->setBlockTranslator($preview);
				$packets = $particle->encode($pos);
				self::assertCount(1, $packets);
				$packet = $packets[0];
				self::assertInstanceOf(LevelEventPacket::class, $packet);
				self::assertSame($eventId, $packet->eventId);
				self::assertSame($preview->internalIdToNetworkId($block->getStateId()), $packet->eventData);
				self::assertSame($pos, $packet->position);

				// World::addParticle reuses the particle for viewers of different protocols.
				$particle->setBlockTranslator($legacy);
				$packets = $particle->encode($pos);
				self::assertCount(1, $packets);
				$packet = $packets[0];
				self::assertInstanceOf(LevelEventPacket::class, $packet);
				self::assertSame(LevelEvent::PARTICLE_PUNCH_BLOCK, $packet->eventId);
				self::assertSame($legacy->internalIdToNetworkId($block->getStateId()) | ($face << 24), $packet->eventData);
				self::assertSame($pos, $packet->position);
			}
		}
	}

	public function testKnownStoneHash() : void{
		self::assertSame(-2144268767, BlockStateHash::hash(BlockStateData::current("minecraft:stone", [])));
	}

	public function testUnknownBlockUsesReservedHash() : void{
		self::assertSame(-2, BlockStateHash::hash(BlockStateData::current("minecraft:unknown", [])));
	}

	public function testPreviewTranslatorUsesHashesButLegacyUsesPaletteIndices() : void{
		$legacy = BlockTranslator::loadFromProtocolId(ProtocolInfo::PROTOCOL_1_26_60);
		$preview = BlockTranslator::loadFromProtocolId(ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26);

		self::assertFalse($legacy->usesHashedNetworkIds());
		self::assertTrue($preview->usesHashedNetworkIds());
		self::assertNotSame($legacy, $preview);

		$stone = BlockStateData::current("minecraft:stone", []);
		$paletteId = $legacy->getBlockStateDictionary()->lookupStateIdFromData($stone);
		self::assertNotNull($paletteId);
		self::assertSame($paletteId, $legacy->stateDataToNetworkId($stone));
		self::assertSame(-2144268767, $preview->stateDataToNetworkId($stone));
		self::assertSame("minecraft:stone", $preview->networkIdToCurrentStateData(-2144268767)?->getName());
	}

	public function testPreviewHashesRoundTripForPaletteEntries() : void{
		$preview = BlockTranslator::loadFromProtocolId(ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26);
		$states = $preview->getBlockStateDictionary()->getStates();
		self::assertNotSame([], $states);
		foreach($states as $index => $entry){
			if($index > 128){
				break;
			}
			$state = $entry->generateStateData();
			$hash = $preview->stateDataToNetworkId($state);
			self::assertNotNull($hash);
			self::assertTrue($state->equals($preview->networkIdToCurrentStateData($hash) ?? throw new \RuntimeException("Block lookup failed")));
		}
	}

	public function testPreviewRecipesResolveHashedBlockIdsBackToPaletteMeta() : void{
		$ingredient = new ExactRecipeIngredient(VanillaBlocks::STONE()->asItem());
		$legacy = TypeConverter::getInstance(ProtocolInfo::PROTOCOL_1_26_60)->coreRecipeIngredientToNet($ingredient)->getDescriptor();
		$preview = TypeConverter::getInstance(ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26)->coreRecipeIngredientToNet($ingredient)->getDescriptor();

		self::assertInstanceOf(StringIdMetaItemDescriptor::class, $legacy);
		self::assertInstanceOf(StringIdMetaItemDescriptor::class, $preview);
		self::assertSame($legacy->getId(), $preview->getId());
		self::assertSame($legacy->getMeta(), $preview->getMeta());
	}

	public function testAllRegisteredBlockStatesMapTo2259WithoutFallback() : void{
		$preview = BlockTranslator::loadFromProtocolId(ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26);
		$dictionary = $preview->getBlockStateDictionary();
		$serializer = GlobalBlockStateHandlers::getSerializer();
		$states = RuntimeBlockStateRegistry::getInstance()->getAllKnownStates();
		self::assertNotSame([], $states);
		$failures = [];
		foreach($states as $block){
			$stateId = $block->getStateId();
			$state = $serializer->serialize($stateId);
			$paletteId = $dictionary->lookupStateIdFromData($state);
			if($paletteId === null){
				$failures[$state->getName()] ??= "Missing 2259 palette state: " . $state->toVanillaNbt();
				continue;
			}

			$paletteState = $dictionary->generateDataFromStateId($paletteId) ?? throw new \RuntimeException("Invalid palette ID $paletteId");
			$currentState = $dictionary->generateCurrentDataFromStateId($paletteId) ?? throw new \RuntimeException("Invalid palette ID $paletteId");
			$networkId = $preview->internalIdToNetworkId($stateId);
			$decoded = $preview->networkIdToCurrentStateData($networkId);
			if($networkId !== BlockStateHash::hash($paletteState) || $decoded === null || !$currentState->equals($decoded)){
				$failures[$state->getName()] ??= "2259 hash round-trip mismatch: " . $state->toVanillaNbt();
			}
		}

		// Report at least one failing state per affected block, rather than silently accepting INFO_UPDATE.
		self::assertSame([], $failures);
	}

	public function test2259RepeatersUseUnlockedNetworkStateWithoutChangingCoreState() : void{
		$legacy = BlockTranslator::loadFromProtocolId(ProtocolInfo::PROTOCOL_1_26_60);
		$preview = BlockTranslator::loadFromProtocolId(ProtocolInfo::PROTOCOL_1_26_70_PREVIEW_26);
		$serializer = GlobalBlockStateHandlers::getSerializer();
		$deserializer = GlobalBlockStateHandlers::getDeserializer();
		foreach(VanillaBlocks::REDSTONE_REPEATER()->generateStatePermutations() as $block){
			$stateId = $block->getStateId();
			$state = $serializer->serialize($stateId);
			self::assertNull($state->getState("locked"));
			self::assertTrue($state->equals($legacy->internalIdToNetworkStateData($stateId)));

			$networkState = $preview->internalIdToNetworkStateData($stateId);
			$locked = $networkState->getState("locked");
			self::assertInstanceOf(ByteTag::class, $locked);
			self::assertSame(0, $locked->getValue());
			self::assertSame($state->getName(), $networkState->getName());
			$networkId = $preview->internalIdToNetworkId($stateId);
			self::assertSame(BlockStateHash::hash($networkState), $networkId);
			$decoded = $preview->networkIdToCurrentStateData($networkId);
			self::assertNotNull($decoded);
			self::assertTrue($state->equals($decoded));
			self::assertSame($stateId, $deserializer->deserialize($decoded));
		}
	}
}
