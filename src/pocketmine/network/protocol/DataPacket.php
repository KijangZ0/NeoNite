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

use pocketmine\item\Item;
use pocketmine\network\PacketSerializer;
use pocketmine\utils\Binary;
use pocketmine\network\Protocol;
use pocketmine\network\ProtocolInfo;
use pocketmine\utils\BinaryStream;
use pocketmine\utils\Utils;

/**
 * Base class for every packet, in every protocol.
 *
 * The same object can be serialised for a 0.14 client and for a 0.15 client:
 * the packet body is written once, and the few places where the wire differs
 * are expressed through PacketSerializer or through a Protocol capability test.
 *
 * Two things are version dependent and resolved lazily:
 *   - the packet id (NETWORK_ID is the newest protocol, IDS holds the rest)
 *   - the RakLib encapsulation prefix (Protocol::prefix())
 *
 * The packet's Protocol is bound either by Network::getPacket() on the receive
 * path, or by Player::dataPacket() on the send path.
 */
abstract class DataPacket extends BinaryStream{

        /** Wire id on ProtocolInfo::CURRENT_PROTOCOL. */
        const NETWORK_ID = 0;

        /**
         * Wire ids on older protocols, as [protocol => id].
         *
         * @var int[]
         */
        const IDS = [];

        /**
         * Wire protocols this packet exists on. Empty means "every wire
         * protocol": the packet is put into every pool at its per-protocol id.
         * A 0.16-only packet lists ProtocolInfo::V16 so its id does not
         * shadow an unrelated 0.14/0.15 packet in the other pools.
         *
         * @var int[]
         */
        const WIRE = [];

        /**
         * Per-instance wire restriction, as protocol numbers. Null uses the
         * class WIRE rule. Sounds that only exist as a particular packet on
         * some protocols use this to keep the other variants off those wires.
         *
         * @var int[]|null
         */
        public $protocols = null;

        /** @var bool */
        public $isEncoded = false;

        /** @var Protocol|null */
        private $protocol;

        /** @var PacketSerializer|null */
        private $serializer;

        /**
         * Bind this packet to a protocol. Pass null to fall back to the newest one.
         *
         * @param Protocol|null $protocol
         *
         * @return $this
         */
        public function setProtocol(Protocol $protocol = null){
                $this->protocol = $protocol;
                $this->serializer = null;

                return $this;
        }

        /**
         * @return Protocol
         */
        public function getProtocol(){
                if($this->protocol === null){
                        $this->protocol = Protocol::current();
                }

                return $this->protocol;
        }

        /**
         * Whether this packet exists on a wire protocol and may be sent to it.
         *
         * @param Protocol $protocol
         *
         * @return bool
         */
        public function isAvailableFor(Protocol $protocol){
                if($this->protocols !== null){
                        return in_array($protocol->number(), $this->protocols, true);
                }

                if(static::WIRE !== []){
                        return in_array($protocol->number(), static::WIRE, true);
                }

                return true;
        }

        /**
         * Wire id of this packet on the protocol it is bound to.
         *
         * @return int
         */
        public function pid(){
                return $this->getProtocol()->id($this);
        }

        public function reset(){
                $this->buffer = chr($this->pid());
                $this->offset = 0;
        }

        public function clean(){
                $this->buffer = null;
                $this->isEncoded = false;
                $this->offset = 0;

                return $this;
        }

        /**
         * A clone must not inherit the serializer of the packet it was cloned
         * from: PacketSerializer writes through the stream reference it was
         * built with, so a stale one would encode into the ORIGINAL's buffer
         * while the direct put*() calls go to the clone, producing a packet
         * that is silently missing every serializer-mediated field.
         */
        public function __clone(){
                $this->serializer = null;
                $this->__encapsulatedPackets = [];
        }

        /**
         * Encode for an explicit protocol.
         *
         * @param Protocol $protocol
         *
         * @return $this
         */
        public function encodeFor(Protocol $protocol){
                $this->protocol = $protocol;
                $this->serializer = null;
                $this->encode();

                return $this;
        }

