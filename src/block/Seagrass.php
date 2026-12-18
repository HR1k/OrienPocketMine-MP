<?php

declare(strict_types=1);

namespace pocketmine\block;

final class Seagrass extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:seagrass';
    protected const SHAPE = 'plant';
    protected const FLAME = 0;
    protected const FLAMMABILITY = 0;
    protected const PROPERTY_TYPES = ['sea_grass_type' => 'string'];
    protected const STATE_TABLE = [
        ['sea_grass_type' => 'default'],
        ['sea_grass_type' => 'double_top'],
        ['sea_grass_type' => 'double_bot'],
    ];
}
