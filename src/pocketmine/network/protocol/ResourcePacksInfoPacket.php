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

namespace pocketmine\network\protocol;

use pocketmine\network\ProtocolInfo;

/**
 * Resource pack inventory (0.16 and newer).
 *
 * Sent right before the world data. This build ships no packs, so both
 * lists stay empty; a 0.16 client answers with a fire-and-forget
 * ResourcePackClientResponse, a 1.0 client enters the pack handshake
 * (see ResourcePackStackPacket).
 *
 * 1.0 re-framed the entry lists: LShort counts and LLong sizes instead of
 * big-endian short/long (CAP_PACK_LSHORT).
 */
class ResourcePacksInfoPacket extends DataPacket{
        const NETWORK_ID = ProtocolInfo::V16_RESOURCE_PACKS_INFO_PACKET;

        /** @var int[] wire id on newer protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V110 => 0x06];

        /** @var int[] wire protocols this packet exists on */
        const WIRE = [ProtocolInfo::V16, ProtocolInfo::V100, ProtocolInfo::V110];

        /** @var bool force the client to accept the listed packs */
        public $mustAccept = false;

        /**
         * Behaviour-pack entries, [[packId, version, size], ...].
         *
         * @var array[]
         */
        public $behaviourPackEntries = [];

        /**
         * Resource-pack entries, [[packId, version, size], ...].
         *
         * @var array[]
         */
        public $resourcePackEntries = [];

        public function decode(){

        }

        public function encode(){
                $this->reset();

                $lshort = $this->getProtocol()->has(ProtocolInfo::CAP_PACK_LSHORT);

                $this->putBool($this->mustAccept);
                if($lshort){
                        $this->putLShort(count($this->behaviourPackEntries));
                }else{
                        $this->putShort(count($this->behaviourPackEntries));
                }
                foreach($this->behaviourPackEntries as $entry){
                        $this->putString($entry[0]);
                        $this->putString($entry[1]);
                        if($lshort){
                                $this->putLLong($entry[2]);
                        }else{
                                $this->putLong($entry[2]);
                        }
                }
                if($lshort){
                        $this->putLShort(count($this->resourcePackEntries));
                }else{
                        $this->putShort(count($this->resourcePackEntries));
                }
                foreach($this->resourcePackEntries as $entry){
                        $this->putString($entry[0]);
                        $this->putString($entry[1]);
                        if($lshort){
                                $this->putLLong($entry[2]);
                        }else{
                                $this->putLong($entry[2]);
                        }
                }
        }
}
