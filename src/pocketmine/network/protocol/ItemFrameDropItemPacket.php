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
class ItemFrameDropItemPacket extends DataPacket{

        const NETWORK_ID = Info::ITEM_FRAME_DROP_ITEM_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xca,
                ProtocolInfo::V16 => 0x45,
                ProtocolInfo::V100 => 0x47,
                ProtocolInfo::V110 => 0x47];

        public $x;
        public $y;
        public $z;
        public $dropItem;

        public function decode(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->getBlockCoords($this->x, $this->y, $this->z);
                }else{
                        // 0.15 writes the coordinates in the order z, y, x
                        $this->z = $this->getInt();
                        $this->y = $this->getInt();
                        $this->x = $this->getInt();
                }
                if(!$this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)
                                or $this->getProtocol()->has(ProtocolInfo::CAP_ITEMFRAME_SLOT)){
                        // 0.16 still sent the framed item behind the coords;
                        // 1.0 dropped it
                        $this->dropItem = $this->getSlot();
                }
        }

        public function encode(){
        }
}
