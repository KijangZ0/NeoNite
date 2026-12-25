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

class SetEntityMotionPacket extends DataPacket{
	const NETWORK_ID = Info::SET_ENTITY_MOTION_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0xae,
		ProtocolInfo::V16 => 0x27,
		ProtocolInfo::V100 => 0x29,
		ProtocolInfo::V110 => 0x28];

	/** @var array[] */
	public $entities = [];

	/** @var float 0.16 only, exposed through $entities[0] */
	public $motX;
	/** @var float 0.16 only */
	public $motY;
	/** @var float 0.16 only */
	public $motZ;

	public function clean(){
		$this->entities = [];

		return parent::clean();
	}

	public function decode(){
		$this->entities = [];

		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			// 0.16 dropped the list: exactly one entity, LFloat vector
			$this->entities[] = [
				$this->getEntityId(),
				$this->getLFloat(),
				$this->getLFloat(),
				$this->getLFloat()
			];

			return;
		}

		$count = $this->serializer()->count(1);
		for($i = 0; $i < $count; ++$i){
			$this->entities[] = [$this->getLong(), $this->getFloat(), $this->getFloat(), $this->getFloat()];
		}
	}

	public function encode(){
		$this->reset();

		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			// 0.16: one entity per packet. Entries may be keyed by entity id
			// (Level::motionToSend does this), so do not assume index 0 exists.
			foreach($this->entities as $d){
				$this->putEntityId($d[0]);
				$this->putLFloat($d[1]);
				$this->putLFloat($d[2]);
				$this->putLFloat($d[3]);

				return;
			}

			return;
		}

		// 0.14 prefixes the list with a count, 0.15 does not
		$this->serializer()->putCount(count($this->entities));

		foreach($this->entities as $d){
			$this->putLong($d[0]); //eid
			$this->putFloat($d[1]); //motX
			$this->putFloat($d[2]); //motY
			$this->putFloat($d[3]); //motZ
		}
	}

}
