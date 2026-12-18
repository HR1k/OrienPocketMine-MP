<?php

declare(strict_types=1);

namespace pocketmine\block;

final class PointedDripstone extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:pointed_dripstone';
    protected const SHAPE = 'dripstone';
    protected const FLAME = 0;
    protected const FLAMMABILITY = 0;
    protected const PROPERTY_TYPES = ['dripstone_thickness' => 'string', 'hanging' => 'byte'];
    protected const STATE_TABLE = [
        ['dripstone_thickness' => 'tip', 'hanging' => 0],
        ['dripstone_thickness' => 'frustum', 'hanging' => 0],
        ['dripstone_thickness' => 'middle', 'hanging' => 0],
        ['dripstone_thickness' => 'base', 'hanging' => 0],
        ['dripstone_thickness' => 'merge', 'hanging' => 0],
        ['dripstone_thickness' => 'tip', 'hanging' => 1],
        ['dripstone_thickness' => 'frustum', 'hanging' => 1],
        ['dripstone_thickness' => 'middle', 'hanging' => 1],
        ['dripstone_thickness' => 'base', 'hanging' => 1],
        ['dripstone_thickness' => 'merge', 'hanging' => 1],
    ];
}
