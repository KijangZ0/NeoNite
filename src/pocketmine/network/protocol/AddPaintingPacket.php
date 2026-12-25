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
class AddPaintingPacket extends DataPacket{
	const NETWORK_ID = Info::ADD_PAINTING_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0xa0,
		ProtocolInfo::V16 => 0x18,
		ProtocolInfo::V100 => 0x18,
		ProtocolInfo::V110 => 0x17];

	public $eid;
	public $x;
	public $y;
	public $z;
	public $direction;
	public $title;

	public function decode(){

	}

	public function encode(){
		$this->reset();

		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			$this->putEntityId($this->eid); //EntityUniqueID
			$this->putEntityId($this->eid); //EntityRuntimeID
			$this->putBlockCoords($this->x, $this->y, $this->z);
			$this->putVarInt($this->direction);
			$this->putString($this->title);

			return;
		}

		$this->putLong($this->eid);
		$this->putInt($this->x);
		$this->putInt($this->y);
		$this->putInt($this->z);
		$this->putInt($this->direction);
		$this->putString($this->title);
	}

}
