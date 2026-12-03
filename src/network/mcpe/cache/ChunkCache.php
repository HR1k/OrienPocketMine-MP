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

namespace pocketmine\network\mcpe\cache;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\ChunkRequestTask;
use pocketmine\network\mcpe\compression\CompressBatchPromise;
use pocketmine\network\mcpe\compression\Compressor;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\DimensionIds;
use pocketmine\world\ChunkListener;
use pocketmine\world\ChunkListenerNoOpTrait;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;
use function count;
use function is_string;
use function spl_object_id;
use function strlen;

/**
 * This class is used by the current MCPE protocol system to store cached chunk packets for fast resending.
 */
class ChunkCache implements ChunkListener{
	/** @var self[][] */
	private static array $instances = [];

	/**
	 * Fetches the ChunkCache instance for the given world. This lazily creates cache systems as needed.
	 */
	public static function getInstance(World $world, Compressor $compressor) : self{
		$worldId = spl_object_id($world);
		$compressorId = spl_object_id($compressor);
		if(!isset(self::$instances[$worldId])){
			self::$instances[$worldId] = [];
			$world->addOnUnloadCallback(static function() use ($worldId) : void{
				foreach(self::$instances[$worldId] as $cache){
					$cache->caches = [];
					$cache->pendingConverters = [];
				}
				unset(self::$instances[$worldId]);
				\GlobalLogger::get()->debug("Destroyed chunk packet caches for world#$worldId");
			});
		}
		if(!isset(self::$instances[$worldId][$compressorId])){
			\GlobalLogger::get()->debug("Created new chunk packet cache (world#$worldId, compressor#$compressorId)");
			self::$instances[$worldId][$compressorId] = new self($world, $compressor);
		}
		return self::$instances[$worldId][$compressorId];
	}

	public static function pruneCaches() : void{
		foreach(self::$instances as $compressorMap){
			foreach($compressorMap as $chunkCache){
				foreach($chunkCache->caches as $chunkHash => $caches){
					foreach($caches as $cacheKey => $promise){
						if(is_string($promise)){
							//Do not clear promises that are not yet fulfilled; they will have requesters waiting on them
							unset($chunkCache->caches[$chunkHash][$cacheKey]);
						}
					}
					if(count($chunkCache->caches[$chunkHash]) === 0){
						unset($chunkCache->caches[$chunkHash]);
					}
				}
			}
		}
	}

	/**
	 * @var CompressBatchPromise[][]|string[][]
	 * @phpstan-var array<int, array<int|string, CompressBatchPromise|string>>
	 */
	private array $caches = [];

	/**
	 * Tracks the TypeConverter for in-flight CompressBatchPromises so destroyOrRestart() can re-submit them.
	 * @phpstan-var array<int, array<int|string, TypeConverter>>
	 */
	private array $pendingConverters = [];

	private int $hits = 0;
	private int $misses = 0;

	/**
	 * @phpstan-param DimensionIds::* $dimensionId
	 */
	private function __construct(
		private World $world,
		private Compressor $compressor,
		private int $dimensionId = DimensionIds::OVERWORLD
	){}

	/**
	 * Returns a wire-equivalence era for LevelChunkPacket + compression framing.
	 * Protocols sharing BlockTranslator identity and wire era produce bit-for-bit identical tile-free chunk packets.
	 */
	private static function getChunkWireEra(int $protocolId) : int{
		if($protocolId >= ProtocolInfo::PROTOCOL_1_26_60){
			return 3;
		}
		if($protocolId >= ProtocolInfo::PROTOCOL_1_26_40){
			return 2;
		}
		if($protocolId >= ProtocolInfo::PROTOCOL_1_20_60){
			return 1;
		}
		return 0;
	}

	private static function getCacheKey(TypeConverter $typeConverter, Chunk $chunk) : int|string{
		$blockTranslatorId = spl_object_id($typeConverter->getBlockTranslator());
		$wireEra = self::getChunkWireEra($typeConverter->getProtocolId());
		if(count($chunk->getTiles()) === 0){
			return ($blockTranslatorId << 2) | $wireEra;
		}
		return $blockTranslatorId . ":" . $wireEra . ":" . spl_object_id($typeConverter);
	}

	private function prepareChunkAsync(int $chunkX, int $chunkZ, int $chunkHash, Chunk $chunk, TypeConverter $typeConverter, int|string $cacheKey) : CompressBatchPromise{
		$this->world->registerChunkListener($this, $chunkX, $chunkZ);
		++$this->misses;

		$this->world->timings->syncChunkSendPrepare->startTiming();
		try{
			$promise = new CompressBatchPromise();

			$this->world->getServer()->getAsyncPool()->submitTask(
				new ChunkRequestTask(
					$chunkX,
					$chunkZ,
					$this->dimensionId,
					$chunk,
					$typeConverter,
					$promise,
					$this->compressor
				)
			);
			$this->caches[$chunkHash][$cacheKey] = $promise;
			$this->pendingConverters[$chunkHash][$cacheKey] = $typeConverter;
			$promise->onResolve(function(CompressBatchPromise $promise) use ($chunkHash, $cacheKey) : void{
				//the promise may have been discarded or replaced if the chunk was unloaded or modified in the meantime
				if(($this->caches[$chunkHash][$cacheKey] ?? null) === $promise){
					$this->caches[$chunkHash][$cacheKey] = $promise->getResult();
					unset($this->pendingConverters[$chunkHash][$cacheKey]);
					if(isset($this->pendingConverters[$chunkHash]) && count($this->pendingConverters[$chunkHash]) === 0){
						unset($this->pendingConverters[$chunkHash]);
					}
				}
			});

			return $promise;
		}finally{
			$this->world->timings->syncChunkSendPrepare->stopTiming();
		}
	}

