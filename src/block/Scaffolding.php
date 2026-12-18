<?php

declare(strict_types=1);

namespace pocketmine\block;

final class Scaffolding extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:scaffolding';
    protected const SHAPE = 'scaffolding';
    protected const FLAME = 60;
    protected const FLAMMABILITY = 20;
    protected const PROPERTY_TYPES = ['bottom' => 'byte', 'stability' => 'int', 'stability_check' => 'byte'];
    protected const STATE_TABLE = [
        ['bottom' => 0, 'stability' => 0, 'stability_check' => 0],
        ['bottom' => 0, 'stability' => 1, 'stability_check' => 0],
        ['bottom' => 0, 'stability' => 2, 'stability_check' => 0],
        ['bottom' => 0, 'stability' => 3, 'stability_check' => 0],
        ['bottom' => 0, 'stability' => 4, 'stability_check' => 0],
        ['bottom' => 0, 'stability' => 5, 'stability_check' => 0],
        ['bottom' => 0, 'stability' => 6, 'stability_check' => 0],
        ['bottom' => 0, 'stability' => 7, 'stability_check' => 0],
        ['bottom' => 0, 'stability' => 0, 'stability_check' => 1],
        ['bottom' => 0, 'stability' => 1, 'stability_check' => 1],
        ['bottom' => 0, 'stability' => 2, 'stability_check' => 1],
        ['bottom' => 0, 'stability' => 3, 'stability_check' => 1],
        ['bottom' => 0, 'stability' => 4, 'stability_check' => 1],
        ['bottom' => 0, 'stability' => 5, 'stability_check' => 1],
        ['bottom' => 0, 'stability' => 6, 'stability_check' => 1],
        ['bottom' => 0, 'stability' => 7, 'stability_check' => 1],
        ['bottom' => 1, 'stability' => 0, 'stability_check' => 0],
        ['bottom' => 1, 'stability' => 1, 'stability_check' => 0],
        ['bottom' => 1, 'stability' => 2, 'stability_check' => 0],
        ['bottom' => 1, 'stability' => 3, 'stability_check' => 0],
        ['bottom' => 1, 'stability' => 4, 'stability_check' => 0],
        ['bottom' => 1, 'stability' => 5, 'stability_check' => 0],
        ['bottom' => 1, 'stability' => 6, 'stability_check' => 0],
        ['bottom' => 1, 'stability' => 7, 'stability_check' => 0],
        ['bottom' => 1, 'stability' => 0, 'stability_check' => 1],
        ['bottom' => 1, 'stability' => 1, 'stability_check' => 1],
        ['bottom' => 1, 'stability' => 2, 'stability_check' => 1],
        ['bottom' => 1, 'stability' => 3, 'stability_check' => 1],
        ['bottom' => 1, 'stability' => 4, 'stability_check' => 1],
        ['bottom' => 1, 'stability' => 5, 'stability_check' => 1],
        ['bottom' => 1, 'stability' => 6, 'stability_check' => 1],
        ['bottom' => 1, 'stability' => 7, 'stability_check' => 1],
    ];
}
