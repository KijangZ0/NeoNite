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

namespace pocketmine\network;

use pocketmine\utils\BinaryStream;

/**
 * Version-aware primitives for packet bodies.
 *
 * A packet body stays linear and readable: it calls putLong(), putFloat() and so
 * on exactly like upstream, and only reaches for this class where the wire shape
 * actually differs between protocols. Every method here is byte-for-byte
 * identical to one of the two upstream implementations, so the resulting packets
 * can be diffed against a real 0.14 / 0.15 server.
 */
final class PacketSerializer{

        /** @var BinaryStream */
        private $stream;

        /** @var Protocol */
        private $protocol;

        public function __construct(BinaryStream $stream, Protocol $protocol){
                $this->stream = $stream;
                $this->protocol = $protocol;
        }

        /**
         * @return Protocol
         */
        public function protocol(){
                return $this->protocol;
        }

        /*
         * -----------------------------------------------------------------
         * Count-prefixed lists
         *
         * 0.14 writes an int count in front of every entity/record list.
         * 0.15 dropped it, because the packet already implies the count.
         * -----------------------------------------------------------------
         */

        /**
         * @return bool
         */
        public function needsCount(){
                return $this->protocol->has(ProtocolInfo::CAP_COUNT_PREFIX);
        }

        /**
         * @param int $count
         */
        public function putCount($count){
                if($this->needsCount()){
                        $this->stream->putInt($count);
                }
        }

        /**
         * @param int $fallback value to use when the wire carries no count
         *
         * @return int
         */
        public function count($fallback){
                return $this->needsCount() ? $this->stream->getInt() : $fallback;
        }

        /*
         * -----------------------------------------------------------------
         * Entity spawn rotation (AddEntityPacket)
         *
         * Both protocols send two floats, but 0.15 pre-scales them.
         * -----------------------------------------------------------------
         */

        /**
         * @param float $yaw
         * @param float $pitch
         */
        public function putEntityRotation($yaw, $pitch){
                if($this->protocol->has(ProtocolInfo::CAP_SCALED_ROTATION)){
                        $this->stream->putFloat($yaw * ProtocolInfo::ENTITY_ANGLE_SCALE);
                        $this->stream->putFloat($pitch * ProtocolInfo::ENTITY_ANGLE_SCALE);
                }else{
                        $this->stream->putFloat($yaw);
                        $this->stream->putFloat($pitch);
                }
        }

        /**
         * @param float $yaw
         * @param float $pitch
         */
        public function getEntityRotation(&$yaw, &$pitch){
                if($this->protocol->has(ProtocolInfo::CAP_SCALED_ROTATION)){
                        $yaw = $this->stream->getFloat() / ProtocolInfo::ENTITY_ANGLE_SCALE;
                        $pitch = $this->stream->getFloat() / ProtocolInfo::ENTITY_ANGLE_SCALE;
                }else{
                        $yaw = $this->stream->getFloat();
                        $pitch = $this->stream->getFloat();
                }
        }

        /*
         * -----------------------------------------------------------------
         * Movement rotation (MoveEntityPacket)
         *
         * 0.14: three floats, order yaw, headYaw, pitch.
         * 0.15: three bytes,  order pitch, yaw, headYaw.
         * -----------------------------------------------------------------
         */

        /**
         * @param float $yaw
         * @param float $headYaw
         * @param float $pitch
         */
        public function putMoveRotation($yaw, $headYaw, $pitch){
                if($this->protocol->has(ProtocolInfo::CAP_BYTE_ROTATION)){
                        $this->stream->putByte($pitch / ProtocolInfo::ANGLE_STEP);
                        $this->stream->putByte($yaw / ProtocolInfo::ANGLE_STEP);
                        $this->stream->putByte($headYaw / ProtocolInfo::ANGLE_STEP);
                }else{
                        $this->stream->putFloat($yaw);
                        $this->stream->putFloat($headYaw);
                        $this->stream->putFloat($pitch);
                }
        }

        /**
         * @param float $yaw
         * @param float $headYaw
         * @param float $pitch
         */
        public function getMoveRotation(&$yaw, &$headYaw, &$pitch){
                if($this->protocol->has(ProtocolInfo::CAP_BYTE_ROTATION)){
                        $pitch = $this->stream->getByte() * ProtocolInfo::ANGLE_STEP;
                        $yaw = $this->stream->getByte() * ProtocolInfo::ANGLE_STEP;
                        $headYaw = $this->stream->getByte() * ProtocolInfo::ANGLE_STEP;
                }else{
                        $yaw = $this->stream->getFloat();
                        $headYaw = $this->stream->getFloat();
                        $pitch = $this->stream->getFloat();
                }
        }

        /*
         * -----------------------------------------------------------------
         * AddEntity modifiers int
         * -----------------------------------------------------------------
         */

