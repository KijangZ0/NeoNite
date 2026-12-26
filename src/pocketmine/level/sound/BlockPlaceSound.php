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

namespace pocketmine\level\sound;

use pocketmine\block\Block;
use pocketmine\network\ProtocolInfo;
use pocketmine\network\protocol\LevelEventPacket;
use pocketmine\network\protocol\LevelSoundEventPacket;

class BlockPlaceSound extends GenericSound{

        protected $data;

        public function __construct(Block $b){
                parent::__construct($b, LevelEventPacket::EVENT_SOUND_BLOCK_PLACE);
                $this->data = $b->getId();
        }

        public function encode(){
                // 0.14/0.15 still play the legacy LevelEvent 1052 block-place sound;
                // restricted to those two wires because 0.16 and up ignore it there.
                $pk = new LevelEventPacket;
                $pk->evid = $this->id;
                $pk->x = $this->x;
                $pk->y = $this->y;
                $pk->z = $this->z;
                $pk->data = $this->data;
                $pk->protocols = [ProtocolInfo::V14, ProtocolInfo::V15];

                // 0.16 moved the place sound onto the LevelSoundEvent wire (its client
                // stopped playing the 1052 event when the new packet appeared), and
                // 1.0/1.1 follow the 1.1.5 reference: SOUND_PLACE with the placed
                // block id as extraData, pitch 1. 0.16 writes a volume scalar where
                // 1.0/1.1 write the extraData, so both fields are filled and the
                // packet's own capability branch picks the right one.
                $ls = new LevelSoundEventPacket();
                $ls->sound = LevelSoundEventPacket::SOUND_PLACE;
                $ls->x = $this->x;
                $ls->y = $this->y;
                $ls->z = $this->z;
                $ls->extraData = $this->data; //block id on 1.0/1.1
                $ls->volume = 1;              //0.16 writes volume instead of extraData
                $ls->pitch = 1;
                $ls->protocols = [ProtocolInfo::V16, ProtocolInfo::V100, ProtocolInfo::V110];

                return [$pk, $ls];
        }
}
