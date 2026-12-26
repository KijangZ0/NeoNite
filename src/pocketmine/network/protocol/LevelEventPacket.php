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
class LevelEventPacket extends DataPacket{
        const NETWORK_ID = Info::LEVEL_EVENT_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xa2,
                ProtocolInfo::V16 => 0x1b,
                ProtocolInfo::V100 => 0x1b,
                ProtocolInfo::V110 => 0x1a];

        const EVENT_SOUND_CLICK = 1000;
        const EVENT_SOUND_CLICK_FAIL = 1001;
        const EVENT_SOUND_SHOOT = 1002;
        const EVENT_SOUND_DOOR = 1003;
        const EVENT_SOUND_FIZZ = 1004;
        const EVENT_SOUND_TNT = 1005;

        const EVENT_SOUND_GHAST = 1007;
        const EVENT_SOUND_GHAST_SHOOT = 1008;
        const EVENT_SOUND_BLAZE_SHOOT = 1009;

        const EVENT_SOUND_DOOR_BUMP = 1010;
        const EVENT_SOUND_DOOR_CRASH = 1012;

        const EVENT_SOUND_BAT_FLY = 1015;
        const EVENT_SOUND_ZOMBIE_INFECT = 1016;
        const EVENT_SOUND_ZOMBIE_HEAL = 1017;
        const EVENT_SOUND_ENDERMAN_TELEPORT = 1018;

        const EVENT_SOUND_ANVIL_BREAK = 1020; //This sound is played on the anvil's final use, NOT when the block is broken.
        const EVENT_SOUND_ANVIL_USE = 1021;
        const EVENT_SOUND_ANVIL_FALL = 1022;

        const EVENT_SOUND_DROP_ITEM = 1030;
        const EVENT_SOUND_THROW_PROJECTILE = 1031;

        const EVENT_SOUND_ITEMFRAME_ADD_ITEM = 1040;
        const EVENT_SOUND_ITEMFRAME_PLACE = 1041;
        //1042 is item frame, but cannot tell exactly what.
        const EVENT_SOUND_ITEMFRAME_DROP_ITEM = 1043;
        const EVENT_SOUND_ITEMFRAME_ROTATE_ITEM = 1044;

        //1050 sounds a lot like skeleton walking but different. TODO: find out exactly what it is.
        const EVENT_SOUND_EXP_PICKUP = 1051;
        const EVENT_SOUND_BLOCK_PLACE = 1052;

        const EVENT_SOUND_BUTTON_CLICK = 3500;

        const EVENT_PARTICLE_SHOOT = 2000;
        const EVENT_PARTICLE_DESTROY = 2001;
        const EVENT_PARTICLE_SPLASH = 2002; //This is actually the splash potion sound with particles
        const EVENT_PARTICLE_EYE_DESPAWN = 2003;
        const EVENT_PARTICLE_SPAWN = 2004;

        const EVENT_START_RAIN = 3001;
        const EVENT_START_THUNDER = 3002;
        const EVENT_STOP_RAIN = 3003;
        const EVENT_STOP_THUNDER = 3004;

        const EVENT_SOUND_EXPLODE = 3501;
        /* 3502-3509 are splash SOUNDS with particles. Probably for cauldrons. */
        const EVENT_SOUND_SPELL = 3504;
        const EVENT_SOUND_SPLASH = 3506;
        const EVENT_SOUND_GRAY_SPLASH = 3507;//TODO: fix name

        const EVENT_PARTICLE_PUNCH_BLOCK = 2014; //1.1

        const EVENT_BLOCK_START_BREAK = 3600; //1.1
        const EVENT_BLOCK_STOP_BREAK = 3601; //1.1

        const EVENT_SET_DATA = 4000;

        const EVENT_PLAYERS_SLEEPING = 9800;

        const EVENT_ADD_PARTICLE_MASK = 0x4000;

        public $evid;
        public $x;
        public $y;
        public $z;
        public $data;

        /**
         * Engine (0.14-0.16) particle id => 1.0/1.1 particle id, for the
         * ids the engine actually uses (GenericParticle and friends).
         *
         * 1.0 inserted BLOCK_FORCE_FIELD(3), EVAPORATION(6), RISING_RED_DUST(11),
         * HUGE_EXPLODE_SEED(15), SUSPENDED_TOWN(19), SPLASH(21) and
         * FALLING_DUST(25), so every id after the insertion point moved.
         * LARGE_EXPLODE has no 1.0 class (src107); the huge-explosion family
         * is the closest visual, so it maps to HUGE_EXPLODE_SEED while
         * HUGE_EXPLODE itself keeps its name twin. WHITE_SMOKE maps to
         * EVAPORATION (WhiteSmokeParticle -> TYPE_EVAPORATION in src107);
         * TOWN_AURA, WATER_SPLASH and DUST follow the same name move via the
         * src107 aliases (TYPE_TOWN_AURA = TYPE_SUSPENDED_TOWN, etc.).
         *
         * @var int[]
         */
        private static $particleIds100 = [
                1 => 1,   //TYPE_BUBBLE
                2 => 2,   //TYPE_CRITICAL
                3 => 4,   //TYPE_SMOKE
                4 => 5,   //TYPE_EXPLODE
                5 => 6,   //TYPE_WHITE_SMOKE -> TYPE_EVAPORATION
                6 => 7,   //TYPE_FLAME
                7 => 8,   //TYPE_LAVA
                8 => 9,   //TYPE_LARGE_SMOKE
                9 => 10,  //TYPE_REDSTONE
                10 => 12, //TYPE_ITEM_BREAK
                11 => 13, //TYPE_SNOWBALL_POOF
                12 => 15, //TYPE_LARGE_EXPLODE -> TYPE_HUGE_EXPLODE_SEED
                13 => 14, //TYPE_HUGE_EXPLODE
                14 => 16, //TYPE_MOB_FLAME
                15 => 17, //TYPE_HEART
                16 => 18, //TYPE_TERRAIN
                17 => 19, //TYPE_TOWN_AURA -> TYPE_SUSPENDED_TOWN
                18 => 20, //TYPE_PORTAL
                19 => 21, //TYPE_WATER_SPLASH -> TYPE_SPLASH
                20 => 22, //TYPE_WATER_WAKE
                21 => 23, //TYPE_DRIP_WATER
                22 => 24, //TYPE_DRIP_LAVA
                23 => 25, //TYPE_DUST -> TYPE_FALLING_DUST
                24 => 26, //TYPE_MOB_SPELL
                25 => 27, //TYPE_MOB_SPELL_AMBIENT
                26 => 28, //TYPE_MOB_SPELL_INSTANTANEOUS
                27 => 29, //TYPE_INK
                28 => 30, //TYPE_SLIME
                29 => 31, //TYPE_RAIN_SPLASH
                30 => 32, //TYPE_VILLAGER_ANGRY
                31 => 33, //TYPE_VILLAGER_HAPPY
                32 => 34  //TYPE_ENCHANTMENT_TABLE
        ];

        public function isAvailableFor(\pocketmine\network\Protocol $protocol){
                if(!parent::isAvailableFor($protocol)){
                        return false;
                }

                $evid = (int) $this->evid;

                // 1.1 block-breaking feedback and punch particles exist only on 1.1.
                if($evid === self::EVENT_PARTICLE_PUNCH_BLOCK
                        or $evid === self::EVENT_BLOCK_START_BREAK
                        or $evid === self::EVENT_BLOCK_STOP_BREAK){
                        return $protocol->has(ProtocolInfo::CAP_BLOCK_BREAK_EVENTS);
                }

                if($protocol->has(ProtocolInfo::CAP_SOUND_RENUMBERED)){
                        // Events removed or renamed away in the 1.0 table. The spell
                        // sound keeps its slot through the 3508 remap in getWireEvid,
                        // and BlockPlaceSound is handled through its own level sound
                        // equivalent; a stale 0.15 id would trigger an unrelated sound
                        // (3504 is potion fill on 1.0/1.1).
                        switch($evid){
                                case self::EVENT_SOUND_BAT_FLY:
                                case self::EVENT_SOUND_ZOMBIE_INFECT:
                                case self::EVENT_SOUND_ZOMBIE_HEAL:
                                case self::EVENT_SOUND_THROW_PROJECTILE:
                                case self::EVENT_SOUND_BLOCK_PLACE:
                                        return false;
                        }
                }

                return true;
        }

        public function decode(){

        }

        /**
         * Event id on the bound wire. 1.0/1.1 renumbered part of the 0.15
         * LevelEvent table (sound ids) and the whole particle id table, so
         * the canonical engine ids are translated here.
         *
         * @return int
         */
        private function getWireEvid(){
                $evid = (int) $this->evid;
                $protocol = $this->getProtocol();

                if($protocol->has(ProtocolInfo::CAP_SOUND_RENUMBERED)){
                        if($evid === self::EVENT_SOUND_ITEMFRAME_PLACE){
                                return 1042; //1.0/1.1 EVENT_SOUND_ITEMFRAME_PLACE; 1041 is remove
                        }
                        if($evid === self::EVENT_SOUND_SPELL){
                                //3504 is cauldron potion fill on the 1.0/1.1 table; the
                                //dye-water spell sound moved to 3508 (CAULDRON_ADD_DYE).
                                return 3508;
                        }
                }

                if($protocol->has(ProtocolInfo::CAP_PARTICLE_RENUMBERED) and ($evid & self::EVENT_ADD_PARTICLE_MASK) !== 0){
                        $particle = $evid & 0xFFF;
                        if(isset(self::$particleIds100[$particle])){
                                return self::EVENT_ADD_PARTICLE_MASK | self::$particleIds100[$particle];
                        }
                }

                return $evid;
        }

        public function encode(){
                $this->reset();
                $evid = $this->getWireEvid();

                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putVarInt($evid);
                        $this->putLFloat($this->x);
                        $this->putLFloat($this->y);
                        $this->putLFloat($this->z);
                        $this->putVarInt($this->toInt32($this->data));

                        return;
                }

                $this->putShort($evid);
                $this->putFloat($this->x);
                $this->putFloat($this->y);
                $this->putFloat($this->z);
                $this->putInt($this->data);
        }

        /**
         * The varint wire carries data as a signed (zigzag) varint32.
         *
         * Particle colors arrive as 0xAARRGGBB, which stays above 2^31-1 on
         * 64-bit PHP; zigzagging that raw value emits a fifth varint byte with
         * bits past the 32nd, which 1.0/1.1 clients reject or truncate, so the
         * decoded color channels shift and e.g. a splash potion renders its
         * droplets in wrong "firework" colors. The reference servers were
         * written for 32-bit PHP, where (255 << 24 | rgb) overflowed to a
         * negative int automatically; replicate that wrap here.
         *
         * @param int $v
         *
         * @return int the value as a signed int32
         */
        private function toInt32($v){
                return unpack("l", pack("l", (int) $v))[1];
        }

}
