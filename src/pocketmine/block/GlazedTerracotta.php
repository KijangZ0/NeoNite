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

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\Player;

/**
 * Base of the sixteen 1.1 glazed terracottas. The subclasses only pin the
 * block id; everything else lives here.
 */
class GlazedTerracotta extends Solid{

        /** @var int one of the BlockIds GLAZED_TERRACOTTA constants */
        protected $id = self::WHITE_GLAZED_TERRACOTTA;

        /**
         * @param int $meta
         */
        public function __construct($meta = 0){
                $this->meta = $meta;
        }

        /**
         * @return float
         */
        public function getHardness(){
                return 1.4;
        }

        /**
         * @return int
         */
        public function getToolType(){
                return \pocketmine\item\Tool::TYPE_PICKAXE;
        }

        /**
         * @return string
         */
        public function getName() : string{
                static $names = [
                        self::PURPLE_GLAZED_TERRACOTTA => "Purple Glazed Terracotta",
                        self::WHITE_GLAZED_TERRACOTTA => "White Glazed Terracotta",
                        self::ORANGE_GLAZED_TERRACOTTA => "Orange Glazed Terracotta",
                        self::MAGENTA_GLAZED_TERRACOTTA => "Magenta Glazed Terracotta",
                        self::LIGHT_BLUE_GLAZED_TERRACOTTA => "Light Blue Glazed Terracotta",
                        self::YELLOW_GLAZED_TERRACOTTA => "Yellow Glazed Terracotta",
                        self::LIME_GLAZED_TERRACOTTA => "Lime Glazed Terracotta",
                        self::PINK_GLAZED_TERRACOTTA => "Pink Glazed Terracotta",
                        self::GRAY_GLAZED_TERRACOTTA => "Gray Glazed Terracotta",
                        self::SILVER_GLAZED_TERRACOTTA => "Silver Glazed Terracotta",
                        self::CYAN_GLAZED_TERRACOTTA => "Cyan Glazed Terracotta",
                        self::BLUE_GLAZED_TERRACOTTA => "Blue Glazed Terracotta",
                        self::BROWN_GLAZED_TERRACOTTA => "Brown Glazed Terracotta",
                        self::GREEN_GLAZED_TERRACOTTA => "Green Glazed Terracotta",
                        self::RED_GLAZED_TERRACOTTA => "Red Glazed Terracotta",
                        self::BLACK_GLAZED_TERRACOTTA => "Black Glazed Terracotta"
                ];

                return isset($names[$this->id]) ? $names[$this->id] : "Glazed Terracotta";
        }

        /**
         * Glazed terracotta faces the placing player.
         *
         * @param Item         $item
         * @param Block        $block
         * @param Block        $target
         * @param int          $face
         * @param float        $fx
         * @param float        $fy
         * @param float        $fz
         * @param Player|null  $player
         *
         * @return bool
         */
        public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
                $faces = [
                        0 => 4,
                        1 => 2,
                        2 => 5,
                        3 => 3
                ];
                $direction = $player instanceof Player ? $player->getDirection() : 0;
                $this->meta = isset($faces[$direction]) ? $faces[$direction] : 0;
                $this->getLevel()->setBlock($block, $this, true, true);

                return true;
        }
}
