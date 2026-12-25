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
 * Creative-mode pick block (1.0 only, client to server).
 *
 * The engine keeps the 0.15 pick-block flow, so this is accepted and
 * ignored by Player; the class is pooled for plugins that want it.
 */
class BlockPickRequestPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V100_BLOCK_PICK_REQUEST_PACKET;

	/** @var int[] wire id on newer protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V110 => 0x22];

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V100, ProtocolInfo::V110];

	public $x;
	public $y;
	public $z;

	/** @var int */
	public $unknown = 0;

	public function decode(){
		$this->getBlockCoords($this->x, $this->y, $this->z);
		$this->unknown = $this->getByte();
	}

	public function encode(){
		$this->reset();
		$this->putBlockCoords($this->x, $this->y, $this->z);
		$this->putByte($this->unknown);
	}
}
