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

use pocketmine\utils\Binary;

class AddEntityPacket extends DataPacket{
        const NETWORK_ID = Info::ADD_ENTITY_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0x98,
                ProtocolInfo::V16 => 0x0e,
                ProtocolInfo::V100 => 0x0e,
                ProtocolInfo::V110 => 0x0d];

        public $eid;
        public $type;
        public $x;
        public $y;
        public $z;
        public $speedX;
        public $speedY;
        public $speedZ;
        public $yaw;
        public $pitch;

        /**
         * Entity attribute modifiers.
         *
         * Only sent by protocols with ProtocolInfo::CAP_MODIFIERS (0.15/0.16);
         * ignored on 0.14 and replaced by $attributes on 1.0.
         *
         * @var int
         */
        public $modifiers = 0;

        /**
         * Spawn-time attributes (1.0 only, CAP_ENTITY_ATTRIBUTES): each entry
         * is written as name string + min/current/max LFloats. Kept as raw
         * [name, min, value, max] tuples so the engine's Attribute objects
         * do not have to be loaded to encode one.
         *
         * @var array[]
         */
        public $attributes = [];

        public $metadata = [];
        public $links = [];
        /** @var string|null entity class context for 0.16 metadata key remapping */
        public $metadataContext = null;

        public function decode(){

        }

        public function encode(){
                $this->reset();
                $s = $this->serializer();

                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putEntityId($this->eid); //EntityUniqueID
                        $this->putEntityId($this->eid); //EntityRuntimeID
                        $this->putUnsignedVarInt($this->type);
                        $this->putLFloat($this->x);
                        $this->putLFloat($this->y);
                        $this->putLFloat($this->z);
                        $this->putLFloat($this->speedX);
                        $this->putLFloat($this->speedY);
                        $this->putLFloat($this->speedZ);
                        if($this->getProtocol()->has(ProtocolInfo::CAP_PITCH_FIRST)){
                                // 1.0 swapped the pair: pitch first
                                $this->putLFloat($this->pitch * (256 / 360));
                                $this->putLFloat($this->yaw * (256 / 360));
                        }else{
                                $this->putLFloat($this->yaw * (256 / 360));
                                $this->putLFloat($this->pitch * (256 / 360));
                        }
                        if($this->getProtocol()->has(ProtocolInfo::CAP_ENTITY_ATTRIBUTES)){
                                // 1.0: attribute list instead of a modifiers int
                                $this->putUnsignedVarInt(count($this->attributes));
                                foreach($this->attributes as $entry){
                                        $this->putString($entry[0]);
                                        $this->putLFloat($entry[1]);
                                        $this->putLFloat($entry[2]);
                                        $this->putLFloat($entry[3]);
                                }
                        }else{
                                $this->putUnsignedVarInt($this->modifiers); //attributes?
                        }
                        $this->put(Binary::writeMetadata($this->metadata, $this->getProtocol(), $this->metadataContext));
                        $this->putUnsignedVarInt(count($this->links));
                        foreach($this->links as $link){
                                $this->putEntityId($link[0]);
                                $this->putEntityId($link[1]);
                                $this->putByte($link[2]);
                        }

                        return;
                }

                $this->putLong($this->eid);
                $this->putInt($this->type);
                $this->putFloat($this->x);
                $this->putFloat($this->y);
                $this->putFloat($this->z);
                $this->putFloat($this->speedX);
                $this->putFloat($this->speedY);
                $this->putFloat($this->speedZ);

                // 0.14 sends the angles as they are, 0.15 pre-scales them
                $s->putEntityRotation($this->yaw, $this->pitch);

                // 0.15 only
                $s->putModifiers($this->modifiers);

                $this->put(Binary::writeMetadata($this->metadata));

                $this->putShort(count($this->links));
                foreach($this->links as $link){
                        $this->putLong($link[0]);
                        $this->putLong($link[1]);
                        $this->putByte($link[2]);
                }
        }

}
