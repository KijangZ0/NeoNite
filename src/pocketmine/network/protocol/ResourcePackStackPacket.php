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

namespace pocketmine\network\protocol;

use pocketmine\network\ProtocolInfo;


/**
 * Final step of the resource pack handshake (1.0 and newer).
 *
 * Sent in reply to the client's HAVE_ALL_PACKS response. With no packs
 * configured both stacks stay empty and mustAccept is false; the client
 * answers with ResourcePackClientResponse STATUS_V100_COMPLETED, after
 * which the world data may begin. 1.1 counts the stack entries with
 * uvarints instead of LShorts (CAP_PACK_UVARINT).
 */
class ResourcePackStackPacket extends DataPacket{
        const NETWORK_ID = ProtocolInfo::V100_RESOURCE_PACK_STACK_PACKET;

        /** @var int[] wire id on newer protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V110 => 0x07];

        /** @var int[] wire protocols this packet exists on */
        const WIRE = [ProtocolInfo::V100, ProtocolInfo::V110];

        /** @var bool force the client to apply the stack */
        public $mustAccept = false;

        /** @var string[][] behaviour pack stack, [[packId, version], ...] */
        public $behaviourPackStack = [];

        /** @var string[][] resource pack stack, [[packId, version], ...] */
        public $resourcePackStack = [];

        public function decode(){
                $this->mustAccept = $this->getBool();
                $uvarint = $this->getProtocol()->has(ProtocolInfo::CAP_PACK_UVARINT);
                $count = $uvarint ? $this->getUnsignedVarInt() : $this->getLShort();
                while($count-- > 0){
                        $this->behaviourPackStack[] = [$this->getString(), $this->getString()];
                }
                $count = $uvarint ? $this->getUnsignedVarInt() : $this->getLShort();
                while($count-- > 0){
                        $this->resourcePackStack[] = [$this->getString(), $this->getString()];
                }
        }

        public function encode(){
                $this->reset();
                $this->putBool($this->mustAccept);
                if($this->getProtocol()->has(ProtocolInfo::CAP_PACK_UVARINT)){
                        // 1.1 counts its stack entries with uvarints
                        $this->putUnsignedVarInt(count($this->behaviourPackStack));
                }else{
                        $this->putLShort(count($this->behaviourPackStack));
                }
                foreach($this->behaviourPackStack as $entry){
                        $this->putString($entry[0]);
                        $this->putString($entry[1]);
                }
                if($this->getProtocol()->has(ProtocolInfo::CAP_PACK_UVARINT)){
                        $this->putUnsignedVarInt(count($this->resourcePackStack));
                }else{
                        $this->putLShort(count($this->resourcePackStack));
                }
                foreach($this->resourcePackStack as $entry){
                        $this->putString($entry[0]);
                        $this->putString($entry[1]);
                }
        }
}
