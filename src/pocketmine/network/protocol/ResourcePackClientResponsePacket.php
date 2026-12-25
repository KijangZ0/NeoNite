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
 * Client answer to ResourcePacksInfo (0.16 and 1.0).
 *
 * 0.16 sent a status byte and an uninterpreted tail; this build accepts it
 * and moves on. 1.0 made the handshake two-way: the status decides the
 * server's next step and the tail is an LShort-framed list of pack id
 * strings, which is parsed on 1.0 so the login state machine (Player) can
 * act on it.
 */
class ResourcePackClientResponsePacket extends DataPacket{
        const NETWORK_ID = ProtocolInfo::V16_RESOURCE_PACK_CLIENT_RESPONSE_PACKET;

        /** @var int[] wire id on newer protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V110 => 0x08];

        /** @var int[] wire protocols this packet exists on */
        const WIRE = [ProtocolInfo::V16, ProtocolInfo::V100, ProtocolInfo::V110];

        const STATUS_REFUSED = 1;
        const STATUS_HAS_PACKS = 2;
        const STATUS_COMPLETED = 3;

        /*
         * 1.0 statuses. The 1.0 line inserted a new status at 2 (client wants
         * pack data), which moved "have all packs" to 3 and "completed" to
         * 4. The 0.16 flow ignores the response entirely, so only the
         * V100-named constants below steer the login state machine.
         */
        const STATUS_V100_SEND_PACKS = 2;
        const STATUS_V100_HAVE_ALL_PACKS = 3;
        const STATUS_V100_COMPLETED = 4;

        /** @var int one of the STATUS_* constants */
        public $status = 0;

        /** @var string[] pack ids the client appended (1.0 and newer) */
        public $packIds = [];

        public function decode(){
                $this->status = $this->getByte();

                if($this->getProtocol()->has(ProtocolInfo::CAP_PACK_LSHORT)){
                        // 1.0: LShort-framed pack id list
                        $count = $this->getLShort();
                        while($count-- > 0){
                                $this->packIds[] = $this->getString();
                        }

                        return;
                }

                //drain whatever else the 0.16 client appended (pack id list etc.)
                while(!$this->feof()){
                        $this->get(1);
                }
        }

        public function encode(){

        }
}
