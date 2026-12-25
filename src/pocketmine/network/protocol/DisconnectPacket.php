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
class DisconnectPacket extends DataPacket{
        const NETWORK_ID = Info::DISCONNECT_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0x91];

        public $message;

        /** @var bool 0.16 only */
        public $hideDisconnectionScreen = false;

        public function decode(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->hideDisconnectionScreen = $this->getBool();
                }
                if(!$this->getProtocol()->has(ProtocolInfo::CAP_DISCONNECT_CONDITIONAL)
                                or !$this->hideDisconnectionScreen){
                        $this->message = $this->getString();
                }
        }

        public function encode(){
                $this->reset();
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putBool($this->hideDisconnectionScreen);
                }
                if(!$this->getProtocol()->has(ProtocolInfo::CAP_DISCONNECT_CONDITIONAL)
                                or !$this->hideDisconnectionScreen){
                        // 1.1 omits the reason entirely when the screen is hidden
                        $this->putString($this->message);
                }
        }

}
