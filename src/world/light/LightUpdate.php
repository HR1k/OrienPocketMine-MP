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

use pocketmine\math\Facing;
use pocketmine\world\format\LightArray;
use pocketmine\world\format\PalettedBlockArray;
use pocketmine\world\format\SubChunk;
use pocketmine\world\utils\SubChunkExplorer;
use pocketmine\world\utils\SubChunkExplorerStatus;
use pocketmine\world\World;
use function assert;
use function max;

//TODO: make light updates asynchronous
abstract class LightUpdate{
	public const BASE_LIGHT_FILTER = 1;

	/**
	 * @var bool[] class-string => whether computeRemoveLight() and computeSpreadLight() use default implementations
	 * @phpstan-var array<class-string<self>, bool>
	 */
	private static array $usesDefaultPropagation = [];

	/**
	 * @var int[][] blockhash => [x, y, z, new light level]
	 * @phpstan-var array<int, array{int, int, int, int}>
	 */
	protected array $updateNodes = [];

	/**
	 * @param int[] $lightFilters
	 * @phpstan-param array<int, int> $lightFilters
	 */
	public function __construct(
		protected SubChunkExplorer $subChunkExplorer,
		protected array $lightFilters
	){}

	abstract protected function getCurrentLightArray() : LightArray;

	abstract public function recalculateNode(int $x, int $y, int $z) : void;

	/**
	 * Scans for all light sources in the target chunk and adds them to the propagation queue.
	 * This erases preexisting light in the chunk.
	 */
	abstract public function recalculateChunk(int $chunkX, int $chunkZ) : int;

	protected function getEffectiveLight(int $x, int $y, int $z) : int{
		if($this->subChunkExplorer->moveTo($x, $y, $z) !== SubChunkExplorerStatus::INVALID){
			return $this->getCurrentLightArray()->get($x & SubChunk::COORD_MASK, $y & SubChunk::COORD_MASK, $z & SubChunk::COORD_MASK);
		}
		return 0;
	}

	protected function getHighestAdjacentLight(int $x, int $y, int $z) : int{
		$adjacent = 0;
		foreach(Facing::OFFSET as [$ox, $oy, $oz]){
			if(($adjacent = max($adjacent, $this->getEffectiveLight($x + $ox, $y + $oy, $z + $oz))) === 15){
				break;
			}
		}
		return $adjacent;
	}

	public function setAndUpdateLight(int $x, int $y, int $z, int $newLevel) : void{
		$this->updateNodes[World::blockHash($x, $y, $z)] = [$x, $y, $z, $newLevel];
	}

	private function prepareNodes() : LightPropagationContext{
		$context = new LightPropagationContext();
		$subChunkExplorer = $this->subChunkExplorer;
		$subChunkExplorer->invalidate();
		$cachedSubX = 0;
		$cachedSubY = 0;
		$cachedSubZ = 0;
		$lightArray = null;
		foreach($this->updateNodes as $blockHash => [$x, $y, $z, $newLevel]){
			$subX = $x >> SubChunk::COORD_BIT_SIZE;
			$subY = $y >> SubChunk::COORD_BIT_SIZE;
			$subZ = $z >> SubChunk::COORD_BIT_SIZE;
			if($lightArray === null || $subX !== $cachedSubX || $subY !== $cachedSubY || $subZ !== $cachedSubZ){
				if($subChunkExplorer->moveTo($x, $y, $z) === SubChunkExplorerStatus::INVALID){
					$lightArray = null;
					continue;
				}
				$cachedSubX = $subX;
				$cachedSubY = $subY;
				$cachedSubZ = $subZ;
				$lightArray = $this->getCurrentLightArray();
			}
			$lx = $x & SubChunk::COORD_MASK;
			$ly = $y & SubChunk::COORD_MASK;
			$lz = $z & SubChunk::COORD_MASK;
			$oldLevel = $lightArray->get($lx, $ly, $lz);

			if($oldLevel !== $newLevel){
				$lightArray->set($lx, $ly, $lz, $newLevel);
				if($oldLevel < $newLevel){ //light increased
					$context->spreadVisited[$blockHash] = true;
					$context->spreadQueue->enqueue([$x, $y, $z]);
				}else{ //light removed
					$context->removalVisited[$blockHash] = true;
					$context->removalQueue->enqueue([$x, $y, $z, $oldLevel]);
				}
			}
		}
		return $context;
	}

