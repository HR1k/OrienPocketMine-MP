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

namespace pocketmine\network\mcpe;

use pmmp\encoding\ByteBufferWriter;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\protocol\serializer\PacketBatch;
use pocketmine\Server;
use pocketmine\timings\Timings;
use pocketmine\network\mcpe\compression\Compressor;
use function count;
use function spl_object_id;
use function strlen;

final class StandardPacketBroadcaster implements PacketBroadcaster{
	private const MAX_REUSABLE_BUFFER_SIZE = 65536;

	private ByteBufferWriter $writer;

	public function __construct(
		private Server $server,
		private int $protocolId
	){
		$this->writer = new ByteBufferWriter();
	}

	public function broadcastPackets(array $recipients, array $packets) : void{
		if(count($recipients) === 0 || count($packets) === 0){
			return;
		}

		//TODO: this shouldn't really be called here, since the broadcaster might be replaced by an alternative
		//implementation that doesn't fire events
		if(DataPacketSendEvent::hasHandlers()){
			$ev = new DataPacketSendEvent($recipients, $packets);
			$ev->call();
			if($ev->isCancelled()){
				return;
			}
			$packets = $ev->getPackets();
			if(count($packets) === 0){
				return;
			}
		}

		$writer = $this->writer;
		try{
			if(count($recipients) === 1){
				foreach($recipients as $target){
					foreach($packets as $packet){
						$writer->clear();
						$target->addToSendBuffer(NetworkSession::encodePacketTimed($writer, $this->protocolId, $packet));
					}
					return;
				}
			}

			/** @var Compressor|null $firstCompressor */
			$firstCompressor = null;
			$multiCompressor = false;
			foreach($recipients as $recipient){
				//TODO: different compressors might be compatible, it might not be necessary to split them up by object
				$compressor = $recipient->getCompressor();
				if($compressor === $firstCompressor){
					continue;
				}
				if($firstCompressor === null){
					$firstCompressor = $compressor;
				}else{
					$multiCompressor = true;
					break;
				}
			}

			/** @var array<int, Compressor> $compressors */
			$compressors = [];
			/** @var array<int, list<NetworkSession>> $targetsByCompressor */
			$targetsByCompressor = [];
			if($multiCompressor){
				foreach($recipients as $recipient){
					$compressor = $recipient->getCompressor();
					$compressorId = spl_object_id($compressor);
					$compressors[$compressorId] = $compressor;
					$targetsByCompressor[$compressorId][] = $recipient;
				}
			}

			$totalLength = 0;
			$packetBuffers = [];
			foreach($packets as $packet){
				$writer->clear(); //memory reuse let's gooooo
				$buffer = NetworkSession::encodePacketTimed($writer, $this->protocolId, $packet);
				//varint length prefix + packet buffer
				$len = strlen($buffer);
				$totalLength += $len + ($len < 128 ? 1 : ($len < 16384 ? 2 : ($len < 2097152 ? 3 : ($len < 268435456 ? 4 : 5))));
				$packetBuffers[] = $buffer;
			}

			if(!$multiCompressor){
				if($firstCompressor === null){
					return;
				}
				$threshold = $firstCompressor->getCompressionThreshold();
				if($threshold !== null && $totalLength >= $threshold){
					$writer->clear();
					PacketBatch::encodeRaw($writer, $packetBuffers);
					$batchBuffer = $writer->getData();

					$batch = $this->server->prepareBatch($batchBuffer, $this->protocolId, $firstCompressor, timings: Timings::$playerNetworkSendCompressBroadcast);
					foreach($recipients as $target){
						$target->queueCompressed($batch);
					}
				}else{
					foreach($recipients as $target){
						foreach($packetBuffers as $packetBuffer){
							$target->addToSendBuffer($packetBuffer);
						}
					}
				}
				return;
			}

			$batchBuffer = null;
			foreach($targetsByCompressor as $compressorId => $compressorTargets){
				$compressor = $compressors[$compressorId];

				$threshold = $compressor->getCompressionThreshold();
				if(count($compressorTargets) > 1 && $threshold !== null && $totalLength >= $threshold){
					//do not prepare shared batch unless we're sure it will be compressed
					if($batchBuffer === null){
						$writer->clear();
						PacketBatch::encodeRaw($writer, $packetBuffers);
						$batchBuffer = $writer->getData();
					}

					$batch = $this->server->prepareBatch($batchBuffer, $this->protocolId, $compressor, timings: Timings::$playerNetworkSendCompressBroadcast);
					foreach($compressorTargets as $target){
						$target->queueCompressed($batch);
					}
				}else{
					foreach($compressorTargets as $target){
						foreach($packetBuffers as $packetBuffer){
							$target->addToSendBuffer($packetBuffer);
						}
					}
				}
			}
		}finally{
			if($writer->getUsedLength() > self::MAX_REUSABLE_BUFFER_SIZE){
				$this->writer = new ByteBufferWriter();
			}
		}
	}
}
