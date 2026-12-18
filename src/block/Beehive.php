<?php

declare(strict_types=1);

namespace pocketmine\block;

final class Beehive extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:beehive';
    protected const SHAPE = 'full';
    protected const FLAME = 5;
    protected const FLAMMABILITY = 20;
    protected const PROPERTY_TYPES = ['direction' => 'int', 'honey_level' => 'int'];
    protected const STATE_TABLE = [
        ['direction' => 0, 'honey_level' => 0],
        ['direction' => 1, 'honey_level' => 0],
        ['direction' => 2, 'honey_level' => 0],
        ['direction' => 3, 'honey_level' => 0],
        ['direction' => 0, 'honey_level' => 1],
        ['direction' => 1, 'honey_level' => 1],
        ['direction' => 2, 'honey_level' => 1],
        ['direction' => 3, 'honey_level' => 1],
        ['direction' => 0, 'honey_level' => 2],
        ['direction' => 1, 'honey_level' => 2],
        ['direction' => 2, 'honey_level' => 2],
        ['direction' => 3, 'honey_level' => 2],
        ['direction' => 0, 'honey_level' => 3],
        ['direction' => 1, 'honey_level' => 3],
        ['direction' => 2, 'honey_level' => 3],
        ['direction' => 3, 'honey_level' => 3],
        ['direction' => 0, 'honey_level' => 4],
        ['direction' => 1, 'honey_level' => 4],
        ['direction' => 2, 'honey_level' => 4],
        ['direction' => 3, 'honey_level' => 4],
        ['direction' => 0, 'honey_level' => 5],
        ['direction' => 1, 'honey_level' => 5],
        ['direction' => 2, 'honey_level' => 5],
        ['direction' => 3, 'honey_level' => 5],
    ];
}