	public function execute() : int{
		$class = static::class;
		$usesDefaultPropagation = self::$usesDefaultPropagation[$class] ??= (
			(new \ReflectionMethod($this, 'computeRemoveLight'))->getDeclaringClass()->getName() === self::class &&
			(new \ReflectionMethod($this, 'computeSpreadLight'))->getDeclaringClass()->getName() === self::class
		);
		if(!$usesDefaultPropagation){
			return $this->executeLegacy();
		}
		return $this->executeFast();
	}

	private function executeLegacy() : int{
		$context = $this->prepareNodes();

		$touched = 0;
		$lightArray = null;
		$subChunkExplorer = $this->subChunkExplorer;
		$subChunkExplorer->invalidate();
		while(!$context->removalQueue->isEmpty()){
			$touched++;
			[$x, $y, $z, $oldAdjacentLight] = $context->removalQueue->dequeue();

			foreach(Facing::OFFSET as [$ox, $oy, $oz]){
				$cx = $x + $ox;
				$cy = $y + $oy;
				$cz = $z + $oz;

				$moveStatus = $subChunkExplorer->moveTo($cx, $cy, $cz);
				if($moveStatus === SubChunkExplorerStatus::INVALID){
					continue;
				}
				if($moveStatus === SubChunkExplorerStatus::MOVED){
					$lightArray = $this->getCurrentLightArray();
				}
				assert($lightArray !== null);
				$this->computeRemoveLight($cx, $cy, $cz, $oldAdjacentLight, $context, $lightArray);
			}
		}

		$subChunk = null;
		$subChunkExplorer->invalidate();
		while(!$context->spreadQueue->isEmpty()){
			$touched++;
			[$x, $y, $z] = $context->spreadQueue->dequeue();
			$blockHash = World::blockHash($x, $y, $z);
			$from = $context->spreadVisited[$blockHash];

			unset($context->spreadVisited[$blockHash]);

			$moveStatus = $subChunkExplorer->moveTo($x, $y, $z);
			if($moveStatus === SubChunkExplorerStatus::INVALID){
				continue;
			}
			if($moveStatus === SubChunkExplorerStatus::MOVED){
				$subChunk = $subChunkExplorer->currentSubChunk;
				$lightArray = $this->getCurrentLightArray();
			}
			assert($lightArray !== null);

			$newAdjacentLight = $lightArray->get($x & SubChunk::COORD_MASK, $y & SubChunk::COORD_MASK, $z & SubChunk::COORD_MASK);
			if($newAdjacentLight <= self::BASE_LIGHT_FILTER){
				continue;
			}

			foreach(Facing::OFFSET as $side => [$ox, $oy, $oz]){
				if($from === $side){
					//don't check the side that this node received its initial light from
					continue;
				}
				$cx = $x + $ox;
				$cy = $y + $oy;
				$cz = $z + $oz;

				$moveStatus = $subChunkExplorer->moveTo($cx, $cy, $cz);
				if($moveStatus === SubChunkExplorerStatus::INVALID){
					continue;
				}
				if($moveStatus === SubChunkExplorerStatus::MOVED){
					$subChunk = $subChunkExplorer->currentSubChunk;
					$lightArray = $this->getCurrentLightArray();
				}
				assert($subChunk !== null);
				$this->computeSpreadLight($cx, $cy, $cz, $newAdjacentLight, $context, $lightArray, $subChunk, $side);
			}
		}

		return $touched;
	}

