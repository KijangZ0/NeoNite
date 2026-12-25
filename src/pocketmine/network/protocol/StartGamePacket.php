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
class StartGamePacket extends DataPacket{
        const NETWORK_ID = Info::START_GAME_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0x95,
                ProtocolInfo::V16 => 0x0c,
                ProtocolInfo::V100 => 0x0c,
                ProtocolInfo::V110 => 0x0b];

        public $seed;
        public $dimension;
        public $generator;
        public $gamemode;
        public $eid;
        public $spawnX;
        public $spawnY;
        public $spawnZ;
        public $x;
        public $y;
        public $z;
        public $unknown;

        /** @var string 1.1 only: trailing premium world template id */
        public $premiumWorldTemplateId = "";

        /** @var int 0.16 only */
        public $difficulty = 1;
        /** @var int 0.16 only: -1 = day cycle free-running */
        public $dayCycleStopTime = -1;
        /** @var float 0.16 only */
        public $rainLevel = 0.0;
        /** @var float 0.16 only */
        public $lightningLevel = 0.0;
        /** @var bool 0.16 only */
        public $commandsEnabled = false;
        /** @var bool 0.16 only */
        public $isTexturePacksRequired = false;
        /** @var string 0.16 only */
        public $worldName = "";

        public function decode(){

        }

        public function encode(){
                $this->reset();

                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        // 0.16 reshaped the packet completely.
                        $this->putEntityId($this->eid); //EntityUniqueID
                        $this->putEntityId($this->eid); //EntityRuntimeID
                        if($this->getProtocol()->has(ProtocolInfo::CAP_PLAYER_GAMEMODE)){
                                // 1.1 moved the player gamemode up behind the entity ids;
                                // the world gamemode keeps its 0.16 place below.
                                $this->putVarInt($this->gamemode);
                        }
                        $this->putLFloat($this->x);
                        $this->putLFloat($this->y);
                        $this->putLFloat($this->z);
                        $this->putLFloat(0); //yaw?
                        $this->putLFloat(0); //pitch?
                        $this->putVarInt($this->seed);
                        $this->putVarInt($this->dimension);
                        $this->putVarInt($this->generator);
                        $this->putVarInt($this->gamemode);
                        $this->putVarInt($this->difficulty);
                        $this->putBlockCoords($this->spawnX, $this->spawnY, $this->spawnZ);
                        $this->putBool(true); //achievements disabled
                        $this->putVarInt($this->dayCycleStopTime);
                        $this->putBool(false); //edu mode
                        $this->putLFloat($this->rainLevel);
                        $this->putLFloat($this->lightningLevel);
                        $this->putBool($this->commandsEnabled);
                        $this->putBool($this->isTexturePacksRequired);
                        if($this->getProtocol()->has(ProtocolInfo::CAP_GAMERULES)){
                                // 1.1: a gamerule list sits before the level ids, and the
                                // packet grew a premium world template id at the very end
                                $this->putUnsignedVarInt(0); //gamerule count
                        }
                        $this->putString($this->unknown);
                        $this->putString($this->worldName);
                        if($this->getProtocol()->has(ProtocolInfo::CAP_GAMERULES)){
                                $this->putString($this->premiumWorldTemplateId);
                        }

                        return;
                }

                $this->putInt($this->seed);
                $this->putByte($this->dimension);
                $this->putInt($this->generator);
                $this->putInt($this->gamemode);
                $this->putLong($this->eid);
                $this->putInt($this->spawnX);
                $this->putInt($this->spawnY);
                $this->putInt($this->spawnZ);
                $this->putFloat($this->x);
                $this->putFloat($this->y);
                $this->putFloat($this->z);
                $this->putByte(1);
                $this->putByte(1);
                $this->putByte(0);
                $this->putString($this->unknown);
        }

}
