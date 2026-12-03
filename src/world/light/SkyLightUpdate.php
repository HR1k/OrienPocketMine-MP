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

namespace pocketmine\world\light;

use pocketmine\world\format\Chunk;
use pocketmine\world\format\LightArray;
use pocketmine\world\format\PalettedBlockArray;
use pocketmine\world\format\SubChunk;
use pocketmine\world\utils\SubChunkExplorer;
use pocketmine\world\utils\SubChunkExplorerStatus;
use pocketmine\world\World;
use function array_fill;
use function assert;
use function count;
use function max;
use function min;

class SkyLightUpdate extends LightUpdate{
	/**
	 * @param int[]  $lightFilters
	 * @param true[] $directSkyLightBlockers
	 * @phpstan-param array<int, int>  $lightFilters
	 * @phpstan-param array<int, true> $directSkyLightBlockers
	 */
	public function __construct(
		SubChunkExplorer $subChunkExplorer,
		array $lightFilters,
		private array $directSkyLightBlockers
	){
		parent::__construct($subChunkExplorer, $lightFilters);
	}

	protected function getCurrentLightArray() : LightArray{
		return $this->subChunkExplorer->currentSubChunk->getBlockSkyLightArray();
	}

	protected function getEffectiveLight(int $x, int $y, int $z) : int{
		if($y >= World::Y_MAX){
			$this->subChunkExplorer->invalidate();
			return 15;
		}
		return parent::getEffectiveLight($x, $y, $z);
	}

	public function recalculateNode(int $x, int $y, int $z) : void{
		if($this->subChunkExplorer->moveTo($x, $y, $z) === SubChunkExplorerStatus::INVALID){
			return;
		}
		$chunk = $this->subChunkExplorer->currentChunk;

		$oldHeightMap = $chunk->getHeightMap($x & Chunk::COORD_MASK, $z & Chunk::COORD_MASK);
		$source = $this->subChunkExplorer->currentSubChunk->getBlockStateId($x & SubChunk::COORD_MASK, $y & SubChunk::COORD_MASK, $z & SubChunk::COORD_MASK);

		$yPlusOne = $y + 1;

		if($yPlusOne === $oldHeightMap){ //Block changed directly beneath the heightmap. Check if a block was removed or changed to a different light-filter.
			$newHeightMap = self::recalculateHeightMapColumn($chunk, $x & Chunk::COORD_MASK, $z & Chunk::COORD_MASK, $this->directSkyLightBlockers);
			$chunk->setHeightMap($x & Chunk::COORD_MASK, $z & Chunk::COORD_MASK, $newHeightMap);
		}elseif($yPlusOne > $oldHeightMap){ //Block changed above the heightmap.
			if(isset($this->directSkyLightBlockers[$source])){
				$chunk->setHeightMap($x & Chunk::COORD_MASK, $z & Chunk::COORD_MASK, $yPlusOne);
				$newHeightMap = $yPlusOne;
			}else{ //Block changed which has no effect on direct sky light, for example placing or removing glass.
				return;
			}
		}else{ //Block changed below heightmap
			$newHeightMap = $oldHeightMap;
		}

		if($newHeightMap >= $oldHeightMap){
			for($i = $y - 1; $i >= $oldHeightMap; --$i){
				$this->setAndUpdateLight($x, $i, $z, 0); //Remove all light beneath, adjacent recalculation will handle the rest.
			}

			//recalculate light for the placed block from its surroundings - this avoids having to check effective light during propagation
			$this->setAndUpdateLight($x, $y, $z, max(0, $this->getHighestAdjacentLight($x, $y, $z) - ($this->lightFilters[$source] ?? self::BASE_LIGHT_FILTER)));
		}else{ //Heightmap decrease, block changed or removed, add sky light
			for($i = $y; $i >= $newHeightMap; --$i){
				$this->setAndUpdateLight($x, $i, $z, 15);
			}
		}
	}

