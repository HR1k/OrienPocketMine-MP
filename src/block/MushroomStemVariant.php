<?php

declare(strict_types=1);

namespace pocketmine\block;

final class MushroomStemVariant extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:mushroom_stem';
    protected const SHAPE = 'full';
    protected const FLAME = 0;
    protected const FLAMMABILITY = 0;
    protected const PROPERTY_TYPES = ['huge_mushroom_bits' => 'int'];
    protected const STATE_TABLE = [
        ['huge_mushroom_bits' => 0],
        ['huge_mushroom_bits' => 1],
        ['huge_mushroom_bits' => 2],
        ['huge_mushroom_bits' => 3],
        ['huge_mushroom_bits' => 4],
        ['huge_mushroom_bits' => 5],
        ['huge_mushroom_bits' => 6],
        ['huge_mushroom_bits' => 7],
        ['huge_mushroom_bits' => 8],
        ['huge_mushroom_bits' => 9],
        ['huge_mushroom_bits' => 11],
        ['huge_mushroom_bits' => 12],
        ['huge_mushroom_bits' => 13],
        ['huge_mushroom_bits' => 14],
    ];
    public function getDropsForCompatibleTool(\pocketmine\item\Item $item) : array{ return []; }
    public function isAffectedBySilkTouch() : bool{ return true; }
}
