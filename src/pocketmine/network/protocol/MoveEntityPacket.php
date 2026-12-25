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
 * Entity movement.
 *
 * 0.14 carries a count-prefixed batch of entities with float rotations.
 * 0.15 carries exactly one entity with byte-packed rotations, pitch first.
 *
 * Both forms are exposed: the modern single-entity fields for new code, and
 * $entities for the legacy batch. When $entities is not null on a batched
 * protocol it wins; otherwise the single-entity fields are used.
 */
class MoveEntityPacket extends DataPacket{
        const NETWORK_ID = Info::MOVE_ENTITY_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0x9c,
                ProtocolInfo::V16 => 0x13,
                ProtocolInfo::V100 => 0x13,
                ProtocolInfo::V110 => 0x12];

        /**
         * Legacy batch form, [[eid, x, y, z, yaw, headYaw, pitch], ...].
         *
         * @var array[]|null
         */
        public $entities;

        public $eid;
        public $x;
        public $y;
        public $z;
        public $yaw;
        public $headYaw;
        public $pitch;

        /** @var int 1.1 only: trailing byte after the rotation */
        public $unknownByte = 0;

        public function clean(){
                $this->entities = null;

                return parent::clean();
        }

        public function decode(){
                $s = $this->serializer();

                if($s->needsCount()){
                        $this->entities = [];
                        $count = $this->getInt();
                        for($i = 0; $i < $count; ++$i){
                                $this->entities[] = [
                                        $this->getLong(),
                                        $this->getFloat(),
                                        $this->getFloat(),
                                        $this->getFloat(),
                                        $this->getFloat(),
                                        $this->getFloat(),
                                        $this->getFloat()
                                ];
                        }

                        if($count > 0){
                                $d = $this->entities[0];
                                $this->eid = $d[0];
                                $this->x = $d[1];
                                $this->y = $d[2];
                                $this->z = $d[3];
                                $this->yaw = $d[4];
                                $this->headYaw = $d[5];
                                $this->pitch = $d[6];
                        }

                        return;
                }

                if($s->needsVarint()){
                        $this->eid = $this->getEntityId();
                        $this->x = $this->getLFloat();
                        $this->y = $this->getLFloat();
                        $this->z = $this->getLFloat();
                        $s->getMoveRotation($this->yaw, $this->headYaw, $this->pitch);
                        if($this->getProtocol()->has(ProtocolInfo::CAP_MOVE_TRAILING)){
                                // 1.1 appends a byte behind the rotation
                                $this->unknownByte = $this->getByte();
                        }

                        return;
                }

                $this->eid = $this->getLong();
                $this->x = $this->getFloat();
                $this->y = $this->getFloat();
                $this->z = $this->getFloat();
                $s->getMoveRotation($this->yaw, $this->headYaw, $this->pitch);
        }

        public function encode(){
                $this->reset();
                $s = $this->serializer();

                if($s->needsCount()){
                        $records = $this->entities;
                        if($records === null){
                                $records = [[$this->eid, $this->x, $this->y, $this->z, $this->yaw, $this->headYaw, $this->pitch]];
                        }

                        $this->putInt(count($records));
                        foreach($records as $d){
                                $this->putLong($d[0]);
                                $this->putFloat($d[1]);
                                $this->putFloat($d[2]);
                                $this->putFloat($d[3]);
                                $this->putFloat($d[4]);
                                $this->putFloat($d[5]);
                                $this->putFloat($d[6]);
                        }

                        return;
                }

                if($s->needsVarint()){
                        $this->putEntityId($this->eid);
                        $this->putLFloat($this->x);
                        $this->putLFloat($this->y);
                        $this->putLFloat($this->z);
                        $s->putMoveRotation($this->yaw, $this->headYaw, $this->pitch);
                        if($this->getProtocol()->has(ProtocolInfo::CAP_MOVE_TRAILING)){
                                $this->putByte($this->unknownByte);
                        }

                        return;
                }

                $this->putLong($this->eid);
                $this->putFloat($this->x);
                $this->putFloat($this->y);
                $this->putFloat($this->z);
                $s->putMoveRotation($this->yaw, $this->headYaw, $this->pitch);
        }

}
