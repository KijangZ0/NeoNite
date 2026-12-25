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
 * Encryption handshake offer (1.0 and newer).
 *
 * The engine never enables encryption, so this packet is pooled for
 * completeness and plugin use only: sending it requires a working
 * wrapper key exchange, which this build does not perform.
 */
class ServerToClientHandshakePacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V100_SERVER_TO_CLIENT_HANDSHAKE_PACKET;

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V100, ProtocolInfo::V110];

	/** @var string */
	public $publicKey = "";

	/** @var string */
	public $serverToken = "";

	public function decode(){
		$this->publicKey = $this->getString();
		$this->serverToken = $this->getString();
	}

	public function encode(){
		$this->reset();
		$this->putString($this->publicKey);
		$this->putString($this->serverToken);
	}
}
