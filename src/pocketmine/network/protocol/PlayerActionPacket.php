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
class PlayerActionPacket extends DataPacket{
        const NETWORK_ID = Info::PLAYER_ACTION_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xab,
                ProtocolInfo::V16 => 0x24,
                ProtocolInfo::V100 => 0x25,
                ProtocolInfo::V110 => 0x24];

        const ACTION_START_BREAK = 0;
        const ACTION_ABORT_BREAK = 1;
        const ACTION_STOP_BREAK = 2;


        const ACTION_RELEASE_ITEM = 5;
        const ACTION_STOP_SLEEPING = 6;
        const ACTION_SPAWN_SAME_DIMENSION = 7;
        const ACTION_JUMP = 8;
        const ACTION_START_SPRINT = 9;
        const ACTION_STOP_SPRINT = 10;
        const ACTION_START_SNEAK = 11;
        const ACTION_STOP_SNEAK = 12;
        const ACTION_SPAWN_OVERWORLD = 13;
        const ACTION_SPAWN_NETHER = 14;
        const ACTION_START_GLIDE = 15; //1.0
        const ACTION_STOP_GLIDE = 16; //1.0
        const ACTION_BUILD_DENIED = 17; //1.1
        const ACTION_CONTINUE_BREAK = 18; //1.1

        public $eid;
        public $action;
        public $x;
        public $y;
        public $z;
        public $face;

        public function decode(){
                $this->eid = $this->getEntityId();
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->action = $this->getVarInt();
                        $this->getBlockCoords($this->x, $this->y, $this->z);
                        $this->face = $this->getVarInt();

                        return;
                }

                $this->action = $this->getInt();
                $this->x = $this->getInt();
                $this->y = $this->getInt();
                $this->z = $this->getInt();
                $this->face = $this->getInt();
        }

        public function encode(){
                $this->reset();
                $this->putEntityId($this->eid);
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putVarInt($this->action);
                        $this->putBlockCoords($this->x, $this->y, $this->z);
                        $this->putVarInt($this->face);

                        return;
                }

                $this->putInt($this->action);
                $this->putInt($this->x);
                $this->putInt($this->y);
                $this->putInt($this->z);
                $this->putInt($this->face);
        }

}
