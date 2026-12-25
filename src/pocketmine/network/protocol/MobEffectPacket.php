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
class MobEffectPacket extends DataPacket{
	const NETWORK_ID = Info::MOB_EFFECT_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0xa5,
		ProtocolInfo::V16 => 0x1e,
		ProtocolInfo::V100 => 0x1e,
		ProtocolInfo::V110 => 0x1d];

	const EVENT_ADD = 1;
	const EVENT_MODIFY = 2;
	const EVENT_REMOVE = 3;

	public $eid;
	public $eventId;
	public $effectId;
	public $amplifier;
	public $particles = true;
	public $duration;

	public function decode(){

	}

	public function encode(){
		$this->reset();

		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			$this->putEntityId($this->eid);
			$this->putByte($this->eventId);
			$this->putVarInt($this->effectId);
			$this->putVarInt($this->amplifier);
			$this->putBool($this->particles);
			$this->putVarInt($this->duration);

			return;
		}

		$this->putLong($this->eid);
		$this->putByte($this->eventId);
		$this->putByte($this->effectId);
		$this->putByte($this->amplifier);
		$this->putByte($this->particles ? 1 : 0);
		$this->putInt($this->duration);
	}

}
