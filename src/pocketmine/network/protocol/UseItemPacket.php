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

/**
 * Block interaction.
 *
 * 0.14 split the trailing slot + item into a separate decodeAdditional() call,
 * which the player had to remember to invoke. Both accepted protocols carry
 * those fields, so this class simply always reads them.
 */
class UseItemPacket extends DataPacket{
        const NETWORK_ID = Info::USE_ITEM_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xaa,
                ProtocolInfo::V16 => 0x23,
                ProtocolInfo::V100 => 0x24,
                ProtocolInfo::V110 => 0x23];

        public $x;
        public $y;
        public $z;
        public $blockId = 0;
        public $face;
        public $item;
        public $fx;
        public $fy;
        public $fz;
        public $posX;
        public $posY;
        public $posZ;
        public $slot;

        public function decode(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->getBlockCoords($this->x, $this->y, $this->z);
                        if($this->getProtocol()->has(ProtocolInfo::CAP_USE_BLOCK_ID)){
                                // 1.0 carries the placed block id behind the coords
                                $this->blockId = $this->getUnsignedVarInt();
                        }
                        $this->face = $this->getVarInt();
                        if($this->face === -1){
                                //Use-in-air: 0.16 and 1.0 write -1, the engine
                                //matches the 0.14 convention 0xff. Without the
                                //translation the whole right-click-air branch
                                //(projectiles, fishing rod, bow draw) is dead.
                                $this->face = 0xff;
                        }
                        $this->getVector3f($this->fx, $this->fy, $this->fz);
                        $this->getVector3f($this->posX, $this->posY, $this->posZ);
                        $this->slot = $this->getVarInt();
                        $this->item = $this->getSlot();

                        return;
                }

                $this->x = $this->getInt();
                $this->y = $this->getInt();
                $this->z = $this->getInt();
                $this->face = $this->getByte();
                $this->fx = $this->getFloat();
                $this->fy = $this->getFloat();
                $this->fz = $this->getFloat();
                $this->posX = $this->getFloat();
                $this->posY = $this->getFloat();
                $this->posZ = $this->getFloat();
                $this->slot = $this->getInt();
                $this->item = $this->getSlot();
        }

        public function encode(){

        }
}
