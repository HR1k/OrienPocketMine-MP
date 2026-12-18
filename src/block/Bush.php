<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\block\utils\StaticSupportTrait;
use pocketmine\math\Facing;

final class Bush extends Flowable{
    use StaticSupportTrait;

    private function canBeSupportedAt(Block $block) : bool{
        $support = $block->getSide(Facing::DOWN);
        return $support->hasTypeTag(BlockTypeTags::DIRT) || $support->hasTypeTag(BlockTypeTags::MUD);
    }
}
