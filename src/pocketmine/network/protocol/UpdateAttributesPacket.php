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
use pocketmine\entity\Attribute;

class UpdateAttributesPacket extends DataPacket{
	const NETWORK_ID = Info::UPDATE_ATTRIBUTES_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0xa6,
		ProtocolInfo::V16 => 0x1f,
		ProtocolInfo::V100 => 0x1f,
		ProtocolInfo::V110 => 0x1e];
	public $entityId;
	/** @var Attribute[] */
	public $entries = [];
	/** @var string[] 0.15 attribute name => 0.16 resource name */
	const NAMES16 = [
		'generic.absorption' => 'minecraft:absorption',
		'player.saturation' => 'minecraft:player.saturation',
		'player.exhaustion' => 'minecraft:player.exhaustion',
		'generic.knockbackResistance' => 'minecraft:knockback_resistance',
		'generic.health' => 'minecraft:health',
		'generic.movementSpeed' => 'minecraft:movement',
		'generic.followRange' => 'minecraft:follow_range',
		'player.hunger' => 'minecraft:player.hunger',
		'generic.attackDamage' => 'minecraft:attack_damage',
		'player.level' => 'minecraft:player.level',
		'player.experience' => 'minecraft:player.experience'
	];
	public function decode(){
	}
	public function encode(){
		$this->reset();

		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			// 0.16: little-endian floats and a defaultValue entry
			$this->putEntityId($this->entityId);
			$this->putUnsignedVarInt(count($this->entries));
			foreach($this->entries as $entry){
				$this->putLFloat($entry->getMinValue());
				$this->putLFloat($entry->getMaxValue());
				$this->putLFloat($entry->getValue());
				$this->putLFloat($entry->getDefaultValue());
				$name = $entry->getName();
				if(isset(self::NAMES16[$name])){
					$name = self::NAMES16[$name];
				}
				$this->putString($name);
			}

			return;
		}

		$this->putLong($this->entityId);
		$this->putShort(count($this->entries));
		foreach($this->entries as $entry){
			$this->putFloat($entry->getMinValue());
			$this->putFloat($entry->getMaxValue());
			$this->putFloat($entry->getValue());
			$this->putString($entry->getName());
		}
	}
}