        /**
         * @param int $modifiers
         */
        public function putModifiers($modifiers){
                if($this->protocol->has(ProtocolInfo::CAP_MODIFIERS)){
                        $this->stream->putInt($modifiers);
                }
        }

        /**
         * @return int
         */
        public function getModifiers(){
                return $this->protocol->has(ProtocolInfo::CAP_MODIFIERS) ? $this->stream->getInt() : 0;
        }

        /*
         * -----------------------------------------------------------------
         * ChangeDimension target position
         * -----------------------------------------------------------------
         */

        /**
         * @param float $x
         * @param float $y
         * @param float $z
         */
        public function putDimensionPosition($x, $y, $z){
                if($this->protocol->has(ProtocolInfo::CAP_DIMENSION_POS)){
                        $this->stream->putFloat($x);
                        $this->stream->putFloat($y);
                        $this->stream->putFloat($z);
                }
        }

        /**
         * @param float $x
         * @param float $y
         * @param float $z
         */
        public function getDimensionPosition(&$x, &$y, &$z){
                if($this->protocol->has(ProtocolInfo::CAP_DIMENSION_POS)){
                        $x = $this->stream->getFloat();
                        $y = $this->stream->getFloat();
                        $z = $this->stream->getFloat();
                }else{
                        $x = 0.0;
                        $y = 0.0;
                        $z = 0.0;
                }
        }

        /**
         * @return bool
         */
        public function needsLoginChain(){
                return $this->protocol->has(ProtocolInfo::CAP_JWT_LOGIN);
        }

        /**
         * @return bool true when the login carries a game-edition byte
         */
        public function needsLoginEdition(){
                return $this->protocol->has(ProtocolInfo::CAP_LOGIN_EDITION);
        }

        /**
         * @return bool true when the login chain blob is zlib-wrapped and
         *              must be inflated before parsing. 0.15, 0.16 and 1.0
         *              deflate it; 1.1 ships it raw.
         */
        public function needsLoginCompression(){
                return !$this->protocol->has(ProtocolInfo::CAP_LOGIN_RAW_CHAIN);
        }

        /*
         * -----------------------------------------------------------------
         * 0.16 varint scalars
         *
         * Fields that were plain ints on 0.14/0.15 became zigzag varints on
         * the 0.16 wire.
         * -----------------------------------------------------------------
         */

        /**
         * @return bool
         */
        public function needsVarint(){
                return $this->protocol->has(ProtocolInfo::CAP_VARINT_WIRE);
        }

        /**
         * A signed int field: 4-byte int on legacy, zigzag varint on 0.16.
         *
         * @param int $v
         */
        public function putSignedInt($v){
                if($this->needsVarint()){
                        $this->stream->putVarInt($v);
                }else{
                        $this->stream->putInt($v);
                }
        }

        /**
         * @return int
         */
        public function getSignedInt(){
                return $this->needsVarint() ? $this->stream->getVarInt() : $this->stream->getInt();
        }

        /**
         * An unsigned list length: caller-provided legacy shape ("int" or
         * "short") vs uvarint on the 0.16 wire.
         *
         * @param int    $count
         * @param string $legacy "int" or "short"
         */
        public function putLength($count, $legacy = "int")
        {
                if($this->needsVarint()){
                        $this->stream->putUnsignedVarInt($count);
                }elseif($legacy === "short"){
                        $this->stream->putShort($count);
                }else{
                        $this->stream->putInt($count);
                }
        }

        /**
         * @param string $legacy "int" or "short"
         *
         * @return int
         */
        public function getLength($legacy = "int")
        {
                if($this->needsVarint()){
                        return $this->stream->getUnsignedVarInt();
                }

                return $legacy === "short" ? $this->stream->getShort() : $this->stream->getInt();
        }

        /*
         * -----------------------------------------------------------------
         * 0.16 vectors
         *
         * Positions/motions that were three big-endian floats on legacy are
         * three little-endian floats on the 0.16 wire.
         * -----------------------------------------------------------------
         */

        /**
         * @param float $x
         * @param float $y
         * @param float $z
         */
        public function putVector($x, $y, $z)
        {
                if($this->needsVarint()){
                        $this->stream->putLFloat($x);
                        $this->stream->putLFloat($y);
                        $this->stream->putLFloat($z);
                }else{
                        $this->stream->putFloat($x);
                        $this->stream->putFloat($y);
                        $this->stream->putFloat($z);
                }
        }

        /**
         * @param float $x
         * @param float $y
         * @param float $z
         */
        public function getVector(&$x, &$y, &$z)
        {
                if($this->needsVarint()){
                        $x = $this->stream->getLFloat();
                        $y = $this->stream->getLFloat();
                        $z = $this->stream->getLFloat();
                }else{
                        $x = $this->stream->getFloat();
                        $y = $this->stream->getFloat();
                        $z = $this->stream->getFloat();
                }
        }
}
