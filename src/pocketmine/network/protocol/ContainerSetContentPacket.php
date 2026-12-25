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
class ContainerSetContentPacket extends DataPacket{
        const NETWORK_ID = Info::CONTAINER_SET_CONTENT_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xb9,
                ProtocolInfo::V16 => 0x33,
                ProtocolInfo::V100 => 0x35,
                ProtocolInfo::V110 => 0x34];

        const SPECIAL_INVENTORY = 0;
        const SPECIAL_ARMOR = 0x78;
        const SPECIAL_CREATIVE = 0x79;
        const SPECIAL_HOTBAR = 0x7a;

        public $windowid;
        public $slots = [];
        public $hotbar = [];

        /** @var int 1.1 only: the entity the window belongs to */
        public $targetEid = 0;

        public function clean(){
                $this->slots = [];
                $this->hotbar = [];
                return parent::clean();
        }

        public function decode(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_SETCONTENT_EID)){
                        // 1.1 widened the window id to a uvarint and added the owner
                        $this->windowid = $this->getUnsignedVarInt();
                        $this->targetEid = $this->getEntityId();
                }else{
                        $this->windowid = $this->getByte();
                }

                $varint = $this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE);
                $count = $varint ? $this->getUnsignedVarInt() : $this->getShort();
                for($s = 0; $s < $count and !$this->feof(); ++$s){
                        $this->slots[$s] = $this->getSlot();
                }
                if($this->windowid === self::SPECIAL_INVENTORY){
                        $count = $varint ? $this->getUnsignedVarInt() : $this->getShort();
                        for($s = 0; $s < $count and !$this->feof(); ++$s){
                                $this->hotbar[$s] = $varint ? $this->getVarInt() : $this->getInt();
                        }
                }
        }

        public function encode(){
                $this->reset();

                if($this->getProtocol()->has(ProtocolInfo::CAP_SETCONTENT_EID)){
                        $this->putUnsignedVarInt($this->windowid);
                        $this->putEntityId($this->targetEid);
                }else{
                        $this->putByte($this->windowid);
                }

                $varint = $this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE);
                if($varint){
                        $this->putUnsignedVarInt(count($this->slots));
                }else{
                        $this->putShort(count($this->slots));
                }
                foreach($this->slots as $slot){
                        $this->putSlot($slot);
                }
                if($this->windowid === self::SPECIAL_INVENTORY and count($this->hotbar) > 0){
                        if($varint){
                                $this->putUnsignedVarInt(count($this->hotbar));
                        }else{
                                $this->putShort(count($this->hotbar));
                        }
                        foreach($this->hotbar as $slot){
                                if($varint){
                                        $this->putVarInt($slot);
                                }else{
                                        $this->putInt($slot);
                                }
                        }
                }else{
                        if($varint){
                                $this->putUnsignedVarInt(0);
                        }else{
                                $this->putShort(0);
                        }
                }
        }

}