        /**
         * Decode from an explicit protocol.
         *
         * @param Protocol $protocol
         *
         * @return $this
         */
        public function decodeFrom(Protocol $protocol){
                $this->protocol = $protocol;
                $this->serializer = null;
                $this->decode();

                return $this;
        }

        /**
         * Version-aware helper bound to this packet's buffer and protocol.
         *
         * @return PacketSerializer
         */
        protected function serializer(){
                $protocol = $this->getProtocol();

                if($this->serializer === null or $this->serializer->protocol() !== $protocol){
                        $this->serializer = new PacketSerializer($this, $protocol);
                }

                return $this->serializer;
        }

        /**
         * @return Protocol
         */
        protected function protocol(){
                return $this->getProtocol();
        }

        abstract public function encode();

        abstract public function decode();

        /*
         * -----------------------------------------------------------------
         * Protocol-aware primitives
         *
         * On the 0.14/0.15 wire these are exactly the BinaryStream
         * implementations. The 0.16 wire changed the shape of strings, slots
         * and entity ids, so the overrides below consult the bound Protocol
         * and keep every packet body linear.
         * -----------------------------------------------------------------
         */

        /**
         * String: short length on 0.14/0.15, uvarint length on 0.16.
         *
         * @return string
         */
        public function getString(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        return $this->get($this->getUnsignedVarInt());
                }

                return $this->get($this->getShort());
        }

        /**
         * @param string $v
         */
        public function putString($v){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putUnsignedVarInt(strlen($v));
                        $this->put($v);

                        return;
                }

                $this->putShort(strlen($v));
                $this->put($v);
        }

        /**
         * Item slot: legacy short id / byte count / short data on 0.14/0.15,
         * varint id / varint aux (damage<<8|count) on 0.16, plus the 1.1
         * canPlaceOn / canDestroy entry counts behind the NBT.
         *
         * @return Item
         */
        public function getSlot(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        return Binary::getSlot16($this, $this->getProtocol());
                }

                return parent::getSlot();
        }

        /**
         * @param Item $item
         */
        public function putSlot(Item $item){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        Binary::putSlot16($this, $item, $this->getProtocol());

                        return;
                }

                parent::putSlot($item);
        }

        /**
         * Entity id: long on 0.14/0.15, zigzag varint on 0.16. Server-side
         * entity ids are small, so the 32-bit varint is sufficient.
         *
         * @return int
         */
        public function getEntityId(){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        return $this->getVarInt();
                }

                return $this->getLong();
        }

        /**
         * @param int $v
         */
        public function putEntityId($v){
                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        $this->putVarInt($v);

                        return;
                }

                $this->putLong($v);
        }

        /*
         * -----------------------------------------------------------------
         * Block position
         *
         * 0.16 writes the y coordinate as a single byte; 1.0 widened it to
         * a uvarint. x and z stay zigzag varints on both. 0.14/0.15 never
         * call these.
         * -----------------------------------------------------------------
         */

        /**
         * @return void
         */
        public function getBlockCoords(&$x, &$y, &$z){
                if($this->getProtocol()->has(ProtocolInfo::CAP_POS_VARINT)){
                        $x = $this->getVarInt();
                        $y = $this->getUnsignedVarInt();
                        $z = $this->getVarInt();

                        return;
                }

                parent::getBlockCoords($x, $y, $z);
        }

        /**
         * @param int $x
         * @param int $y
         * @param int $z
         *
         * @return void
         */
        public function putBlockCoords($x, $y, $z){
                if($this->getProtocol()->has(ProtocolInfo::CAP_POS_VARINT)){
                        $this->putVarInt((int) $x);
                        $this->putUnsignedVarInt((int) $y);
                        $this->putVarInt((int) $z);

                        return;
                }

                parent::putBlockCoords($x, $y, $z);
        }

        public function __debugInfo(){
                $data = [];
                foreach($this as $k => $v){
                        if($k === "buffer"){
                                $data[$k] = bin2hex((string) $v);
                        }elseif(is_string($v) or (is_object($v) and method_exists($v, "__toString"))){
                                $data[$k] = Utils::printable((string) $v);
                        }else{
                                $data[$k] = $v;
                        }
                }

                return $data;
        }
}
