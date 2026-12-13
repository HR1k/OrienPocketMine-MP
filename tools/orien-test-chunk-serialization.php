<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use pmmp\encoding\ByteBufferWriter;
use pocketmine\block\VanillaBlocks;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\network\mcpe\serializer\ChunkSerializer;
use pocketmine\world\format\Chunk;

$protocols = [2168, 2169, 2193, 2225, 2259];

$total = 0;

foreach ($protocols as $protocol) {
    foreach ([false, true] as $hashes) {
        $converter = new TypeConverter($protocol, $hashes);

        $empty = new Chunk([], false);
        $terrain = new Chunk([], false);

        for ($x = 0; $x < 16; ++$x) {
            for ($z = 0; $z < 16; ++$z) {
                $terrain->setBlockStateId(
                    $x, 60, $z,
                    VanillaBlocks::STONE()->getStateId()
                );

                $terrain->setBlockStateId(
                    $x, 61, $z,
                    VanillaBlocks::GRASS()->getStateId()
                );
            }
        }

        $terrain->setBlockStateId(
            4, 65, 4,
            VanillaBlocks::GLASS()->getStateId()
        );

        foreach ([0, 1, 2] as $dimension) {
            foreach (["empty" => $empty, "terrain" => $terrain] as $name => $chunk) {
                $stream = new ByteBufferWriter();

                foreach (ChunkSerializer::serializeSubChunks(
                    $chunk, $dimension, $converter
                ) as $subChunk) {
                    $stream->writeByteArray($subChunk);
                }

                ChunkSerializer::serializeBiomes(
                    $chunk, $dimension, $stream
                );

                ChunkSerializer::serializeChunkData(
                    $chunk, $stream, $converter, ""
                );

                $original = $stream->getData();

                $optimized = ChunkSerializer::serializeFullChunk(
                    $chunk,
                    $dimension,
                    $converter,
                    "",
                    ChunkSerializer::getSubChunkCount(
                        $chunk, $dimension
                    )
                );

                if ($original !== $optimized) {
                    throw new RuntimeException(
                        "Chunk mismatch: $protocol/$dimension/$name"
                    );
                }

                ++$total;

                echo "PASS protocol=$protocol hashes="
                    . (int)$hashes
                    . " dimension=$dimension chunk=$name\n";
            }
        }
    }
}

echo "TOTAL PASSED: $total\n";
