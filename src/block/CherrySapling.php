<?php

declare(strict_types=1);

namespace pocketmine\block;

final class CherrySapling extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:cherry_sapling';
    protected const SHAPE = 'plant';
    protected const FLAME = 0;
    protected const FLAMMABILITY = 0;
    protected const PROPERTY_TYPES = ['age_bit' => 'byte'];
    protected const STATE_TABLE = [
        ['age_bit' => 0],
        ['age_bit' => 1],
    ];
}
