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
class TextPacket extends DataPacket{
        const NETWORK_ID = Info::TEXT_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0x93,
                ProtocolInfo::V16 => 0x0a,
                ProtocolInfo::V100 => 0x0a,
                ProtocolInfo::V110 => 0x09];

        const TYPE_RAW = 0;
        const TYPE_CHAT = 1;
        const TYPE_TRANSLATION = 2;
        const TYPE_POPUP = 3;
        const TYPE_TIP = 4;
        const TYPE_SYSTEM = 5;
        const TYPE_WHISPER = 6;

        public $type;
        public $source;
        public $message;
        public $parameters = [];

        public function decode(){
                $this->type = $this->getByte();
                switch($this->type){
                        case self::TYPE_POPUP:
                        case self::TYPE_CHAT:
                        case self::TYPE_WHISPER: //1.0 added the type; same shape as CHAT
                                $this->source = $this->getString();
                        case self::TYPE_RAW:
                        case self::TYPE_TIP:
                        case self::TYPE_SYSTEM:
                                $this->message = $this->getString();
                                break;

                        case self::TYPE_TRANSLATION:
                                $this->message = $this->getString();
                                $count = $this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE) ? $this->getUnsignedVarInt() : $this->getByte();
                                for($i = 0; $i < $count; ++$i){
                                        $this->parameters[] = $this->getString();
                                }
                }
        }

        public function encode(){
                $this->reset();
                $this->putByte($this->type);
                switch($this->type){
                        case self::TYPE_POPUP:
                        case self::TYPE_CHAT:
                        case self::TYPE_WHISPER: //1.0 added the type; same shape as CHAT
                                $this->putString($this->source);
                        case self::TYPE_RAW:
                        case self::TYPE_TIP:
                        case self::TYPE_SYSTEM:
                                $this->putString($this->message);
                                break;

                        case self::TYPE_TRANSLATION:
                                $this->putString($this->message);
                                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                                        $this->putUnsignedVarInt(count($this->parameters));
                                }else{
                                        $this->putByte(count($this->parameters));
                                }
                                foreach($this->parameters as $p){
                                        $this->putString($p);
                                }
                }
        }

}