	/**
	 * Requests asynchronous preparation of the chunk at the given coordinates.
	 *
	 * @return CompressBatchPromise|string Compressed chunk packet, or a promise for one to be resolved asynchronously.
	 */
	public function request(int $chunkX, int $chunkZ, TypeConverter $typeConverter) : CompressBatchPromise|string{
		$chunk = $this->world->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			throw new \InvalidArgumentException("Cannot request an unloaded chunk");
		}
		$chunkHash = World::chunkHash($chunkX, $chunkZ);
		$cacheKey = self::getCacheKey($typeConverter, $chunk);
		if(isset($this->caches[$chunkHash][$cacheKey])){
			++$this->hits;
			return $this->caches[$chunkHash][$cacheKey];
		}

		return $this->prepareChunkAsync($chunkX, $chunkZ, $chunkHash, $chunk, $typeConverter, $cacheKey);
	}

	private function destroy(int $chunkX, int $chunkZ, int|string|null $cacheKey = null) : bool{
		$chunkHash = World::chunkHash($chunkX, $chunkZ);

		if($cacheKey === null){
			$existing = false;

			if(isset($this->caches[$chunkHash])){
				$existing = count($this->caches[$chunkHash]) > 0;
				unset($this->caches[$chunkHash], $this->pendingConverters[$chunkHash]);
			}

			return $existing;
		}

		$existing = $this->caches[$chunkHash][$cacheKey] ?? null;
		unset($this->caches[$chunkHash][$cacheKey], $this->pendingConverters[$chunkHash][$cacheKey]);
		if(isset($this->caches[$chunkHash]) && count($this->caches[$chunkHash]) === 0){
			unset($this->caches[$chunkHash]);
		}
		if(isset($this->pendingConverters[$chunkHash]) && count($this->pendingConverters[$chunkHash]) === 0){
			unset($this->pendingConverters[$chunkHash]);
		}

		return $existing !== null;
	}

	/**
	 * @throws \InvalidArgumentException
	 */
	private function destroyOrRestart(int $chunkX, int $chunkZ) : void{
		$chunkPosHash = World::chunkHash($chunkX, $chunkZ);
		$caches = $this->caches[$chunkPosHash] ?? null;

		if($caches !== null){
			$chunk = null;
			foreach($caches as $cacheKey => $cache){
				if(!is_string($cache)){
					//some requesters are waiting for this chunk, so their request needs to be fulfilled
					$converter = $this->pendingConverters[$chunkPosHash][$cacheKey] ?? null;
					$cache->cancel();
					unset($this->caches[$chunkPosHash][$cacheKey], $this->pendingConverters[$chunkPosHash][$cacheKey]);
					if($converter !== null){
						$chunk ??= $this->world->getChunk($chunkX, $chunkZ) ?? throw new \InvalidArgumentException("Cannot request an unloaded chunk");
						$newCacheKey = self::getCacheKey($converter, $chunk);
						$this->prepareChunkAsync($chunkX, $chunkZ, $chunkPosHash, $chunk, $converter, $newCacheKey)->onResolve(...$cache->getResolveCallbacks());
					}
				}else{
					//dump the cache, it'll be regenerated the next time it's requested
					$this->destroy($chunkX, $chunkZ, $cacheKey);
				}
			}
			if(isset($this->caches[$chunkPosHash]) && count($this->caches[$chunkPosHash]) === 0){
				unset($this->caches[$chunkPosHash]);
			}
			if(isset($this->pendingConverters[$chunkPosHash]) && count($this->pendingConverters[$chunkPosHash]) === 0){
				unset($this->pendingConverters[$chunkPosHash]);
			}
		}
	}

	use ChunkListenerNoOpTrait {
		//force overriding of these
		onChunkChanged as private;
		onBlockChanged as private;
		onChunkUnloaded as private;
	}

	/**
	 * @see ChunkListener::onChunkChanged()
	 */
	public function onChunkChanged(int $chunkX, int $chunkZ, Chunk $chunk) : void{
		$this->destroyOrRestart($chunkX, $chunkZ);
	}

	/**
	 * @see ChunkListener::onBlockChanged()
	 */
	public function onBlockChanged(Vector3 $block) : void{
		//FIXME: requesters will still receive this chunk after it's been dropped, but we can't mark this for a simple
		//sync here because it can spam the worker pool
		$this->destroy($block->getFloorX() >> Chunk::COORD_BIT_SIZE, $block->getFloorZ() >> Chunk::COORD_BIT_SIZE);
	}

	/**
	 * @see ChunkListener::onChunkUnloaded()
	 */
	public function onChunkUnloaded(int $chunkX, int $chunkZ, Chunk $chunk) : void{
		$this->destroy($chunkX, $chunkZ);
		$this->world->unregisterChunkListener($this, $chunkX, $chunkZ);
	}

	/**
	 * Returns the number of bytes occupied by the cache data in this cache. This does not include the size of any
	 * promises referenced by the cache.
	 */
	public function calculateCacheSize() : int{
		$result = 0;
		foreach($this->caches as $caches){
			foreach($caches as $cache){
				if(is_string($cache)){
					$result += strlen($cache);
				}
			}
		}
		return $result;
	}

	/**
	 * Returns the percentage of requests to the cache which resulted in a cache hit.
	 */
	public function getHitPercentage() : float{
		$total = $this->hits + $this->misses;
		return $total > 0 ? $this->hits / $total : 0.0;
	}
}
