<?php

declare(strict_types=1);

namespace pocketmine\block;

final class TurtleEgg extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:turtle_egg';
    protected const SHAPE = 'egg';
    protected const FLAME = 0;
    protected const FLAMMABILITY = 0;
    protected const PROPERTY_TYPES = ['cracked_state' => 'string', 'turtle_egg_count' => 'string'];
    protected const STATE_TABLE = [
        ['cracked_state' => 'no_cracks', 'turtle_egg_count' => 'one_egg'],
        ['cracked_state' => 'no_cracks', 'turtle_egg_count' => 'two_egg'],
        ['cracked_state' => 'no_cracks', 'turtle_egg_count' => 'three_egg'],
        ['cracked_state' => 'no_cracks', 'turtle_egg_count' => 'four_egg'],
        ['cracked_state' => 'cracked', 'turtle_egg_count' => 'one_egg'],
        ['cracked_state' => 'cracked', 'turtle_egg_count' => 'two_egg'],
        ['cracked_state' => 'cracked', 'turtle_egg_count' => 'three_egg'],
        ['cracked_state' => 'cracked', 'turtle_egg_count' => 'four_egg'],
        ['cracked_state' => 'max_cracked', 'turtle_egg_count' => 'one_egg'],
        ['cracked_state' => 'max_cracked', 'turtle_egg_count' => 'two_egg'],
        ['cracked_state' => 'max_cracked', 'turtle_egg_count' => 'three_egg'],
        ['cracked_state' => 'max_cracked', 'turtle_egg_count' => 'four_egg'],
    ];
}
