<?php

/*
 *
 *  _____   _____   __   _   _   _____  __    __  _____
 * /  ___| | ____| |  \ | | | | /  ___/ \ \  / / /  ___/
 * | |     | |__   |   \| | | | | |___   \ \/ /  | |___
 * | |  _  |  __|  | |\   | | | \___  \   \  /   \___  \
 * | |_| | | |___  | | \  | | |  ___| |   / /     ___| |
 * \_____/ |_____| |_|  \_| |_| /_____/  /_/     /_____/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author iTX Technologies
 * @link https://itxtech.org
 *
 */

namespace pocketmine\level\sound;

use pocketmine\math\Vector3;
use pocketmine\network\ProtocolInfo;
use pocketmine\network\protocol\LevelEventPacket;
use pocketmine\network\protocol\LevelSoundEventPacket;

class ZombieInfectSound extends GenericSound{
	public function __construct(Vector3 $pos, $pitch = 0){
		parent::__construct($pos, LevelEventPacket::EVENT_SOUND_ZOMBIE_INFECT, $pitch);
	}

	public function encode(){
		// 0.14-0.16 know the legacy 1016 infect event; 1.0/1.1 dropped it
		// from the renumbered table and carry the villager-turning groan
		// through the LevelSoundEvent wire instead.
		$pk = new LevelEventPacket;
		$pk->evid = $this->id;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->data = (int) $this->pitch;
		$pk->protocols = [ProtocolInfo::V14, ProtocolInfo::V15, ProtocolInfo::V16];

		$ls = new LevelSoundEventPacket();
		$ls->sound = LevelSoundEventPacket::SOUND_DEATH_TO_ZOMBIE;
		$ls->x = $this->x;
		$ls->y = $this->y;
		$ls->z = $this->z;
		$ls->extraData = -1;
		$ls->pitch = 1;
		$ls->protocols = [ProtocolInfo::V100, ProtocolInfo::V110];

		return [$pk, $ls];
	}
}