	public function recalculateChunk(int $chunkX, int $chunkZ) : int{
		if($this->subChunkExplorer->moveToChunk($chunkX, 0, $chunkZ) === SubChunkExplorerStatus::INVALID){
			throw new \InvalidArgumentException("Chunk $chunkX $chunkZ does not exist");
		}
		$chunk = $this->subChunkExplorer->currentChunk;
		assert($chunk !== null);

		[$heightMapValues, $highestHeightMap] = self::recalculateHeightMap($chunk, $this->directSkyLightBlockers);
		$chunk->setHeightMapArray($heightMapValues);

		//setAndUpdateLight() won't bother propagating from nodes that are already what we want to change them to, so we
		//have to avoid filling full light for any subchunk that contains a heightmap Y coordinate
		$highestHeightMapPlusOne = $highestHeightMap + 1;
		$lowestClearSubChunk = ($highestHeightMapPlusOne >> SubChunk::COORD_BIT_SIZE) + (($highestHeightMapPlusOne & SubChunk::COORD_MASK) !== 0 ? 1 : 0);
		/** @var array<int, LightArray> $skyLightArrays */
		$skyLightArrays = [];
		for($y = Chunk::MIN_SUBCHUNK_INDEX; $y < $lowestClearSubChunk && $y <= Chunk::MAX_SUBCHUNK_INDEX; $y++){
			$skyLightArray = LightArray::fill(0);
			$chunk->getSubChunk($y)->setBlockSkyLightArray($skyLightArray);
			$skyLightArrays[$y] = $skyLightArray;
		}
		for($y = $lowestClearSubChunk; $y <= Chunk::MAX_SUBCHUNK_INDEX; $y++){
			$chunk->getSubChunk($y)->setBlockSkyLightArray(LightArray::fill(15));
		}

		$lightSources = 0;

		$baseX = $chunkX << Chunk::COORD_BIT_SIZE;
		$baseZ = $chunkZ << Chunk::COORD_BIT_SIZE;
		$maxFillY = min($lowestClearSubChunk * SubChunk::EDGE_LENGTH, World::Y_MAX);
		$topSubChunk = null;
		for($x = 0; $x < Chunk::EDGE_LENGTH; ++$x){
			$worldX = $x + $baseX;
			for($z = 0; $z < Chunk::EDGE_LENGTH; ++$z){
				$idx = ($z << SubChunk::COORD_BIT_SIZE) | $x;
				$currentHeight = $heightMapValues[$idx];
				$worldZ = $z + $baseZ;

				if($currentHeight === World::Y_MAX){
					//this column has a light-filtering block in the top cell - make sure it's lit from above the world
					//light from above the world bounds will not be checked during propagation
					$y = $currentHeight - 1;
					$topSubChunk ??= $chunk->getSubChunk(Chunk::MAX_SUBCHUNK_INDEX);
					$block = $topSubChunk->getBlockStateId($x, $y & SubChunk::COORD_MASK, $z);
					$this->setAndUpdateLight($worldX, $y, $worldZ, max(0, 15 - ($this->lightFilters[$block] ?? self::BASE_LIGHT_FILTER)));
				}else{
					$maxAdjacentHeight = World::Y_MIN;
					if($x !== 0){
						$maxAdjacentHeight = max($maxAdjacentHeight, $heightMapValues[$idx - 1]);
					}
					if($x !== 15){
						$maxAdjacentHeight = max($maxAdjacentHeight, $heightMapValues[$idx + 1]);
					}
					if($z !== 0){
						$maxAdjacentHeight = max($maxAdjacentHeight, $heightMapValues[$idx - Chunk::EDGE_LENGTH]);
					}
					if($z !== 15){
						$maxAdjacentHeight = max($maxAdjacentHeight, $heightMapValues[$idx + Chunk::EDGE_LENGTH]);
					}

					/*
					 * We skip the top two blocks between current height and max adjacent (if there's a difference) because:
					 * - the block next to the highest adjacent will do nothing during propagation (it's surrounded by 15s)
					 * - the block below that block will do the same as the node in the highest adjacent
					 * NOTE: If block opacity becomes direction-aware in the future, the second point will become invalid.
					 */
					$nodeColumnEnd = max($currentHeight, $maxAdjacentHeight - 2);
					for($y = $currentHeight; $y <= $nodeColumnEnd; $y++){
						$this->setAndUpdateLight($worldX, $y, $worldZ, 15);
						$lightSources++;
					}
					$fillY = $nodeColumnEnd + 1;
					if($fillY < $maxFillY){
						$subY = $fillY >> SubChunk::COORD_BIT_SIZE;
						$skyLightArray = $skyLightArrays[$subY];
						for($y = $fillY; $y < $maxFillY; ++$y){
							$newSubY = $y >> SubChunk::COORD_BIT_SIZE;
							if($newSubY !== $subY){
								$subY = $newSubY;
								$skyLightArray = $skyLightArrays[$subY];
							}
							$skyLightArray->set($x, $y & SubChunk::COORD_MASK, $z, 15);
						}
					}
				}
			}
		}

		return $lightSources;
	}

