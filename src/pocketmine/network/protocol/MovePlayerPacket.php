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
class MovePlayerPacket extends DataPacket{
        const NETWORK_ID = Info::MOVE_PLAYER_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0x9d,
                ProtocolInfo::V16 => 0x14,
                ProtocolInfo::V100 => 0x14,
                ProtocolInfo::V110 => 0x13];

        const MODE_NORMAL = 0;
        const MODE_RESET = 1;
        const MODE_ROTATION = 2;

        public $eid;
        public $x;
        public $y;
        public $z;
        public $yaw;
        public $bodyYaw;
        public $pitch;
        public $mode = self::MODE_NORMAL;
        public $onGround;

        /** @var int 1.1 only: trailing entity id behind the ground flag */
        public $eid2 = 0;

        public function clean(){
                $this->teleport = false;
                return parent::clean();
        }

        public function decode(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        // 0.16: position as LFloat vector, rotation order pitch/yaw/bodyYaw
                        $this->eid = $this->getEntityId();
                        $this->x = $this->getLFloat();
                        $this->y = $this->getLFloat();
                        $this->z = $this->getLFloat();
                        $this->pitch = $this->getLFloat();
                        $this->yaw = $this->getLFloat();
                        $this->bodyYaw = $this->getLFloat();
                        $this->mode = $this->getByte();
                        $this->onGround = $this->getBool();
                        if($this->getProtocol()->has(ProtocolInfo::CAP_MOVE_TRAILING)){
                                // 1.1 appends an entity id (0 when not riding)
                                $this->eid2 = $this->getEntityId();
                        }

                        return;
                }

                $this->eid = $this->getLong();
                $this->x = $this->getFloat();
                $this->y = $this->getFloat();
                $this->z = $this->getFloat();
                $this->yaw = $this->getFloat();
                $this->bodyYaw = $this->getFloat();
                $this->pitch = $this->getFloat();
                $this->mode = $this->getByte();
                $this->onGround = $this->getByte() > 0;
        }

        public function encode(){
                $this->reset();

                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putEntityId($this->eid);
                        $this->putLFloat($this->x);
                        $this->putLFloat($this->y);
                        $this->putLFloat($this->z);
                        $this->putLFloat($this->pitch);
                        $this->putLFloat($this->yaw);
                        $this->putLFloat($this->bodyYaw);
                        $this->putByte($this->mode);
                        $this->putBool($this->onGround);
                        if($this->getProtocol()->has(ProtocolInfo::CAP_MOVE_TRAILING)){
                                $this->putEntityId($this->eid2);
                        }

                        return;
                }

                $this->putLong($this->eid);
                $this->putFloat($this->x);
                $this->putFloat($this->y);
                $this->putFloat($this->z);
                $this->putFloat($this->yaw);
                $this->putFloat($this->bodyYaw); //TODO
                $this->putFloat($this->pitch);
                $this->putByte($this->mode);
                $this->putByte($this->onGround > 0);
        }

}
