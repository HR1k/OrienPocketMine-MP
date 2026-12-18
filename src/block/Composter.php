<?php

declare(strict_types=1);

namespace pocketmine\block;

final class Composter extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:composter';
    protected const SHAPE = 'composter';
    protected const FLAME = 5;
    protected const FLAMMABILITY = 20;
    protected const PROPERTY_TYPES = ['composter_fill_level' => 'int'];
    protected const STATE_TABLE = [
        ['composter_fill_level' => 0],
        ['composter_fill_level' => 1],
        ['composter_fill_level' => 2],
        ['composter_fill_level' => 3],
        ['composter_fill_level' => 4],
        ['composter_fill_level' => 5],
        ['composter_fill_level' => 6],
        ['composter_fill_level' => 7],
        ['composter_fill_level' => 8],
    ];
}