	/**
	 * Recalculates the heightmap for the whole chunk.
	 *
	 * @param true[] $directSkyLightBlockers
	 * @phpstan-param array<int, true> $directSkyLightBlockers
	 * @phpstan-return array{non-empty-list<int>, int}
	 */
	private static function recalculateHeightMap(Chunk $chunk, array $directSkyLightBlockers) : array{
		$maxSubChunkY = Chunk::MAX_SUBCHUNK_INDEX;
		for(; $maxSubChunkY >= Chunk::MIN_SUBCHUNK_INDEX; $maxSubChunkY--){
			if(!$chunk->getSubChunk($maxSubChunkY)->isEmptyFast()){
				break;
			}
		}
		if($maxSubChunkY < Chunk::MIN_SUBCHUNK_INDEX){ //whole chunk is definitely empty
			return [array_fill(0, 256, World::Y_MIN), World::Y_MIN];
		}

		/** @var array<int, PalettedBlockArray|true> $subChunkScanMap */
		$subChunkScanMap = [];
		$anyEmptyBlocksLight = false;
		for($subChunkY = $maxSubChunkY; $subChunkY >= Chunk::MIN_SUBCHUNK_INDEX; --$subChunkY){
			$subChunk = $chunk->getSubChunk($subChunkY);
			if(isset($directSkyLightBlockers[$subChunk->getEmptyBlockId()])){
				$anyEmptyBlocksLight = true;
				break;
			}
			$layers = $subChunk->getBlockLayers();
			if(count($layers) === 0){
				continue;
			}
			$layer = $layers[0];
			$hasBlocker = false;
			$allBlockers = true;
			foreach($layer->getPalette() as $state){
				if(isset($directSkyLightBlockers[$state])){
					$hasBlocker = true;
				}else{
					$allBlockers = false;
				}
				if($hasBlocker && !$allBlockers){
					break;
				}
			}
			if($hasBlocker){
				if($allBlockers){
					$subChunkScanMap[$subChunkY] = true;
					break;
				}
				$subChunkScanMap[$subChunkY] = $layer;
			}
		}

		$highestHeightMap = World::Y_MIN;
		if($anyEmptyBlocksLight){
			$values = [];
			for($z = 0; $z < Chunk::EDGE_LENGTH; ++$z){
				for($x = 0; $x < Chunk::EDGE_LENGTH; ++$x){
					$y = null;
					for($subChunkY = $maxSubChunkY; $subChunkY >= Chunk::MIN_SUBCHUNK_INDEX; $subChunkY--){
						$subHighestBlockY = $chunk->getSubChunk($subChunkY)->getHighestBlockAt($x, $z);
						if($subHighestBlockY !== null){
							$y = ($subChunkY * SubChunk::EDGE_LENGTH) + $subHighestBlockY;
							break;
						}
					}

					$height = World::Y_MIN;
					if($y !== null){
						for(; $y >= World::Y_MIN; --$y){
							if(isset($directSkyLightBlockers[$chunk->getBlockStateId($x, $y, $z)])){
								$height = $y + 1;
								break;
							}
						}
					}
					$values[] = $height;
					if($height > $highestHeightMap){
						$highestHeightMap = $height;
					}
				}
			}
			assert(count($values) > 0);
			return [$values, $highestHeightMap];
		}

		if(count($subChunkScanMap) === 0){
			return [array_fill(0, 256, World::Y_MIN), World::Y_MIN];
		}

		$values = [];
		for($z = 0; $z < Chunk::EDGE_LENGTH; ++$z){
			for($x = 0; $x < Chunk::EDGE_LENGTH; ++$x){
				$height = World::Y_MIN;
				foreach($subChunkScanMap as $subChunkY => $layer){
					if($layer === true){
						$height = ($subChunkY << SubChunk::COORD_BIT_SIZE) + SubChunk::EDGE_LENGTH;
						break;
					}
					for($ly = SubChunk::EDGE_LENGTH - 1; $ly >= 0; --$ly){
						if(isset($directSkyLightBlockers[$layer->get($x, $ly, $z)])){
							$height = ($subChunkY << SubChunk::COORD_BIT_SIZE) + $ly + 1;
							break 2;
						}
					}
				}
				$values[] = $height;
				if($height > $highestHeightMap){
					$highestHeightMap = $height;
				}
			}
		}

		assert(count($values) > 0);
		return [$values, $highestHeightMap];
	}

	/**
	 * Recalculates the heightmap for the block column at the specified X/Z chunk coordinates
	 *
	 * @param int    $x                      0-15
	 * @param int    $z                      0-15
	 * @param true[] $directSkyLightBlockers
	 * @phpstan-param array<int, true> $directSkyLightBlockers
	 *
	 * @return int New calculated heightmap value (0-256 inclusive)
	 */
	private static function recalculateHeightMapColumn(Chunk $chunk, int $x, int $z, array $directSkyLightBlockers) : int{
		for($subChunkY = Chunk::MAX_SUBCHUNK_INDEX; $subChunkY >= Chunk::MIN_SUBCHUNK_INDEX; --$subChunkY){
			$subChunk = $chunk->getSubChunk($subChunkY);
			$layers = $subChunk->getBlockLayers();
			if(count($layers) === 0){
				continue;
			}
			$layer = $layers[0];
			if($layer->getBitsPerBlock() === 0){
				if(isset($directSkyLightBlockers[$layer->get(0, 0, 0)])){
					return ($subChunkY << SubChunk::COORD_BIT_SIZE) + SubChunk::EDGE_LENGTH;
				}
				continue;
			}
			for($ly = SubChunk::EDGE_LENGTH - 1; $ly >= 0; --$ly){
				if(isset($directSkyLightBlockers[$layer->get($x, $ly, $z)])){
					return ($subChunkY << SubChunk::COORD_BIT_SIZE) + $ly + 1;
				}
			}
		}

		return World::Y_MIN;
	}
}
