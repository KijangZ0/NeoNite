<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|_|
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

namespace pocketmine\network\protocol;

use pocketmine\network\ProtocolInfo;
use pocketmine\inventory\FurnaceRecipe;
use pocketmine\inventory\ShapedRecipe;
use pocketmine\inventory\ShapelessRecipe;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\enchantment\EnchantmentList;
use pocketmine\network\Protocol;
use pocketmine\utils\Binary;
use pocketmine\utils\BinaryStream;

class CraftingDataPacket extends DataPacket{
        const NETWORK_ID = Info::CRAFTING_DATA_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xba,
                ProtocolInfo::V16 => 0x34,
                ProtocolInfo::V100 => 0x36,
                ProtocolInfo::V110 => 0x35];

        const ENTRY_SHAPELESS = 0;
        const ENTRY_SHAPED = 1;
        const ENTRY_FURNACE = 2;
        const ENTRY_FURNACE_DATA = 3;
        const ENTRY_ENCHANT_LIST = 4;

        /** @var object[] */
        public $entries = [];
        public $cleanRecipes = false;

        /**
         * @param object       $entry
         * @param BinaryStream $stream
         * @param Protocol     $protocol protocol the entry is written for
         *
         * @return int entry type, or -1 when unsupported
         */
        private static function writeEntry($entry, BinaryStream $stream, Protocol $protocol){
                if($protocol->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        if($entry instanceof ShapelessRecipe){
                                return self::writeShapelessRecipe16($entry, $stream, $protocol);
                        }elseif($entry instanceof ShapedRecipe){
                                return self::writeShapedRecipe16($entry, $stream, $protocol);
                        }elseif($entry instanceof FurnaceRecipe){
                                return self::writeFurnaceRecipe16($entry, $stream, $protocol);
                        }

                        return -1; //0.16 dropped enchant lists
                }

                if($entry instanceof ShapelessRecipe){
                        return self::writeShapelessRecipe($entry, $stream);
                }elseif($entry instanceof ShapedRecipe){
                        return self::writeShapedRecipe($entry, $stream);
                }elseif($entry instanceof FurnaceRecipe){
                        return self::writeFurnaceRecipe($entry, $stream);
                }elseif($entry instanceof EnchantmentList){
                        return self::writeEnchantList($entry, $stream);
                }

                return -1;
        }

        /*
         * 0.16 entry writers: uvarint lengths, varint ints, 0.16 slots, and no
         * length prefix around the entry body.
         */

        private static function writeShapelessRecipe16(ShapelessRecipe $recipe, BinaryStream $stream, Protocol $protocol){
                $stream->putUnsignedVarInt($recipe->getIngredientCount());
                foreach($recipe->getIngredientList() as $item){
                        Binary::putSlot16($stream, $item, $protocol);
                }

                $stream->putUnsignedVarInt(1);
                Binary::putSlot16($stream, $recipe->getResult(), $protocol);

                $stream->putUUID($recipe->getId());

                return CraftingDataPacket::ENTRY_SHAPELESS;
        }

        /**
         * 0.16 and 1.0 share the entry bodies except for the shaped-recipe
         * ingredient order, which the CAP_RECIPE_ROW_MAJOR parameter decides.
         */

        private static function writeShapedRecipe16(ShapedRecipe $recipe, BinaryStream $stream, Protocol $protocol){
                $stream->putVarInt($recipe->getWidth());
                $stream->putVarInt($recipe->getHeight());

                if($protocol->has(ProtocolInfo::CAP_RECIPE_ROW_MAJOR)){
                        // 1.0: height rows of width columns
                        for($z = 0; $z < $recipe->getHeight(); ++$z){
                                for($x = 0; $x < $recipe->getWidth(); ++$x){
                                        Binary::putSlot16($stream, $recipe->getIngredient($x, $z), $protocol);
                                }
                        }
                }else{
                        // 0.16 kept src16's swapped bounds
                        for($z = 0; $z < $recipe->getWidth(); ++$z){
                                for($x = 0; $x < $recipe->getHeight(); ++$x){
                                        Binary::putSlot16($stream, $recipe->getIngredient($x, $z), $protocol);
                                }
                        }
                }

                $stream->putUnsignedVarInt(1);
                Binary::putSlot16($stream, $recipe->getResult(), $protocol);

                $stream->putUUID($recipe->getId());

                return CraftingDataPacket::ENTRY_SHAPED;
        }

        private static function writeFurnaceRecipe16(FurnaceRecipe $recipe, BinaryStream $stream, Protocol $protocol){
                if($recipe->getInput()->getDamage() !== null){ //Data recipe
                        $stream->putVarInt($recipe->getInput()->getId());
                        $stream->putVarInt($recipe->getInput()->getDamage());
                        Binary::putSlot16($stream, $recipe->getResult(), $protocol);

                        return CraftingDataPacket::ENTRY_FURNACE_DATA;
                }

                $stream->putVarInt($recipe->getInput()->getId());
                Binary::putSlot16($stream, $recipe->getResult(), $protocol);

                return CraftingDataPacket::ENTRY_FURNACE;
        }

        private static function writeShapelessRecipe(ShapelessRecipe $recipe, BinaryStream $stream){
                $stream->putInt($recipe->getIngredientCount());
                foreach($recipe->getIngredientList() as $item){
                        $stream->putSlot($item);
                }

                $stream->putInt(1);
                $stream->putSlot($recipe->getResult());

                $stream->putUUID($recipe->getId());

                return CraftingDataPacket::ENTRY_SHAPELESS;
        }

        private static function writeShapedRecipe(ShapedRecipe $recipe, BinaryStream $stream){
                $stream->putInt($recipe->getWidth());
                $stream->putInt($recipe->getHeight());

                for($z = 0; $z < $recipe->getWidth(); ++$z){
                        for($x = 0; $x < $recipe->getHeight(); ++$x){
                                $stream->putSlot($recipe->getIngredient($x, $z));
                        }
                }

                $stream->putInt(1);
                $stream->putSlot($recipe->getResult());

                $stream->putUUID($recipe->getId());

                return CraftingDataPacket::ENTRY_SHAPED;
        }

        private static function writeFurnaceRecipe(FurnaceRecipe $recipe, BinaryStream $stream){
                if($recipe->getInput()->getDamage() !== null){ //Data recipe
                        $stream->putInt(($recipe->getInput()->getId() << 16) | ($recipe->getInput()->getDamage()));
                        $stream->putSlot($recipe->getResult());

                        return CraftingDataPacket::ENTRY_FURNACE_DATA;
                }else{
                        $stream->putInt($recipe->getInput()->getId());
                        $stream->putSlot($recipe->getResult());

                        return CraftingDataPacket::ENTRY_FURNACE;
                }
        }

        private static function writeEnchantList(EnchantmentList $list, BinaryStream $stream){

                $stream->putByte($list->getSize());
                for($i = 0; $i < $list->getSize(); ++$i){
                        $entry = $list->getSlot($i);
                        $stream->putInt($entry->getCost());
                        $stream->putByte(count($entry->getEnchantments()));
                        foreach($entry->getEnchantments() as $enchantment){
                                $stream->putInt($enchantment->getId());
                                $stream->putInt($enchantment->getLevel());
                        }
                        $stream->putString($entry->getRandomName());
                }

                return CraftingDataPacket::ENTRY_ENCHANT_LIST;
        }

        public function addShapelessRecipe(ShapelessRecipe $recipe){
                $this->entries[] = $recipe;
        }

        public function addShapedRecipe(ShapedRecipe $recipe){
                $this->entries[] = $recipe;
        }

        public function addFurnaceRecipe(FurnaceRecipe $recipe){
                $this->entries[] = $recipe;
        }

        public function addEnchantList(EnchantmentList $list){
                $this->entries[] = $list;
        }

        public function clean(){
                $this->entries = [];
                return parent::clean();
        }

        public function decode(){

        }

        public function encode(){
                $this->reset();

                $protocol = $this->getProtocol();
                $varint = $protocol->has(ProtocolInfo::CAP_VARINT_WIRE);

                if($varint){
                        $this->putUnsignedVarInt(count($this->entries));
                }else{
                        $this->putInt(count($this->entries));
                }

                $writer = new BinaryStream();
                foreach($this->entries as $d){
                        $entryType = self::writeEntry($d, $writer, $protocol);
                        if($entryType >= 0){
                                if($varint){
                                        // 0.16 frames an entry with its type only - the body is
                                        // self-delimiting through its varint field counts.
                                        $this->putVarInt($entryType);
                                        $this->put($writer->getBuffer());
                                }else{
                                        $this->putInt($entryType);
                                        $this->putInt(strlen($writer->getBuffer()));
                                        $this->put($writer->getBuffer());
                                }
                        }else{
                                if($varint){
                                        $this->putVarInt(-1);
                                }else{
                                        $this->putInt(-1);
                                        $this->putInt(0);
                                }
                        }

                        $writer->reset();
                }

                if($varint){
                        if(!$protocol->has(ProtocolInfo::CAP_RECIPE_ROW_MAJOR)){
                                // 0.16 terminated the entry list with a -1 varint
                                // before the cleanRecipes flag; 1.0 dropped it
                                $this->putVarInt(-1);
                        }
                        $this->putBool($this->cleanRecipes);
                }else{
                        $this->putByte($this->cleanRecipes ? 1 : 0);
                }
        }

}
