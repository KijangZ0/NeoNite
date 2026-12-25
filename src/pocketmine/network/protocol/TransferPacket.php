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
 * Server transfer: kick the client to another address (1.0 and newer).
 */
class TransferPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V100_TRANSFER_PACKET;

	/** @var int[] wire id on newer protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V110 => 0x56];

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V100, ProtocolInfo::V110];

	/** @var string */
	public $address = "";

	/** @var int */
	public $port = 19132;

	public function decode(){
	}

	public function encode(){
		$this->reset();
		$this->putString($this->address);
		$this->putLShort($this->port);
	}
}
