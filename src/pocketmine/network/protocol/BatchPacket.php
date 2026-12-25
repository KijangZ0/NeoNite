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

class BatchPacket extends DataPacket{
        const NETWORK_ID = Info::BATCH_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0x92,
                ProtocolInfo::V110 => 0xfe];

        public $payload;

        public function decode(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_RAW_WIRE)){
                        // 1.1 removed the batch from the game id space: it lives
                        // at 0xfe and carries the raw zlib stream - the length
                        // of the encapsulated frame delimits it.
                        $this->payload = $this->get(true);

                        return;
                }

                // 0.16 prefixes the compressed payload with a uvarint length,
                // 0.14/0.15 with an int.
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $size = $this->getUnsignedVarInt();
                }else{
                        $size = $this->getInt();
                }
                $this->payload = $this->get($size);
        }

        public function encode(){
                $this->reset();
                if($this->getProtocol()->has(ProtocolInfo::CAP_RAW_WIRE)){
                        $this->put($this->payload);

                        return;
                }

                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putUnsignedVarInt(strlen($this->payload));
                }else{
                        $this->putInt(strlen($this->payload));
                }
                $this->put($this->payload);
        }

}
