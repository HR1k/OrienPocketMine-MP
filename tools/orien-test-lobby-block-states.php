<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);
$phar = $argv[1] ?? "";
if ($phar === "" || !is_file($phar)) {
	fwrite(STDERR, "Usage: php tools/orien-test-lobby-block-states.php /path/to/PocketMine-MP.phar\n");
	exit(2);
}
require "phar://" . realpath($phar) . "/vendor/autoload.php";
use pocketmine\data\bedrock\BedrockDataFiles;
use pocketmine\item\StringToItemParser;
use pocketmine\network\mcpe\convert\BlockStateDictionary;
use pocketmine\network\mcpe\convert\BlockTranslator;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\utils\Filesystem;
use pocketmine\utils\Utils;
use pocketmine\world\format\io\GlobalBlockStateHandlers as H;
$targets = ["moss_block","mushroom_stem","beehive","kelp","seagrass","iron_chain","composter","dark_oak_shelf","spruce_shelf","moss_carpet","leaf_litter","acacia_shelf","bush","scaffolding","grindstone","decorated_pot","turtle_egg","frog_spawn","pointed_dripstone","mangrove_propagule","cherry_sapling"];
$targets = array_map(fn($x) => "minecraft:" . $x,$targets);
$protocols = [2259,2225,2193,2169,2168]; $dict = [];
foreach($protocols as $p)$dict[$p] = BlockTranslator::loadFromProtocolId($p);
$up = H::getUpgrader()->getBlockStateUpgrader();
$counts = array_fill_keys($targets,0);
$errors = [];
foreach(BlockStateDictionary::loadPaletteFromString(Filesystem::fileGetContents(BedrockDataFiles::CANONICAL_BLOCK_STATES_NBT)) as $raw){
 if(!isset($counts[$raw->getName()]))continue;
 try{
  $state = $up->upgrade($raw);
  $runtime = H::getDeserializer()->deserialize($state);
  if(!$state->equals(H::getSerializer()->serialize($runtime)))throw new RuntimeException("Round trip mismatch");
  foreach($dict as $p => $translator) if($translator->internalIdToNetworkStateData($runtime)->getName() !== $state->getName())throw new RuntimeException("Wire fallback " . $p);
  $counts[$raw->getName()]++;
 }catch(Throwable $e){$errors[] = ["name" => $raw->getName(),"state" => $raw->toNbt()->toString(),"error" => get_class($e) . ": " . $e->getMessage()];}
}
foreach(Utils::stringifyKeys($counts) as $n => $count)echo "[BLOCK] $n: $count states\n";
echo "ROUNDTRIP_COUNT=" . array_sum($counts) . "\n";
$itemErrors = [];
try{
 $parser = StringToItemParser::getInstance();
 foreach($targets as $id){
  try{
   $item = $parser->parse($id);
   if($item === null)throw new RuntimeException("Alias not registered");
   foreach($protocols as $p){$converter = new TypeConverter($p);$converter->coreItemStackToNet($item);}
   echo "[ITEM] $id OK\n";
  }catch(Throwable $e){$itemErrors[] = ["name" => $id,"error" => $e->getMessage()];}
 }
}catch(Throwable $e){$itemErrors[] = ["name" => "parser","error" => $e->getMessage()];}
echo json_encode(["blockErrors" => $errors,"itemErrors" => $itemErrors],JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),PHP_EOL;
if(count($errors) > 0 || array_sum($counts) !== 299 || count($itemErrors) > 0)exit(1);
