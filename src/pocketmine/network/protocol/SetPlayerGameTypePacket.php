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
class SetPlayerGameTypePacket extends DataPacket {

	const NETWORK_ID = Info::SET_PLAYER_GAMETYPE_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0xc2,
		ProtocolInfo::V16 => 0x3d,
		ProtocolInfo::V100 => 0x3f,
		ProtocolInfo::V110 => 0x3e];

	public $gamemode;

	public function decode() {
		$this->gamemode = $this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE) ? $this->getVarInt() : $this->getInt();
	}

	public function encode() {
		$this->reset();
		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			$this->putVarInt($this->gamemode);
		}else{
			$this->putInt($this->gamemode);
		}
	}
}
