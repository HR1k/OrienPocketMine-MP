<?php

declare(strict_types=1);

namespace pocketmine\block;

final class MangrovePropagule extends CanonicalDecorativeBlock{
    protected const BEDROCK_ID = 'minecraft:mangrove_propagule';
    protected const SHAPE = 'plant';
    protected const FLAME = 0;
    protected const FLAMMABILITY = 0;
    protected const PROPERTY_TYPES = ['hanging' => 'byte', 'propagule_stage' => 'int'];
    protected const STATE_TABLE = [
        ['hanging' => 0, 'propagule_stage' => 0],
        ['hanging' => 0, 'propagule_stage' => 1],
        ['hanging' => 0, 'propagule_stage' => 2],
        ['hanging' => 0, 'propagule_stage' => 3],
        ['hanging' => 0, 'propagule_stage' => 4],
        ['hanging' => 1, 'propagule_stage' => 0],
        ['hanging' => 1, 'propagule_stage' => 1],
        ['hanging' => 1, 'propagule_stage' => 2],
        ['hanging' => 1, 'propagule_stage' => 3],
        ['hanging' => 1, 'propagule_stage' => 4],
    ];
}