	private function executeFast() : int{
		$subChunkExplorer = $this->subChunkExplorer;
		$lightFilters = $this->lightFilters;

		/** @var list<int> $removalQueue Flat 4-int stride: [x, y, z, oldLevel, ...] */
		$removalQueue = [];
		$removalTail = 0;
		/** @var array<int, true> $removalVisited */
		$removalVisited = [];

		/** @var list<int> $spreadQueue Flat 4-int stride: [x, y, z, blockHash, ...] */
		$spreadQueue = [];
		$spreadTail = 0;
		/** @var array<int, int|true> $spreadVisited */
		$spreadVisited = [];

		$subChunkExplorer->invalidate();
		$cachedSubX = 0;
		$cachedSubY = 0;
		$cachedSubZ = 0;
		$cachedLightArray = null;

		foreach($this->updateNodes as $blockHash => [$x, $y, $z, $newLevel]){
			$subX = $x >> SubChunk::COORD_BIT_SIZE;
			$subY = $y >> SubChunk::COORD_BIT_SIZE;
			$subZ = $z >> SubChunk::COORD_BIT_SIZE;
			if($cachedLightArray === null || $subX !== $cachedSubX || $subY !== $cachedSubY || $subZ !== $cachedSubZ){
				if($subChunkExplorer->moveTo($x, $y, $z) === SubChunkExplorerStatus::INVALID){
					$cachedLightArray = null;
					continue;
				}
				$cachedSubX = $subX;
				$cachedSubY = $subY;
				$cachedSubZ = $subZ;
				$cachedLightArray = $this->getCurrentLightArray();
			}
			$lx = $x & SubChunk::COORD_MASK;
			$ly = $y & SubChunk::COORD_MASK;
			$lz = $z & SubChunk::COORD_MASK;
			$oldLevel = $cachedLightArray->get($lx, $ly, $lz);

			if($oldLevel !== $newLevel){
				$cachedLightArray->set($lx, $ly, $lz, $newLevel);
				if($oldLevel < $newLevel){ //light increased
					$spreadVisited[$blockHash] = true;
					$spreadQueue[$spreadTail] = $x;
					$spreadQueue[$spreadTail + 1] = $y;
					$spreadQueue[$spreadTail + 2] = $z;
					$spreadQueue[$spreadTail + 3] = $blockHash;
					$spreadTail += 4;
				}else{ //light removed
					$removalVisited[$blockHash] = true;
					$removalQueue[$removalTail] = $x;
					$removalQueue[$removalTail + 1] = $y;
					$removalQueue[$removalTail + 2] = $z;
					$removalQueue[$removalTail + 3] = $oldLevel;
					$removalTail += 4;
				}
			}
		}

		$touched = 0;

		if($removalTail > 0){
			$subChunkExplorer->invalidate();
			$nodeSubX = 0;
			$nodeSubY = 0;
			$nodeSubZ = 0;
			$nodeLightArray = null;
			$expLightArray = null;

			for($removalHead = 0; $removalHead < $removalTail; $removalHead += 4){
				$touched++;
				$x = $removalQueue[$removalHead];
				$y = $removalQueue[$removalHead + 1];
				$z = $removalQueue[$removalHead + 2];
				$oldAdjacentLight = $removalQueue[$removalHead + 3];

				$subX = $x >> SubChunk::COORD_BIT_SIZE;
				$subY = $y >> SubChunk::COORD_BIT_SIZE;
				$subZ = $z >> SubChunk::COORD_BIT_SIZE;
				$lx = $x & SubChunk::COORD_MASK;
				$ly = $y & SubChunk::COORD_MASK;
				$lz = $z & SubChunk::COORD_MASK;

				if($nodeLightArray === null || $subX !== $nodeSubX || $subY !== $nodeSubY || $subZ !== $nodeSubZ){
					$moveStatus = $subChunkExplorer->moveTo($x, $y, $z);
					if($moveStatus !== SubChunkExplorerStatus::INVALID){
						if($moveStatus === SubChunkExplorerStatus::MOVED){
							$expLightArray = $this->getCurrentLightArray();
						}
						assert($expLightArray !== null);
						$nodeSubX = $subX;
						$nodeSubY = $subY;
						$nodeSubZ = $subZ;
						$nodeLightArray = $expLightArray;
					}else{
						$nodeLightArray = null;
					}
				}

				foreach(Facing::OFFSET as [$ox, $oy, $oz]){
					$nlx = $lx + $ox;
					$nly = $ly + $oy;
					$nlz = $lz + $oz;
					if((($nlx | $nly | $nlz) & ~SubChunk::COORD_MASK) === 0 && $nodeLightArray !== null){
						$targetLightArray = $nodeLightArray;
					}else{
						$cx = $x + $ox;
						$cy = $y + $oy;
						$cz = $z + $oz;
						$moveStatus = $subChunkExplorer->moveTo($cx, $cy, $cz);
						if($moveStatus === SubChunkExplorerStatus::INVALID){
							continue;
						}
						if($moveStatus === SubChunkExplorerStatus::MOVED){
							$expLightArray = $this->getCurrentLightArray();
						}
						assert($expLightArray !== null);
						$targetLightArray = $expLightArray;
						$nlx &= SubChunk::COORD_MASK;
						$nly &= SubChunk::COORD_MASK;
						$nlz &= SubChunk::COORD_MASK;
					}

					$current = $targetLightArray->get($nlx, $nly, $nlz);
					if($current === 0){
						continue;
					}
					if($current < $oldAdjacentLight){
						$targetLightArray->set($nlx, $nly, $nlz, 0);
						if($current > 1){
							$cx = $x + $ox;
							$cy = $y + $oy;
							$cz = $z + $oz;
							if(!isset($removalVisited[$index = World::blockHash($cx, $cy, $cz)])){
								$removalVisited[$index] = true;
								$removalQueue[$removalTail] = $cx;
								$removalQueue[$removalTail + 1] = $cy;
								$removalQueue[$removalTail + 2] = $cz;
								$removalQueue[$removalTail + 3] = $current;
								$removalTail += 4;
							}
						}
					}else{
						$cx = $x + $ox;
						$cy = $y + $oy;
						$cz = $z + $oz;
						if(!isset($spreadVisited[$index = World::blockHash($cx, $cy, $cz)])){
							$spreadVisited[$index] = true;
							$spreadQueue[$spreadTail] = $cx;
							$spreadQueue[$spreadTail + 1] = $cy;
							$spreadQueue[$spreadTail + 2] = $cz;
							$spreadQueue[$spreadTail + 3] = $index;
							$spreadTail += 4;
						}
					}
				}
			}
		}

		if($spreadTail > 0){
			$subChunkExplorer->invalidate();
			$nodeSubX = 0;
			$nodeSubY = 0;
			$nodeSubZ = 0;
			$nodeSubChunk = null;
			$nodeLightArray = null;
			/** @var ?PalettedBlockArray $nodeBlockLayer */
			$nodeBlockLayer = null;
			$nodeEmptyFilter = self::BASE_LIGHT_FILTER;

			$expSubChunk = null;
			$expLightArray = null;
			/** @var ?PalettedBlockArray $expBlockLayer */
			$expBlockLayer = null;
			$expEmptyFilter = self::BASE_LIGHT_FILTER;

			for($spreadHead = 0; $spreadHead < $spreadTail; $spreadHead += 4){
				$touched++;
				$x = $spreadQueue[$spreadHead];
				$y = $spreadQueue[$spreadHead + 1];
				$z = $spreadQueue[$spreadHead + 2];
				$blockHash = $spreadQueue[$spreadHead + 3];

				$from = $spreadVisited[$blockHash];
				unset($spreadVisited[$blockHash]);

				$subX = $x >> SubChunk::COORD_BIT_SIZE;
				$subY = $y >> SubChunk::COORD_BIT_SIZE;
				$subZ = $z >> SubChunk::COORD_BIT_SIZE;

				if($nodeSubChunk === null || $subX !== $nodeSubX || $subY !== $nodeSubY || $subZ !== $nodeSubZ){
					$moveStatus = $subChunkExplorer->moveTo($x, $y, $z);
					if($moveStatus === SubChunkExplorerStatus::INVALID){
						continue;
					}
					if($moveStatus === SubChunkExplorerStatus::MOVED){
						$expSubChunk = $subChunkExplorer->currentSubChunk;
						assert($expSubChunk !== null);
						$expLightArray = $this->getCurrentLightArray();
						$layers = $expSubChunk->getBlockLayers();
						$expBlockLayer = $layers[0] ?? null;
						if($expBlockLayer === null){
							$expEmptyFilter = $lightFilters[$expSubChunk->getEmptyBlockId()] ?? self::BASE_LIGHT_FILTER;
						}elseif($expBlockLayer->getBitsPerBlock() === 0){
							$expEmptyFilter = $lightFilters[$expBlockLayer->get(0, 0, 0)] ?? self::BASE_LIGHT_FILTER;
							$expBlockLayer = null;
						}
					}
					assert($expSubChunk !== null && $expLightArray !== null);
					$nodeSubX = $subX;
					$nodeSubY = $subY;
					$nodeSubZ = $subZ;
					$nodeSubChunk = $expSubChunk;
					$nodeLightArray = $expLightArray;
					$nodeBlockLayer = $expBlockLayer;
					$nodeEmptyFilter = $expEmptyFilter;
				}
				assert($nodeLightArray !== null);

				$lx = $x & SubChunk::COORD_MASK;
				$ly = $y & SubChunk::COORD_MASK;
				$lz = $z & SubChunk::COORD_MASK;

				$newAdjacentLight = $nodeLightArray->get($lx, $ly, $lz);
				if($newAdjacentLight <= self::BASE_LIGHT_FILTER){
					continue;
				}

				$maxPotentialLight = $newAdjacentLight - self::BASE_LIGHT_FILTER;

				foreach(Facing::OFFSET as $side => [$ox, $oy, $oz]){
					if($from === $side){
						//don't check the side that this node received its initial light from
						continue;
					}
					$nlx = $lx + $ox;
					$nly = $ly + $oy;
					$nlz = $lz + $oz;

					if((($nlx | $nly | $nlz) & ~SubChunk::COORD_MASK) === 0){
						$current = $nodeLightArray->get($nlx, $nly, $nlz);
						if($current >= $maxPotentialLight){
							continue;
						}
						$filter = $nodeBlockLayer !== null
							? ($lightFilters[$nodeBlockLayer->get($nlx, $nly, $nlz)] ?? self::BASE_LIGHT_FILTER)
							: $nodeEmptyFilter;
						$potentialLight = $newAdjacentLight - $filter;
						if($current < $potentialLight){
							$nodeLightArray->set($nlx, $nly, $nlz, $potentialLight);
							if($potentialLight > 1){
								$cx = $x + $ox;
								$cy = $y + $oy;
								$cz = $z + $oz;
								if(!isset($spreadVisited[$index = World::blockHash($cx, $cy, $cz)])){
									$spreadVisited[$index] = $side ^ Facing::FLAG_AXIS_POSITIVE;
									$spreadQueue[$spreadTail] = $cx;
									$spreadQueue[$spreadTail + 1] = $cy;
									$spreadQueue[$spreadTail + 2] = $cz;
									$spreadQueue[$spreadTail + 3] = $index;
									$spreadTail += 4;
								}
							}
						}
					}else{
						$cx = $x + $ox;
						$cy = $y + $oy;
						$cz = $z + $oz;
						$moveStatus = $subChunkExplorer->moveTo($cx, $cy, $cz);
						if($moveStatus === SubChunkExplorerStatus::INVALID){
							continue;
						}
						if($moveStatus === SubChunkExplorerStatus::MOVED){
							$expSubChunk = $subChunkExplorer->currentSubChunk;
							assert($expSubChunk !== null);
							$expLightArray = $this->getCurrentLightArray();
							$layers = $expSubChunk->getBlockLayers();
							$expBlockLayer = $layers[0] ?? null;
							if($expBlockLayer === null){
								$expEmptyFilter = $lightFilters[$expSubChunk->getEmptyBlockId()] ?? self::BASE_LIGHT_FILTER;
							}elseif($expBlockLayer->getBitsPerBlock() === 0){
								$expEmptyFilter = $lightFilters[$expBlockLayer->get(0, 0, 0)] ?? self::BASE_LIGHT_FILTER;
								$expBlockLayer = null;
							}
						}
						assert($expLightArray !== null);

						$nlx &= SubChunk::COORD_MASK;
						$nly &= SubChunk::COORD_MASK;
						$nlz &= SubChunk::COORD_MASK;

						$current = $expLightArray->get($nlx, $nly, $nlz);
						if($current >= $maxPotentialLight){
							continue;
						}
						$filter = $expBlockLayer !== null
							? ($lightFilters[$expBlockLayer->get($nlx, $nly, $nlz)] ?? self::BASE_LIGHT_FILTER)
							: $expEmptyFilter;
						$potentialLight = $newAdjacentLight - $filter;
						if($current < $potentialLight){
							$expLightArray->set($nlx, $nly, $nlz, $potentialLight);
							if($potentialLight > 1 && !isset($spreadVisited[$index = World::blockHash($cx, $cy, $cz)])){
								$spreadVisited[$index] = $side ^ Facing::FLAG_AXIS_POSITIVE;
								$spreadQueue[$spreadTail] = $cx;
								$spreadQueue[$spreadTail + 1] = $cy;
								$spreadQueue[$spreadTail + 2] = $cz;
								$spreadQueue[$spreadTail + 3] = $index;
								$spreadTail += 4;
							}
						}
					}
				}
			}
		}

		return $touched;
	}

