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
 * Block change.
 *
 * 0.14 carries a count-prefixed list of records.
 * 0.15 carries exactly one block and no count.
 *
 * Both forms are exposed: the modern single-block fields for new code, and
 * $records for the legacy batch. When $records is not null on a batched
 * protocol it wins; otherwise the single-block fields are used.
 */
class UpdateBlockPacket extends DataPacket{
        const NETWORK_ID = Info::UPDATE_BLOCK_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0x9f,
		ProtocolInfo::V16 => 0x17,
		ProtocolInfo::V100 => 0x17,
		ProtocolInfo::V110 => 0x16];

        const FLAG_NONE = 0b0000;
        const FLAG_NEIGHBORS = 0b0001;
        const FLAG_NETWORK = 0b0010;
        const FLAG_NOGRAPHIC = 0b0100;
        const FLAG_PRIORITY = 0b1000;

        const FLAG_ALL = (self::FLAG_NEIGHBORS | self::FLAG_NETWORK);
        const FLAG_ALL_PRIORITY = (self::FLAG_ALL | self::FLAG_PRIORITY);

        /**
         * Legacy batch form, [[x, z, y, blockId, blockData, flags], ...].
         *
         * @var array[]|null
         */
        public $records;

        public $x;
        public $z;
        public $y;
        public $blockId;
        public $blockData;
        public $flags;

        public function clean(){
                $this->records = null;

                return parent::clean();
        }

        /**
         * @param int $x
         * @param int $y
         * @param int $z
         * @param int $blockId
         * @param int $blockData
         * @param int $flags
         *
         * @return $this
         */
        public function setBlock($x, $y, $z, $blockId, $blockData = 0, $flags = self::FLAG_ALL){
                $this->x = $x;
                $this->y = $y;
                $this->z = $z;
                $this->blockId = $blockId;
                $this->blockData = $blockData;
                $this->flags = $flags;

                return $this;
        }

        public function decode(){
                $s = $this->serializer();

                if($s->needsCount()){
                        $this->records = [];
                        $count = $this->getInt();
                        for($i = 0; $i < $count; ++$i){
                                $x = $this->getInt();
                                $z = $this->getInt();
                                $y = $this->getByte();
                                $blockId = $this->getByte();
                                $packed = $this->getByte();

                                $this->records[] = [$x, $z, $y, $blockId, $packed & 0x0f, $packed >> 4];
                        }

                        if($count > 0){
                                $r = $this->records[0];
                                $this->x = $r[0];
                                $this->z = $r[1];
                                $this->y = $r[2];
                                $this->blockId = $r[3];
                                $this->blockData = $r[4];
                                $this->flags = $r[5];
                        }

                        return;
                }

                if($s->needsVarint()){
                        $this->getBlockCoords($this->x, $this->y, $this->z);
                        $this->blockId = $this->getUnsignedVarInt();
                        $packed = $this->getUnsignedVarInt();
                        $this->blockData = $packed & 0x0f;
                        $this->flags = $packed >> 4;

                        return;
                }

                $this->x = $this->getInt();
                $this->z = $this->getInt();
                $this->y = $this->getByte();
                $this->blockId = $this->getByte();
                $packed = $this->getByte();
                $this->blockData = $packed & 0x0f;
                $this->flags = $packed >> 4;
        }

        public function encode(){
                $this->reset();
                $s = $this->serializer();

                if($s->needsCount()){
                        $records = $this->records;
                        if($records === null){
                                $records = [[$this->x, $this->z, $this->y, $this->blockId, $this->blockData, $this->flags]];
                        }

                        $this->putInt(count($records));
                        foreach($records as $r){
                                $this->putInt($r[0]);
                                $this->putInt($r[1]);
                                $this->putByte($r[2]);
                                $this->putByte($r[3]);
                                $this->putByte(($r[5] << 4) | $r[4]);
                        }

                        return;
                }

                if($s->needsVarint()){
                        $this->putBlockCoords($this->x, $this->y, $this->z);
                        $this->putUnsignedVarInt($this->blockId);
                        $this->putUnsignedVarInt(($this->flags << 4) | $this->blockData);

                        return;
                }

                $this->putInt($this->x);
                $this->putInt($this->z);
                $this->putByte($this->y);
                $this->putByte($this->blockId);
                $this->putByte(($this->flags << 4) | $this->blockData);
        }

}
