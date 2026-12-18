<?php

declare(strict_types=1);

namespace pocketmine\block;

final class DecoratedPot extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:decorated_pot';
    protected const SHAPE = 'pot';
    protected const FLAME = 0;
    protected const FLAMMABILITY = 0;
    protected const PROPERTY_TYPES = ['direction' => 'int'];
    protected const STATE_TABLE = [
        ['direction' => 0],
        ['direction' => 1],
        ['direction' => 2],
        ['direction' => 3],
    ];
}
