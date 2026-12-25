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
 * Villager trade UI (1.0 only, server to client).
 *
 * The engine has no trading; $offers is a raw NBT blob passed through
 * untouched, matching the reference implementation.
 */
class UpdateTradePacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V100_UPDATE_TRADE_PACKET;

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V100, ProtocolInfo::V110];

	/** @var int */
	public $byte1 = 0;

	/** @var int */
	public $byte2 = 0;

	/** @var int */
	public $varint1 = 0;

	/** @var int */
	public $varint2 = 0;

	/** @var bool */
	public $isWilling = false;

	/** @var int */
	public $traderEid;

	/** @var int */
	public $playerEid;

	/** @var string */
	public $displayName = "";

	/** @var string raw offers NBT */
	public $offers = "";

	public function decode(){
		$this->byte1 = $this->getByte();
		$this->byte2 = $this->getByte();
		$this->varint1 = $this->getVarInt();
		$this->varint2 = $this->getVarInt();
		$this->isWilling = $this->getBool();
		$this->traderEid = $this->getEntityId();
		$this->playerEid = $this->getEntityId();
		$this->displayName = $this->getString();
		$this->offers = $this->get(true);
	}

	public function encode(){
		$this->reset();
		$this->putByte($this->byte1);
		$this->putByte($this->byte2);
		$this->putVarInt($this->varint1);
		$this->putVarInt($this->varint2);
		$this->putBool($this->isWilling);
		$this->putEntityId($this->traderEid);
		$this->putEntityId($this->playerEid);
		$this->putString($this->displayName);
		$this->put($this->offers);
	}
}
