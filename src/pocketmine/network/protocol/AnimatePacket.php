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
class AnimatePacket extends DataPacket{
        const NETWORK_ID = Info::ANIMATE_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xb2,
                ProtocolInfo::V16 => 0x2b,
                ProtocolInfo::V100 => 0x2d,
                ProtocolInfo::V110 => 0x2c];

        public $action;
        public $eid;

        public function decode(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_ANIMATE_VARLONG)){
                        // 1.1: unsigned action, varlong entity id
                        $this->action = (int) $this->getUnsignedVarInt();
                        $this->eid = $this->getVarLong();

                        return;
                }

                $this->action = $this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE) ? $this->getVarInt() : $this->getByte();
                $this->eid = $this->getEntityId();
        }

        public function encode(){
                $this->reset();
                if($this->getProtocol()->has(ProtocolInfo::CAP_ANIMATE_VARLONG)){
                        $this->putUnsignedVarInt($this->action);
                        $this->putVarLong($this->eid);

                        return;
                }

                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putVarInt($this->action);
                }else{
                        $this->putByte($this->action);
                }
                $this->putEntityId($this->eid);
        }

}
