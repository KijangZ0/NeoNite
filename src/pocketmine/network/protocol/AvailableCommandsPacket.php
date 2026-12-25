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
 * Command list for the client UI (0.16 and newer).
 *
 * $commands is the JSON form the 0.16 client expects:
 * {"help":{"versions":[{...}]}}, built by Command::generateCustomCommandData().
 */
class AvailableCommandsPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V16_AVAILABLE_COMMANDS_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V100 => 0x4e,
		ProtocolInfo::V110 => 0x4e];

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V16, ProtocolInfo::V100, ProtocolInfo::V110];

	/** @var string JSON-encoded command data */
	public $commands;

	/** @var string */
	public $unknown = "";

	public function decode(){

	}

	public function encode(){
		$this->reset();
		$this->putString($this->commands);
		$this->putString($this->unknown);
	}
}
