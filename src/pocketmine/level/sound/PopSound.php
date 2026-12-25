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

namespace pocketmine\level\sound;

use pocketmine\math\Vector3;
use pocketmine\network\ProtocolInfo;
use pocketmine\network\protocol\LevelEventPacket;

class PopSound extends GenericSound{
	public function __construct(Vector3 $pos, $pitch = 0){
		parent::__construct($pos, LevelEventPacket::EVENT_SOUND_CLICK_FAIL, $pitch);
	}

	public function encode(){
		// 0.14-0.16 used click-fail for the pop; 1.0/1.1 moved POP to 1030.
		$legacy = new LevelEventPacket();
		$legacy->evid = LevelEventPacket::EVENT_SOUND_CLICK_FAIL;
		$legacy->x = $this->x;
		$legacy->y = $this->y;
		$legacy->z = $this->z;
		$legacy->data = (int) $this->pitch;
		$legacy->protocols = [ProtocolInfo::V14, ProtocolInfo::V15, ProtocolInfo::V16];

		$modern = new LevelEventPacket();
		$modern->evid = 1030; //EVENT_SOUND_POP on 1.0/1.1
		$modern->x = $this->x;
		$modern->y = $this->y;
		$modern->z = $this->z;
		$modern->data = (int) $this->pitch;
		$modern->protocols = [ProtocolInfo::V100, ProtocolInfo::V110];

		return [$legacy, $modern];
	}
}
