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
use pocketmine\network\protocol\LevelSoundEventPacket;

class BowShootSound extends GenericSound{
	public function __construct(Vector3 $pos, $pitch = 0){
		parent::__construct($pos, LevelEventPacket::EVENT_SOUND_SHOOT, $pitch);
	}

	public function encode(){
		// Same split as LaunchSound, except 1.0/1.1 hear the dedicated bow
		// "twang" (SOUND_BOW) instead of the generic throw sound.
		$pk = new LevelEventPacket;
		$pk->evid = $this->id;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->data = (int) $this->pitch;
		$pk->protocols = [ProtocolInfo::V14, ProtocolInfo::V15, ProtocolInfo::V16];

		$ls = new LevelSoundEventPacket();
		$ls->sound = LevelSoundEventPacket::SOUND_BOW;
		$ls->x = $this->x;
		$ls->y = $this->y;
		$ls->z = $this->z;
		$ls->extraData = -1;
		$ls->pitch = 1;
		$ls->protocols = [ProtocolInfo::V100, ProtocolInfo::V110];

		return [$pk, $ls];
	}
}
