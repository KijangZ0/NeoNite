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
 * Fall damage notice. 1.0's PlayerFallPacket grew an entity id and a bool
 * and was renamed; the engine tracks fall damage itself, so the packet is
 * decoded and accepted, matching the 1.0 behaviour.
 */
class EntityFallPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V110_ENTITY_FALL_PACKET;

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V110];

	/** @var int */
	public $entityRuntimeId;

	/** @var float */
	public $fallDistance = 0.0;

	/** @var bool */
	public $unknownBool = false;

	public function decode(){
		$this->entityRuntimeId = $this->getEntityId();
		$this->fallDistance = $this->getLFloat();
		$this->unknownBool = $this->getBool();
	}

	public function encode(){
		$this->reset();
		$this->putEntityId($this->entityRuntimeId);
		$this->putLFloat($this->fallDistance);
		$this->putBool($this->unknownBool);
	}
}
