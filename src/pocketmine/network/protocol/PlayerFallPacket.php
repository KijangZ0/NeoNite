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
 * Client-side fall distance report (1.0 only, client to server).
 *
 * The engine computes fall damage itself; this arrives informational and
 * is ignored, like the reference server does.
 */
class PlayerFallPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V100_PLAYER_FALL_PACKET;

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V100];

	/** @var float */
	public $fallDistance = 0.0;

	public function decode(){
		$this->fallDistance = $this->getLFloat();
	}

	public function encode(){
		$this->reset();
		$this->putLFloat($this->fallDistance);
	}
}
