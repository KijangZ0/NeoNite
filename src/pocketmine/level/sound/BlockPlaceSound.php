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

use pocketmine\block\Block;
use pocketmine\network\ProtocolInfo;
use pocketmine\network\protocol\LevelEventPacket;
use pocketmine\network\protocol\LevelSoundEventPacket;
 
class BlockPlaceSound extends GenericSound{
	
	protected $data;
	
	public function __construct(Block $b){
		parent::__construct($b, LevelEventPacket::EVENT_SOUND_BLOCK_PLACE);
		$this->data = $b->getId();
	}
	
	public function encode(){
		// 0.14-0.16 still understand the legacy LevelEvent 1052; 1.0/1.1 hide
		// it in LevelEventPacket::isAvailableFor() because that id is gone there.
		$pk = new LevelEventPacket;
		$pk->evid = $this->id;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->data = $this->data;

		// 1.1 plays block placement through LevelSoundEventPacket. 1.0 upstream
		// disables it (no tested SOUND_PLACE on the 1.0 client), so gate to V110.
		$ls = new LevelSoundEventPacket();
		$ls->sound = LevelSoundEventPacket::SOUND_PLACE;
		$ls->x = $this->x;
		$ls->y = $this->y;
		$ls->z = $this->z;
		$ls->extraData = $this->data;
		$ls->pitch = 1;
		$ls->protocols = [ProtocolInfo::V110];

		return [$pk, $ls];
	}
}