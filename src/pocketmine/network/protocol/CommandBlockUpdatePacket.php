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
 * Command block edits (1.0 only, client to server).
 *
 * The engine has no command blocks, so this is pooled for plugins. The
 * block position uses the 1.0 block-coords shape (CAP_POS_VARINT), like
 * every other positioned packet on this wire.
 */
class CommandBlockUpdatePacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V100_COMMAND_BLOCK_UPDATE_PACKET;

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V100, ProtocolInfo::V110];

	/** @var bool */
	public $isBlock = false;

	public $x;
	public $y;
	public $z;

	/** @var int */
	public $commandBlockMode = 0;

	/** @var bool */
	public $isRedstoneMode = false;

	/** @var bool */
	public $isConditional = false;

	/** @var int minecart entity id when not a block */
	public $minecartEid;

	/** @var string */
	public $command = "";

	/** @var string */
	public $lastOutput = "";

	/** @var string */
	public $name = "";

	/** @var bool */
	public $shouldTrackOutput = false;

	public function decode(){
		$this->isBlock = $this->getBool();
		if($this->isBlock){
			$this->getBlockCoords($this->x, $this->y, $this->z);
			$this->commandBlockMode = $this->getUnsignedVarInt();
			$this->isRedstoneMode = $this->getBool();
			$this->isConditional = $this->getBool();
		}else{
			$this->minecartEid = $this->getEntityId();
		}
		$this->command = $this->getString();
		$this->lastOutput = $this->getString();
		$this->name = $this->getString();
		$this->shouldTrackOutput = $this->getBool();
	}

	public function encode(){
		$this->reset();
		$this->putBool($this->isBlock);
		if($this->isBlock){
			$this->putBlockCoords($this->x, $this->y, $this->z);
			$this->putUnsignedVarInt($this->commandBlockMode);
			$this->putBool($this->isRedstoneMode);
			$this->putBool($this->isConditional);
		}else{
			$this->putEntityId($this->minecartEid);
		}
		$this->putString($this->command);
		$this->putString($this->lastOutput);
		$this->putString($this->name);
		$this->putBool($this->shouldTrackOutput);
	}
}
