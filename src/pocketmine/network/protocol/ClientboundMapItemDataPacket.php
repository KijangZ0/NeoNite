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
 * Map image + decoration updates (1.0 only, server to client).
 *
 * Decoration and pixel colors stay raw ARGB ints; the engine has no map
 * feature, the packet exists so plugins can drive one.
 */
class ClientboundMapItemDataPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::V100_CLIENTBOUND_MAP_ITEM_DATA_PACKET;

	/** @var int[] wire protocols this packet exists on */
	const WIRE = [ProtocolInfo::V100, ProtocolInfo::V110];

	const BITFLAG_TEXTURE_UPDATE = 0x02;
	const BITFLAG_DECORATION_UPDATE = 0x04;
	const BITFLAG_ENTITY_UPDATE = 0x08;

	/** @var int */
	public $mapId;

	/** @var int */
	public $type;

	/** @var int[] */
	public $eids = [];

	/** @var int */
	public $scale;

	/** @var array[] [rot, img, xOffset, yOffset, label, color] per decoration */
	public $decorations = [];

	/** @var int */
	public $width;

	/** @var int */
	public $height;

	public $xOffset = 0;
	public $yOffset = 0;

	/** @var int[][] */
	public $colors = [];

	public function decode(){
		$this->mapId = $this->getVarInt();
		$this->type = $this->getUnsignedVarInt();
		if(($this->type & self::BITFLAG_ENTITY_UPDATE) !== 0){
			$count = $this->getUnsignedVarInt();
			for($i = 0; $i < $count; ++$i){
				$this->eids[] = $this->getVarInt();
			}
		}
		if(($this->type & (self::BITFLAG_DECORATION_UPDATE | self::BITFLAG_TEXTURE_UPDATE)) !== 0){
			$this->scale = $this->getByte();
		}
		if(($this->type & self::BITFLAG_DECORATION_UPDATE) !== 0){
			$count = $this->getUnsignedVarInt();
			for($i = 0; $i < $count; ++$i){
				$weird = $this->getVarInt();
				$this->decorations[$i] = [
					"rot" => $weird & 0x0f,
					"img" => $weird >> 4,
					"xOffset" => $this->getByte(),
					"yOffset" => $this->getByte(),
					"label" => $this->getString(),
					"color" => $this->getLInt()
				];
			}
		}
		if(($this->type & self::BITFLAG_TEXTURE_UPDATE) !== 0){
			$this->width = $this->getVarInt();
			$this->height = $this->getVarInt();
			$this->xOffset = $this->getVarInt();
			$this->yOffset = $this->getVarInt();
			for($y = 0; $y < $this->height; ++$y){
				for($x = 0; $x < $this->width; ++$x){
					$this->colors[$y][$x] = $this->getByte();
				}
			}
		}
	}

	public function encode(){
		$this->reset();
		$this->putVarInt($this->mapId);
		$this->putUnsignedVarInt($this->type);
		if(($this->type & self::BITFLAG_ENTITY_UPDATE) !== 0){
			$this->putUnsignedVarInt(count($this->eids));
			foreach($this->eids as $eid){
				$this->putVarInt($eid);
			}
		}
		if(($this->type & (self::BITFLAG_DECORATION_UPDATE | self::BITFLAG_TEXTURE_UPDATE)) !== 0){
			$this->putByte($this->scale);
		}
		if(($this->type & self::BITFLAG_DECORATION_UPDATE) !== 0){
			$this->putUnsignedVarInt(count($this->decorations));
			foreach($this->decorations as $d){
				$this->putVarInt(($d["rot"] & 0x0f) | ($d["img"] << 4));
				$this->putByte($d["xOffset"]);
				$this->putByte($d["yOffset"]);
				$this->putString($d["label"]);
				$this->putLInt($d["color"]);
			}
		}
		if(($this->type & self::BITFLAG_TEXTURE_UPDATE) !== 0){
			$this->putVarInt($this->width);
			$this->putVarInt($this->height);
			$this->putVarInt($this->xOffset);
			$this->putVarInt($this->yOffset);
			for($y = 0; $y < $this->height; ++$y){
				for($x = 0; $x < $this->width; ++$x){
					$this->putByte($this->colors[$y][$x]);
				}
			}
		}
	}
}
