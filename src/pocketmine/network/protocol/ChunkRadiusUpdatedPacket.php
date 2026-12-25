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

/**
 * Renamed from ChunkRadiusUpdatePacket in 0.14; the wire layout is identical,
 * only the packet id changed. The 0.14 name is gone on purpose - one packet,
 * one class.
 */
class ChunkRadiusUpdatedPacket extends DataPacket{
	const NETWORK_ID = Info::CHUNK_RADIUS_UPDATED_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0xc9,
		ProtocolInfo::V16 => 0x44,
		ProtocolInfo::V100 => 0x46,
		ProtocolInfo::V110 => 0x46];

	public $radius;

	public function decode(){

	}

	public function encode(){
		$this->reset();
		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			$this->putVarInt($this->radius);
		}else{
			$this->putInt($this->radius);
		}
	}

}
