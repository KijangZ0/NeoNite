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

use pocketmine\item\Item;
use pocketmine\network\ProtocolInfo;

/**
 * Creative inventory action (0.16 and 1.0).
 *
 * A 0.16 client sends this when it takes an item out of the creative menu;
 * 1.0 appended two more varints behind the slot.
 */
class InventoryActionPacket extends DataPacket{
        const NETWORK_ID = ProtocolInfo::V16_INVENTORY_ACTION_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V100 => 0x30,
		ProtocolInfo::V110 => 0x2f];

        /** @var int[] wire protocols this packet exists on */
        const WIRE = [ProtocolInfo::V16, ProtocolInfo::V100, ProtocolInfo::V110];

        /** @var int */
        public $unknown = 0;

        /** @var Item */
        public $item;

        /**
         * Two extra varints the 1.0 client appends (CAP_INV_ACTION_EXTRA).
         * Meaning unknown; kept so a re-encode round-trips.
         *
         * @var int
         */
        public $varint1 = 0;

        /** @var int */
        public $varint2 = 0;

        public function decode(){
                $this->unknown = $this->getUnsignedVarInt();
                $this->item = $this->getSlot();
                if($this->getProtocol()->has(ProtocolInfo::CAP_INV_ACTION_EXTRA)){
                        $this->varint1 = $this->getVarInt();
                        $this->varint2 = $this->getVarInt();
                }
        }

        public function encode(){
                $this->reset();
                $this->putUnsignedVarInt($this->unknown);
                $this->putSlot($this->item);
                if($this->getProtocol()->has(ProtocolInfo::CAP_INV_ACTION_EXTRA)){
                        $this->putVarInt($this->varint1);
                        $this->putVarInt($this->varint2);
                }
        }
}
