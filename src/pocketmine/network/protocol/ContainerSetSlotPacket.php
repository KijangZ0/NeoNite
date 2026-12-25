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
use pocketmine\item\Item;

class ContainerSetSlotPacket extends DataPacket{
        const NETWORK_ID = Info::CONTAINER_SET_SLOT_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xb7,
                ProtocolInfo::V16 => 0x31,
                ProtocolInfo::V100 => 0x33,
                ProtocolInfo::V110 => 0x32];

        public $windowid;
        public $slot;
        /** @var Item */
        public $item;
        public $hotbarSlot;

        /**
         * Trailing flags byte (1.0 only, CAP_SETSLOT_FLAGS). Obscure on the
         * wire; written back exactly as read.
         *
         * @var int
         */
        public $unknown = 0;

        public function decode(){
                $this->windowid = $this->getByte();
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->slot = $this->getVarInt();
                        $this->hotbarSlot = $this->getVarInt();
                }else{
                        $this->slot = $this->getShort();
                        $this->hotbarSlot = $this->getShort();
                }
                $this->item = $this->getSlot();
                if($this->getProtocol()->has(ProtocolInfo::CAP_SETSLOT_FLAGS)){
                        $this->unknown = $this->getByte();
                }
        }

        public function encode(){
                $this->reset();
                $this->putByte($this->windowid);
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putVarInt($this->slot);
                        $this->putVarInt($this->hotbarSlot);
                }else{
                        $this->putShort($this->slot);
                        $this->putShort($this->hotbarSlot);
                }
                $this->putSlot($this->item);
                if($this->getProtocol()->has(ProtocolInfo::CAP_SETSLOT_FLAGS)){
                        $this->putByte($this->unknown);
                }
        }

}
