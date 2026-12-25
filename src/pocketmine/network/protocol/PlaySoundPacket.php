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
 * Play a named sound at a position (1.0 only, server to client).
 *
 * The engine keeps using LevelEventPacket for sounds on every client;
 * this is pooled for plugins. The two floats stay big-endian, exactly
 * like the reference implementation writes them.
 */
class PlaySoundPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V100_PLAY_SOUND_PACKET;

	/** @var int[] wire id on newer protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V110 => 0x57];

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V100, ProtocolInfo::V110];

	/** @var string */
	public $sound = "";

	public $x;
	public $y;
	public $z;

	/** @var float */
	public $volume = 1.0;

	/** @var float */
	public $pitch = 1.0;

	public function decode(){
		$this->sound = $this->getString();
		$this->getBlockCoords($this->x, $this->y, $this->z);
		$this->volume = $this->getFloat();
		$this->pitch = $this->getFloat();
	}

	public function encode(){
		$this->reset();
		$this->putString($this->sound);
		$this->putBlockCoords($this->x, $this->y, $this->z);
		$this->putFloat($this->volume);
		$this->putFloat($this->pitch);
	}
}
