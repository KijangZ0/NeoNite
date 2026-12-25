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
 * Command execution from the client UI (0.16 and newer).
 *
 * The 0.16 client sends the command name plus its typed arguments here
 * instead of as a chat line.
 */
class CommandStepPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V16_COMMAND_STEP_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V100 => 0x4f,
		ProtocolInfo::V110 => 0x4f];

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V16, ProtocolInfo::V100, ProtocolInfo::V110];

	/** @var string */
	public $command;
	/** @var string */
	public $overload;
	/** @var int */
	public $uvarint1;
	/** @var int */
	public $uvarint2;
	/** @var bool */
	public $isInput;
	/** @var int */
	public $uvarint64;
	/** @var array|null JSON-decoded command arguments */
	public $args;
	/** @var string */
	public $string4;

	public function decode(){
		$this->command = $this->getString();
		$this->overload = $this->getString();
		$this->uvarint1 = $this->getUnsignedVarInt();
		$this->uvarint2 = $this->getUnsignedVarInt();
		$this->isInput = (bool) $this->getByte();
		$this->uvarint64 = $this->getUnsignedVarInt(); //TODO: varint64
		$this->args = json_decode($this->getString());
		$this->string4 = $this->getString();
		while(!$this->feof()){
			$this->getByte(); //the client appends a few trailing bytes
		}
	}

	public function encode(){

	}
}
