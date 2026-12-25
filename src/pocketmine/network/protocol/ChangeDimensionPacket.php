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
 * @author iTX Technologies
 * @link https://itxtech.org
 *
 *
*/

namespace pocketmine\network\protocol;

use pocketmine\network\ProtocolInfo;

class ChangeDimensionPacket extends DataPacket{
	const NETWORK_ID = Info::CHANGE_DIMENSION_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0xc1,
		ProtocolInfo::V16 => 0x3c,
		ProtocolInfo::V100 => 0x3e,
		ProtocolInfo::V110 => 0x3d];

	public $dimension;

	/**
	 * Target position.
	 *
	 * Only sent by protocols with ProtocolInfo::CAP_DIMENSION_POS; ignored on 0.14.
	 */
	public $x = 0.0;
	public $y = 0.0;
	public $z = 0.0;

	public function decode(){

	}

	public function encode(){
		$this->reset();

		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			// 0.16: varint dimension, LFloat position, trailing bool
			$this->putVarInt($this->dimension);
			$this->putLFloat($this->x);
			$this->putLFloat($this->y);
			$this->putLFloat($this->z);
			$this->putBool(false);

			return;
		}

		$this->putByte($this->dimension);

		// 0.15 only
		$this->serializer()->putDimensionPosition($this->x, $this->y, $this->z);

		$this->putByte(0);
	}

}
