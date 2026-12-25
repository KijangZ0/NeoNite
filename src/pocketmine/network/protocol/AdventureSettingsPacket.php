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
class AdventureSettingsPacket extends DataPacket{
        const NETWORK_ID = Info::ADVENTURE_SETTINGS_PACKET;

        const PERMISSION_NORMAL = 0;
        const PERMISSION_OPERATOR = 1;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xbc,
                ProtocolInfo::V16 => 0x36,
                ProtocolInfo::V100 => 0x38,
                ProtocolInfo::V110 => 0x37];

        public $flags;
        public $userPermission;
        public $globalPermission;

        /**
         * 1.0 added an eighth bit (0x100) to the flags uvarint: world builder.
         * It is folded through untouched so a re-encode round-trips.
         *
         * @var bool
         */
        public $worldBuilder = false;

        /**
         * 1.1 added a tenth bit (0x400): chat muted. Folded through the same
         * way as the world-builder bit.
         *
         * @var bool
         */
        public $muted = false;

        public function decode(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->flags = $this->getUnsignedVarInt();
                        $this->userPermission = $this->getUnsignedVarInt();
                        $this->globalPermission = 0;
                        $this->worldBuilder = ($this->flags & (1 << 8)) !== 0;
                        $this->muted = ($this->flags & (1 << 10)) !== 0;

                        return;
                }

                $this->flags = $this->getInt();
                $this->userPermission = $this->getInt();
                $this->globalPermission = $this->getInt();
        }

        public function encode(){
                $this->reset();

                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        // 0.15 -> 0.16 flag bits. The low four (world immutable, no
                        // pvp/pvm/mve) kept their numbers; autojump moved 0x40 -> 0x20,
                        // allowflight 0x80 -> 0x40 and spectator/noclip 0x100 -> 0x80.
                        // 0.15's 0x20 (show nametags) has no 0.16 bit: nametags are
                        // controlled through entity metadata there.
                        $flags = $this->flags & 0x0f;
                        if(($this->flags & 0x40) !== 0) $flags |= 0x20; //autoJump
                        if(($this->flags & 0x80) !== 0) $flags |= 0x40; //allowFlight
                        if(($this->flags & 0x100) !== 0) $flags |= 0x80; //noClip
                        if($this->worldBuilder) $flags |= (1 << 8); //1.0: worldBuilder
                        if($this->muted) $flags |= (1 << 10); //1.1: muted

                        $this->putUnsignedVarInt($flags);
                        $this->putUnsignedVarInt($this->userPermission);

                        return;
                }

                $this->putInt($this->flags);
                $this->putInt($this->userPermission);
                $this->putInt($this->globalPermission);
        }

}
