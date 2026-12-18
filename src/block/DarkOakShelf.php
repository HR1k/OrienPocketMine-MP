<?php

declare(strict_types=1);

namespace pocketmine\block;

final class DarkOakShelf extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:dark_oak_shelf';
    protected const SHAPE = 'shelf';
    protected const FLAME = 30;
    protected const FLAMMABILITY = 20;
    protected const PROPERTY_TYPES = ['minecraft:cardinal_direction' => 'string', 'powered_bit' => 'byte', 'powered_shelf_type' => 'int'];
    protected const STATE_TABLE = [
        ['minecraft:cardinal_direction' => 'south', 'powered_bit' => 0, 'powered_shelf_type' => 0],
        ['minecraft:cardinal_direction' => 'south', 'powered_bit' => 0, 'powered_shelf_type' => 1],
        ['minecraft:cardinal_direction' => 'south', 'powered_bit' => 0, 'powered_shelf_type' => 2],
        ['minecraft:cardinal_direction' => 'south', 'powered_bit' => 0, 'powered_shelf_type' => 3],
        ['minecraft:cardinal_direction' => 'south', 'powered_bit' => 1, 'powered_shelf_type' => 0],
        ['minecraft:cardinal_direction' => 'south', 'powered_bit' => 1, 'powered_shelf_type' => 1],
        ['minecraft:cardinal_direction' => 'south', 'powered_bit' => 1, 'powered_shelf_type' => 2],
        ['minecraft:cardinal_direction' => 'south', 'powered_bit' => 1, 'powered_shelf_type' => 3],
        ['minecraft:cardinal_direction' => 'west', 'powered_bit' => 0, 'powered_shelf_type' => 0],
        ['minecraft:cardinal_direction' => 'west', 'powered_bit' => 0, 'powered_shelf_type' => 1],
        ['minecraft:cardinal_direction' => 'west', 'powered_bit' => 0, 'powered_shelf_type' => 2],
        ['minecraft:cardinal_direction' => 'west', 'powered_bit' => 0, 'powered_shelf_type' => 3],
        ['minecraft:cardinal_direction' => 'west', 'powered_bit' => 1, 'powered_shelf_type' => 0],
        ['minecraft:cardinal_direction' => 'west', 'powered_bit' => 1, 'powered_shelf_type' => 1],
        ['minecraft:cardinal_direction' => 'west', 'powered_bit' => 1, 'powered_shelf_type' => 2],
        ['minecraft:cardinal_direction' => 'west', 'powered_bit' => 1, 'powered_shelf_type' => 3],
        ['minecraft:cardinal_direction' => 'north', 'powered_bit' => 0, 'powered_shelf_type' => 0],
        ['minecraft:cardinal_direction' => 'north', 'powered_bit' => 0, 'powered_shelf_type' => 1],
        ['minecraft:cardinal_direction' => 'north', 'powered_bit' => 0, 'powered_shelf_type' => 2],
        ['minecraft:cardinal_direction' => 'north', 'powered_bit' => 0, 'powered_shelf_type' => 3],
        ['minecraft:cardinal_direction' => 'north', 'powered_bit' => 1, 'powered_shelf_type' => 0],
        ['minecraft:cardinal_direction' => 'north', 'powered_bit' => 1, 'powered_shelf_type' => 1],
        ['minecraft:cardinal_direction' => 'north', 'powered_bit' => 1, 'powered_shelf_type' => 2],
        ['minecraft:cardinal_direction' => 'north', 'powered_bit' => 1, 'powered_shelf_type' => 3],
        ['minecraft:cardinal_direction' => 'east', 'powered_bit' => 0, 'powered_shelf_type' => 0],
        ['minecraft:cardinal_direction' => 'east', 'powered_bit' => 0, 'powered_shelf_type' => 1],
        ['minecraft:cardinal_direction' => 'east', 'powered_bit' => 0, 'powered_shelf_type' => 2],
        ['minecraft:cardinal_direction' => 'east', 'powered_bit' => 0, 'powered_shelf_type' => 3],
        ['minecraft:cardinal_direction' => 'east', 'powered_bit' => 1, 'powered_shelf_type' => 0],
        ['minecraft:cardinal_direction' => 'east', 'powered_bit' => 1, 'powered_shelf_type' => 1],
        ['minecraft:cardinal_direction' => 'east', 'powered_bit' => 1, 'powered_shelf_type' => 2],
        ['minecraft:cardinal_direction' => 'east', 'powered_bit' => 1, 'powered_shelf_type' => 3],
    ];
}
