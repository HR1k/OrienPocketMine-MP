<?php

declare(strict_types=1);

namespace pocketmine\block;

final class Grindstone extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:grindstone';
    protected const SHAPE = 'grindstone';
    protected const FLAME = 0;
    protected const FLAMMABILITY = 0;
    protected const PROPERTY_TYPES = ['attachment' => 'string', 'direction' => 'int'];
    protected const STATE_TABLE = [
        ['attachment' => 'standing', 'direction' => 0],
        ['attachment' => 'standing', 'direction' => 1],
        ['attachment' => 'standing', 'direction' => 2],
        ['attachment' => 'standing', 'direction' => 3],
        ['attachment' => 'hanging', 'direction' => 0],
        ['attachment' => 'hanging', 'direction' => 1],
        ['attachment' => 'hanging', 'direction' => 2],
        ['attachment' => 'hanging', 'direction' => 3],
        ['attachment' => 'side', 'direction' => 0],
        ['attachment' => 'side', 'direction' => 1],
        ['attachment' => 'side', 'direction' => 2],
        ['attachment' => 'side', 'direction' => 3],
        ['attachment' => 'multiple', 'direction' => 0],
        ['attachment' => 'multiple', 'direction' => 1],
        ['attachment' => 'multiple', 'direction' => 2],
        ['attachment' => 'multiple', 'direction' => 3],
    ];
}