	protected function computeRemoveLight(int $x, int $y, int $z, int $oldAdjacentLevel, LightPropagationContext $context, LightArray $lightArray) : void{
		$lx = $x & SubChunk::COORD_MASK;
		$ly = $y & SubChunk::COORD_MASK;
		$lz = $z & SubChunk::COORD_MASK;
		$current = $lightArray->get($lx, $ly, $lz);

		if($current !== 0 && $current < $oldAdjacentLevel){
			$lightArray->set($lx, $ly, $lz, 0);

			if(!isset($context->removalVisited[$index = World::blockHash($x, $y, $z)])){
				$context->removalVisited[$index] = true;
				if($current > 1){
					$context->removalQueue->enqueue([$x, $y, $z, $current]);
				}
			}
		}elseif($current >= $oldAdjacentLevel){
			if(!isset($context->spreadVisited[$index = World::blockHash($x, $y, $z)])){
				$context->spreadVisited[$index] = true;
				$context->spreadQueue->enqueue([$x, $y, $z]);
			}
		}
	}

	protected function computeSpreadLight(int $x, int $y, int $z, int $newAdjacentLevel, LightPropagationContext $context, LightArray $lightArray, SubChunk $subChunk, int $side) : void{
		$lx = $x & SubChunk::COORD_MASK;
		$ly = $y & SubChunk::COORD_MASK;
		$lz = $z & SubChunk::COORD_MASK;
		$current = $lightArray->get($lx, $ly, $lz);
		if($current >= $newAdjacentLevel - self::BASE_LIGHT_FILTER){
			return;
		}
		$potentialLight = $newAdjacentLevel - ($this->lightFilters[$subChunk->getBlockStateId($lx, $ly, $lz)] ?? self::BASE_LIGHT_FILTER);

		if($current < $potentialLight){
			$lightArray->set($lx, $ly, $lz, $potentialLight);

			if($potentialLight > 1 && !isset($context->spreadVisited[$index = World::blockHash($x, $y, $z)])){
				//Track where this node was lit from, to avoid checking the source again when we propagate from here
				//TODO: In the future it might be worth tracking more than one adjacent source face in case multiple
				//nodes try to light the same node. However, this is a rare case since the vast majority of calls are
				//basic propagation with only one source anyway.
				$context->spreadVisited[$index] = Facing::opposite($side);
				$context->spreadQueue->enqueue([$x, $y, $z]);
			}
		}
	}
}
