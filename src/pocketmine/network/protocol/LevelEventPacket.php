<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|_|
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
class LevelEventPacket extends DataPacket{
	const NETWORK_ID = Info::LEVEL_EVENT_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0xa2,
		ProtocolInfo::V16 => 0x1b,
		ProtocolInfo::V100 => 0x1b,
		ProtocolInfo::V110 => 0x1a];

	const EVENT_SOUND_CLICK = 1000;
	const EVENT_SOUND_CLICK_FAIL = 1001;
	const EVENT_SOUND_SHOOT = 1002;
	const EVENT_SOUND_DOOR = 1003;
	const EVENT_SOUND_FIZZ = 1004;
	const EVENT_SOUND_TNT = 1005;

	const EVENT_SOUND_GHAST = 1007;
	const EVENT_SOUND_GHAST_SHOOT = 1008;
	const EVENT_SOUND_BLAZE_SHOOT = 1009;

	const EVENT_SOUND_DOOR_BUMP = 1010;
	const EVENT_SOUND_DOOR_CRASH = 1012;

	const EVENT_SOUND_BAT_FLY = 1015;
	const EVENT_SOUND_ZOMBIE_INFECT = 1016;
	const EVENT_SOUND_ZOMBIE_HEAL = 1017;
	const EVENT_SOUND_ENDERMAN_TELEPORT = 1018;

	const EVENT_SOUND_ANVIL_BREAK = 1020; //This sound is played on the anvil's final use, NOT when the block is broken.
	const EVENT_SOUND_ANVIL_USE = 1021;
	const EVENT_SOUND_ANVIL_FALL = 1022;

	const EVENT_SOUND_DROP_ITEM = 1030;
	const EVENT_SOUND_THROW_PROJECTILE = 1031;

	const EVENT_SOUND_ITEMFRAME_ADD_ITEM = 1040;
	const EVENT_SOUND_ITEMFRAME_PLACE = 1041;
	//1042 is item frame, but cannot tell exactly what.
	const EVENT_SOUND_ITEMFRAME_DROP_ITEM = 1043;
	const EVENT_SOUND_ITEMFRAME_ROTATE_ITEM = 1044;

	//1050 sounds a lot like skeleton walking but different. TODO: find out exactly what it is.
	const EVENT_SOUND_EXP_PICKUP = 1051;
	const EVENT_SOUND_BLOCK_PLACE = 1052;

	const EVENT_SOUND_BUTTON_CLICK = 3500;

	const EVENT_PARTICLE_SHOOT = 2000;
	const EVENT_PARTICLE_DESTROY = 2001;
	const EVENT_PARTICLE_SPLASH = 2002; //This is actually the splash potion sound with particles
	const EVENT_PARTICLE_EYE_DESPAWN = 2003;
	const EVENT_PARTICLE_SPAWN = 2004;

	const EVENT_START_RAIN = 3001;
	const EVENT_START_THUNDER = 3002;
	const EVENT_STOP_RAIN = 3003;
	const EVENT_STOP_THUNDER = 3004;

	const EVENT_SOUND_EXPLODE = 3501;
	/* 3502-3509 are splash SOUNDS with particles. Probably for cauldrons. */
	const EVENT_SOUND_SPELL = 3504;
	const EVENT_SOUND_SPLASH = 3506;
	const EVENT_SOUND_GRAY_SPLASH = 3507;//TODO: fix name

	const EVENT_PARTICLE_PUNCH_BLOCK = 2014; //1.1

	const EVENT_BLOCK_START_BREAK = 3600; //1.1
	const EVENT_BLOCK_STOP_BREAK = 3601; //1.1

	const EVENT_SET_DATA = 4000;

	const EVENT_PLAYERS_SLEEPING = 9800;

	const EVENT_ADD_PARTICLE_MASK = 0x4000;

	public $evid;
	public $x;
	public $y;
	public $z;
	public $data;

	public function isAvailableFor(\pocketmine\network\Protocol $protocol){
		if(!parent::isAvailableFor($protocol)){
			return false;
		}

		$evid = (int) $this->evid;

		// 1.1 block-breaking feedback and punch particles exist only on 1.1.
		if($evid === self::EVENT_PARTICLE_PUNCH_BLOCK
			or $evid === self::EVENT_BLOCK_START_BREAK
			or $evid === self::EVENT_BLOCK_STOP_BREAK){
			return $protocol->has(ProtocolInfo::CAP_BLOCK_BREAK_EVENTS);
		}

		if($protocol->has(ProtocolInfo::CAP_SOUND_RENUMBERED)){
			// Events removed or renamed away in the 1.0 table. SpellSound
			// and BlockPlaceSound are handled through their own level sound
			// equivalents where those exist; a stale 0.15 id would trigger
			// an unrelated sound (3504 is potion fill on 1.0/1.1).
			switch($evid){
				case self::EVENT_SOUND_BAT_FLY:
				case self::EVENT_SOUND_ZOMBIE_INFECT:
				case self::EVENT_SOUND_ZOMBIE_HEAL:
				case self::EVENT_SOUND_THROW_PROJECTILE:
				case self::EVENT_SOUND_SPELL:
				case self::EVENT_SOUND_BLOCK_PLACE:
					return false;
			}
		}

		return true;
	}

	public function decode(){

	}

	/**
	 * Event id on the bound wire. 1.0/1.1 renumbered part of the 0.15
	 * LevelEvent table, so the canonical engine ids are translated here.
	 *
	 * @return int
	 */
	private function getWireEvid(){
		$evid = (int) $this->evid;

		if($this->getProtocol()->has(ProtocolInfo::CAP_SOUND_RENUMBERED)){
			if($evid === self::EVENT_SOUND_ITEMFRAME_PLACE){
				return 1042; //1.0/1.1 EVENT_SOUND_ITEMFRAME_PLACE; 1041 is remove
			}
		}

		return $evid;
	}

	public function encode(){
		$this->reset();
		$evid = $this->getWireEvid();

		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			$this->putVarInt($evid);
			$this->putLFloat($this->x);
			$this->putLFloat($this->y);
			$this->putLFloat($this->z);
			$this->putVarInt($this->data);

			return;
		}

		$this->putShort($evid);
		$this->putFloat($this->x);
		$this->putFloat($this->y);
		$this->putFloat($this->z);
		$this->putInt($this->data);
	}

}
