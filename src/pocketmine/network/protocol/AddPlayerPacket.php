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

class AddPlayerPacket extends DataPacket{
	const NETWORK_ID = Info::ADD_PLAYER_PACKET;

	/** @var int[] wire id on older protocols, as [protocol => id] */
	const IDS = [ProtocolInfo::V14 => 0x96,
		ProtocolInfo::V16 => 0x0d,
		ProtocolInfo::V100 => 0x0d,
		ProtocolInfo::V110 => 0x0c];

	public $uuid;
	public $username;
	public $eid;
	public $x;
	public $y;
	public $z;
	public $speedX;
	public $speedY;
	public $speedZ;
	public $pitch;
	public $yaw;
	public $item;
	public $metadata;
	/** @var string|null 0.16 metadata context (AddPlayer is always a Human) */
	public $metadataContext = null;

	public function decode(){

	}

	public function encode(){
		$this->reset();
		$this->putUUID($this->uuid);
		$this->putString($this->username);

		if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
			$this->putEntityId($this->eid); //EntityUniqueID
			$this->putEntityId($this->eid); //EntityRuntimeID
			$this->putLFloat($this->x);
			$this->putLFloat($this->y);
			$this->putLFloat($this->z);
			$this->putLFloat($this->speedX);
			$this->putLFloat($this->speedY);
			$this->putLFloat($this->speedZ);
			// order changed to pitch, headYaw, yaw - all little-endian
			$this->putLFloat($this->pitch);
			$this->putLFloat($this->yaw);
			$this->putLFloat($this->yaw);
			$this->putSlot($this->item);
			$this->put(Binary::writeMetadata($this->metadata, $this->getProtocol(), $this->metadataContext === null ? 'human' : $this->metadataContext));

			return;
		}

		$this->putLong($this->eid);
		$this->putFloat($this->x);
		$this->putFloat($this->y);
		$this->putFloat($this->z);
		$this->putFloat($this->speedX);
		$this->putFloat($this->speedY);
		$this->putFloat($this->speedZ);
		$this->putFloat($this->yaw);
		$this->putFloat($this->yaw); //TODO headrot
		$this->putFloat($this->pitch);
		$this->putSlot($this->item);

		$meta = Binary::writeMetadata($this->metadata);
		$this->put($meta);
	}

}
