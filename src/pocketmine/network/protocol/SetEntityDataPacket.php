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
use pocketmine\utils\Binary;

class SetEntityDataPacket extends DataPacket{
	const NETWORK_ID = Info::SET_ENTITY_DATA_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0xad,
		ProtocolInfo::V16 => 0x26,
		ProtocolInfo::V100 => 0x28,
		ProtocolInfo::V110 => 0x27];

	public $eid;
	public $metadata;
	/** @var string|null entity class context for 0.16 metadata key remapping */
	public $metadataContext = null;
	/**
	 * Complete current property set of the entity, set by Entity::sendData()
	 * when $metadata is only a partial update. 0.16 folds several properties
	 * (nametag visibility, silent, no-AI, leashed, ...) into DATA_FLAGS, so a
	 * partial update must be merged with these or it would clear those bits.
	 *
	 * @var array|null
	 */
	public $fullMetadata = null;

	public function decode(){

	}

	public function encode(){
		$this->reset();
		$this->putEntityId($this->eid);
		$metadata = $this->metadata;
		if($this->fullMetadata !== null and $this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			//Partial updates win over the snapshot, missing folded keys come from it.
			$metadata = $metadata + $this->fullMetadata;
		}
		$meta = Binary::writeMetadata($metadata, $this->getProtocol(), $this->metadataContext);
		$this->put($meta);
	}

}
