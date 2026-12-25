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
class RemoveBlockPacket extends DataPacket{
	const NETWORK_ID = Info::REMOVE_BLOCK_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0x9e,
		ProtocolInfo::V16 => 0x16,
		ProtocolInfo::V100 => 0x16,
		ProtocolInfo::V110 => 0x15];

	public $eid;
	public $x;
	public $y;
	public $z;

	public function decode(){
		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			$this->eid = 0;
			$this->getBlockCoords($this->x, $this->y, $this->z);

			return;
		}

		$this->eid = $this->getLong();
		$this->x = $this->getInt();
		$this->z = $this->getInt();
		$this->y = $this->getByte();
	}

	public function encode(){

	}

}
