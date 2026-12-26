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

use pocketmine\math\Vector3;
use pocketmine\network\ProtocolInfo;
use pocketmine\network\protocol\LevelEventPacket;
use pocketmine\network\protocol\LevelSoundEventPacket;

class LaunchSound extends GenericSound{
        public function __construct(Vector3 $pos, $pitch = 0){
                parent::__construct($pos, LevelEventPacket::EVENT_SOUND_SHOOT, $pitch);
        }

        public function encode(){
                // 0.14-0.16 play the legacy shoot event; 1.0/1.1 removed it
                // from their renumbered sound table (nothing plays there) and
                // hear projectile launches through the LevelSoundEvent wire:
                // SOUND_THROW is the snowball/egg/pearl/bottle "whoosh".
                $pk = new LevelEventPacket;
                $pk->evid = $this->id;
                $pk->x = $this->x;
                $pk->y = $this->y;
                $pk->z = $this->z;
                $pk->data = (int) $this->pitch;
                $pk->protocols = [ProtocolInfo::V14, ProtocolInfo::V15, ProtocolInfo::V16];

                $ls = new LevelSoundEventPacket();
                $ls->sound = LevelSoundEventPacket::SOUND_THROW;
                $ls->x = $this->x;
                $ls->y = $this->y;
                $ls->z = $this->z;
                $ls->extraData = -1;
                $ls->pitch = 1;
                $ls->protocols = [ProtocolInfo::V100, ProtocolInfo::V110];

                return [$pk, $ls];
        }
}
