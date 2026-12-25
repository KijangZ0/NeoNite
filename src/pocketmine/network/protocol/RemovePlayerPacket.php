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
 * 0.14 only: removes a player entity by runtime id and UUID. 0.15 replaced
 * this packet with RemoveEntityPacket, but 0.14 clients still need it when a
 * player leaves (see Human::despawnFrom()).
 */
class RemovePlayerPacket extends DataPacket{
	const NETWORK_ID = 0x97;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0x97];

	/** 0.14-only packet; keep it out of the 0.15/0.16 pools. */
	const WIRE = [ProtocolInfo::V14];

	public $eid;
	public $clientId;

	public function decode(){

	}

	public function encode(){
		$this->reset();
		$this->putLong($this->eid);
		$this->putUUID($this->clientId);
	}

}
