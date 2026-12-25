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

/**
 * Various Utilities used around the code
 */
namespace pocketmine\utils;
use pocketmine\entity\Entity;
use pocketmine\item\Item;
use pocketmine\network\Protocol;
use pocketmine\network\ProtocolInfo;

class Binary{
        const BIG_ENDIAN = 0x00;
        const LITTLE_ENDIAN = 0x01;


        /**
         * Reads a 3-byte big-endian number
         *
         * @param $str
         *
         * @return mixed
         */
        public static function readTriad($str){
                return unpack("N", "\x00" . $str)[1];
        }

        /**
         * Writes a 3-byte big-endian number
         *
         * @param $value
         *
         * @return string
         */
        public static function writeTriad($value){
                return substr(pack("N", $value), 1);
        }

        /**
         * Reads a 3-byte little-endian number
         *
         * @param $str
         *
         * @return mixed
         */
        public static function readLTriad($str){
                return unpack("V", $str . "\x00")[1];
        }

        /**
         * Writes a 3-byte little-endian number
         *
         * @param $value
         *
         * @return string
         */
        public static function writeLTriad($value){
                return substr(pack("V", $value), 0, -1);
        }

        /**
         * Writes a coded metadata string
         *
         * @param array         $data
         * @param Protocol|null $protocol wire protocol the metadata is for;
         *                                 null means the legacy 0.14/0.15 format
         *
         * @return string
         */
        public static function writeMetadata(array $data, Protocol $protocol = null, $context = null){
                if($protocol !== null and $protocol->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        return self::writeMetadata16($data, $context, $protocol);
                }

                $m = "";
                foreach($data as $bottom => $d){
                        $m .= chr(($d[0] << 5) | ($bottom & 0x1F));
                        switch($d[0]){
                                case Entity::DATA_TYPE_BYTE:
                                        $m .= self::writeByte($d[1]);
                                        break;
                                case Entity::DATA_TYPE_SHORT:
                                        $m .= self::writeLShort($d[1]);
                                        break;
                                case Entity::DATA_TYPE_INT:
                                        $m .= self::writeLInt($d[1]);
                                        break;
                                case Entity::DATA_TYPE_FLOAT:
                                        $m .= self::writeLFloat($d[1]);
                                        break;
                                case Entity::DATA_TYPE_STRING:
                                        $m .= self::writeLShort(strlen($d[1])) . $d[1];
                                        break;
                                case Entity::DATA_TYPE_SLOT:
                                        $m .= self::writeLShort($d[1][0]);
                                        $m .= self::writeByte($d[1][1]);
                                        $m .= self::writeLShort($d[1][2]);
                                        break;
                                case Entity::DATA_TYPE_POS:
                                        $m .= self::writeLInt($d[1][0]);
                                        $m .= self::writeLInt($d[1][1]);
                                        $m .= self::writeLInt($d[1][2]);
                                        break;
                                case Entity::DATA_TYPE_LONG:
                                        $m .= self::writeLLong($d[1]);
                                        break;
                        }
                }
                $m .= "\x7f";

                return $m;
        }

        /**
         * Reads a metadata coded string
         *
         * @param               $value
         * @param bool          $types
         * @param Protocol|null $protocol wire protocol the metadata is for;
         *                                 null means the legacy 0.14/0.15 format
         *
         * @return array
         */
        public static function readMetadata($value, $types = false, Protocol $protocol = null){
                if($protocol !== null and $protocol->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        return self::readMetadata16($value, $types, $protocol);
                }

                $offset = 0;
                $m = [];
                $b = ord($value{$offset});
                ++$offset;
                while($b !== 127 and isset($value{$offset})){
                        $bottom = $b & 0x1F;
                        $type = $b >> 5;
                        switch($type){
                                case Entity::DATA_TYPE_BYTE:
                                        $r = self::readByte($value{$offset});
                                        ++$offset;
                                        break;
                                case Entity::DATA_TYPE_SHORT:
                                        $r = self::readLShort(substr($value, $offset, 2));
                                        $offset += 2;
                                        break;
                                case Entity::DATA_TYPE_INT:
                                        $r = self::readLInt(substr($value, $offset, 4));
                                        $offset += 4;
                                        break;
                                case Entity::DATA_TYPE_FLOAT:
                                        $r = self::readLFloat(substr($value, $offset, 4));
                                        $offset += 4;
                                        break;
                                case Entity::DATA_TYPE_STRING:
                                        $len = self::readLShort(substr($value, $offset, 2));
                                        $offset += 2;
                                        $r = substr($value, $offset, $len);
                                        $offset += $len;
                                        break;
                                case Entity::DATA_TYPE_SLOT:
                                        $r = [];
                                        $r[] = self::readLShort(substr($value, $offset, 2));
                                        $offset += 2;
                                        $r[] = ord($value{$offset});
                                        ++$offset;
                                        $r[] = self::readLShort(substr($value, $offset, 2));
                                        $offset += 2;
                                        break;
                                case Entity::DATA_TYPE_POS:
                                        $r = [];
                                        for($i = 0; $i < 3; ++$i){
                                                $r[] = self::readLInt(substr($value, $offset, 4));
                                                $offset += 4;
                                        }
                                        break;
                                case Entity::DATA_TYPE_LONG:
                                        $r = self::readLLong(substr($value, $offset, 4));
                                        $offset += 8;
                                        break;
                                default:
                                        return [];

                        }
                        if($types === true){
                                $m[$bottom] = [$r, $type];
                        }else{
                                $m[$bottom] = $r;
                        }
                        $b = ord($value{$offset});
                        ++$offset;
                }

                return $m;
        }

        /**
         * Reads a byte boolean
         *
         * @param $b
         *
         * @return bool
         */
        public static function readBool($b){
                return self::readByte($b, false) === 0 ? false : true;
        }

        /**
         * Writes a byte boolean
         *
         * @param $b
         *
         * @return bool|string
         */
        public static function writeBool($b){
                return self::writeByte($b === true ? 1 : 0);
        }

        /**
         * Reads an unsigned/signed byte
         *
         * @param string $c
         * @param bool   $signed
         *
         * @return int
         */
        public static function readByte($c, $signed = true){
                $b = ord($c{0});

                if($signed){
                        if(PHP_INT_SIZE === 8){
                                return $b << 56 >> 56;
                        }else{
                                return $b << 24 >> 24;
                        }
                }else{
                        return $b;
                }
        }

        /**
         * Writes an unsigned/signed byte
         *
         * @param $c
         *
         * @return string
         */
        public static function writeByte($c){
                return chr($c);
        }

        /**
         * Reads a 16-bit unsigned big-endian number
         *
         * @param $str
         *
         * @return int
         */
        public static function readShort($str){
                return unpack("n", $str)[1];
        }

        /**
         * Reads a 16-bit signed big-endian number
         *
         * @param $str
         *
         * @return int
         */
        public static function readSignedShort($str){
                if(PHP_INT_SIZE === 8){
                        return unpack("n", $str)[1] << 48 >> 48;
                }else{
                        return unpack("n", $str)[1] << 16 >> 16;
                }
        }

        /**
         * Writes a 16-bit signed/unsigned big-endian number
         *
         * @param $value
         *
         * @return string
         */
        public static function writeShort($value){
                return pack("n", $value);
        }

        /**
         * Reads a 16-bit unsigned little-endian number
         *
         * @param      $str
         *
         * @return int
         */
        public static function readLShort($str){
                return unpack("v", $str)[1];
        }

        /**
         * Reads a 16-bit signed little-endian number
         *
         * @param      $str
         *
         * @return int
         */
        public static function readSignedLShort($str){
                if(PHP_INT_SIZE === 8){
                        return unpack("v", $str)[1] << 48 >> 48;
                }else{
                        return unpack("v", $str)[1] << 16 >> 16;
                }
        }

        /**
         * Writes a 16-bit signed/unsigned little-endian number
         *
         * @param $value
         *
         * @return string
         */
        public static function writeLShort($value){
                return pack("v", $value);
        }

        public static function readInt($str){
                if(strlen($str) != 4) return 0;
                if(PHP_INT_SIZE === 8){
                        return unpack("N", $str)[1] << 32 >> 32;
                }else{
                        return unpack("N", $str)[1];
                }
        }

        public static function writeInt($value){
                return pack("N", $value);
        }

        public static function readLInt($str){
                if(PHP_INT_SIZE === 8){
                        return unpack("V", $str)[1] << 32 >> 32;
                }else{
                        return unpack("V", $str)[1];
                }
        }

        public static function writeLInt($value){
                return pack("V", $value);
        }

        public static function readFloat($str){
                return ENDIANNESS === self::BIG_ENDIAN ? unpack("f", $str)[1] : unpack("f", strrev($str))[1];
        }

        public static function writeFloat($value){
                return ENDIANNESS === self::BIG_ENDIAN ? pack("f", $value) : strrev(pack("f", $value));
        }

        public static function readLFloat($str){
                return ENDIANNESS === self::BIG_ENDIAN ? unpack("f", strrev($str))[1] : unpack("f", $str)[1];
        }

        public static function writeLFloat($value){
                return ENDIANNESS === self::BIG_ENDIAN ? strrev(pack("f", $value)) : pack("f", $value);
        }

        public static function printFloat($value){
                return preg_replace("/(\\.\\d+?)0+$/", "$1", sprintf("%F", $value));
        }

        public static function readDouble($str){
                return ENDIANNESS === self::BIG_ENDIAN ? unpack("d", $str)[1] : unpack("d", strrev($str))[1];
        }

        public static function writeDouble($value){
                return ENDIANNESS === self::BIG_ENDIAN ? pack("d", $value) : strrev(pack("d", $value));
        }

        public static function readLDouble($str){
                return ENDIANNESS === self::BIG_ENDIAN ? unpack("d", strrev($str))[1] : unpack("d", $str)[1];
        }

        public static function writeLDouble($value){
                return ENDIANNESS === self::BIG_ENDIAN ? strrev(pack("d", $value)) : pack("d", $value);
        }

        public static function readLong($x){
                if(PHP_INT_SIZE === 8){
                        $int = unpack("N*", $x);
                        return ($int[1] << 32) | $int[2];
                }else{
                        $value = "0";
                        for($i = 0; $i < 8; $i += 2){
                                $value = bcmul($value, "65536", 0);
                                $value = bcadd($value, self::readShort(substr($x, $i, 2)), 0);
                        }

                        if(bccomp($value, "9223372036854775807") == 1){
                                $value = bcadd($value, "-18446744073709551616");
                        }

                        return $value;
                }
        }

        public static function writeLong($value){
                if(PHP_INT_SIZE === 8){
                        return pack("NN", $value >> 32, $value & 0xFFFFFFFF);
                }else{
                        $x = "";

                        if(bccomp($value, "0") == -1){
                                $value = bcadd($value, "18446744073709551616");
                        }

                        $x .= self::writeShort(bcmod(bcdiv($value, "281474976710656"), "65536"));
                        $x .= self::writeShort(bcmod(bcdiv($value, "4294967296"), "65536"));
                        $x .= self::writeShort(bcmod(bcdiv($value, "65536"), "65536"));
                        $x .= self::writeShort(bcmod($value, "65536"));

                        return $x;
                }
        }

        public static function readLLong($str){
                return self::readLong(strrev($str));
        }

        public static function writeLLong($value){
                return strrev(self::writeLong($value));
        }

        /*
         * -----------------------------------------------------------------
         * Varints (0.16 wire format)
         *
         * Unsigned varints are the LEB128 base-128 encoding; signed varints
         * are the zigzag variant (sign bit folded into the low bit).
         * -----------------------------------------------------------------
         */

        /**
         * Reads a signed (zigzag) varint32 from a stream.
         *
         * @param BinaryStream $stream
         *
         * @return int
         */
        public static function readVarInt($stream){
                $shift = PHP_INT_SIZE === 8 ? 63 : 31;
                $raw = self::readUnsignedVarInt($stream);
                $temp = ((($raw << $shift) >> $shift) ^ $raw) >> 1;

                return $temp ^ ($raw & (1 << $shift));
        }

        /**
         * Reads an unsigned varint32 from a stream.
         *
         * @param BinaryStream $stream
         *
         * @return int
         */
        public static function readUnsignedVarInt($stream){
                $value = 0;
                $i = 0;
                do{
                        if($i > 63){
                                throw new \UnexpectedValueException("Varint did not terminate after 10 bytes!");
                        }
                        $value |= (($b = $stream->getByte()) & 0x7f) << $i;
                        $i += 7;
                }while($b & 0x80);

                return $value;
        }

        /**
         * Writes a signed (zigzag) varint32.
         *
         * @param int $v
         *
         * @return string
         */
        public static function writeVarInt($v){
                return self::writeUnsignedVarInt(($v << 1) ^ ($v >> (PHP_INT_SIZE === 8 ? 63 : 31)));
        }

        /**
         * Writes an unsigned varint32.
         *
         * @param int $v
         *
         * @return string
         */
        public static function writeUnsignedVarInt($v){
                $buf = "";
                $loops = 0;
                do{
                        if($loops > 9){
                                throw new \UnexpectedValueException("Varint cannot be longer than 10 bytes!"); //for safety reasons
                        }
                        $w = $v & 0x7f;
                        if(($v >> 7) !== 0){
                                $w = $v | 0x80;
                        }
                        $buf .= self::writeByte($w);
                        $v = (($v >> 7) & (PHP_INT_MAX >> 6)); //PHP really needs a logical right-shift operator
                        ++$loops;
                }while($v);

                return $buf;
        }

        /*
         * -----------------------------------------------------------------
         * 1.1 varlongs
         *
         * 1.1 widened a few scalar fields (AnimatePacket's entity id) from
         * varint32 to varint64. Server-side values are small, so the wire
         * forms coincide; the helpers exist for parity with the spec.
         * -----------------------------------------------------------------
         */

        /**
         * Writes a signed (zigzag) varint64.
         *
         * @param int $v
         *
         * @return string
         */
        public static function writeVarLong($v){
                return self::writeUnsignedVarLong(($v << 1) ^ ($v >> 63));
        }

        /**
         * Writes an unsigned varint64.
         *
         * @param int $v
         *
         * @return string
         */
        public static function writeUnsignedVarLong($v){
                $buf = "";
                $loops = 0;
                do{
                        if($loops > 9){
                                throw new \UnexpectedValueException("Varlong cannot be longer than 10 bytes!");
                        }
                        $w = $v & 0x7f;
                        if(($v >> 7) !== 0){
                                $w = $v | 0x80;
                        }
                        $buf .= self::writeByte($w);
                        $v = (($v >> 7) & (PHP_INT_MAX >> 6));
                        ++$loops;
                }while($v);

                return $buf;
        }

        /**
         * Reads a signed (zigzag) varint64 from a stream.
         *
         * @param BinaryStream $stream
         *
         * @return int
         */
        public static function readVarLong($stream){
                $raw = self::readUnsignedVarLong($stream);

                return (($raw << 63) >> 63) ^ ($raw >> 1);
        }

        /**
         * Reads an unsigned varint64 from a stream.
         *
         * @param BinaryStream $stream
         *
         * @return int
         */
        public static function readUnsignedVarLong($stream){
                $value = 0;
                $i = 0;
                do{
                        if($i > 63){
                                throw new \UnexpectedValueException("Varlong did not terminate after 10 bytes!");
                        }
                        $value |= (($b = $stream->getByte()) & 0x7f) << $i;
                        $i += 7;
                }while($b & 0x80);

                return $value;
        }

        /*
         * -----------------------------------------------------------------
         * 0.16 metadata (protocol 91)
         *
         * The record layout changed (uvarint count/key/type) AND the key
         * numbers moved: nametag went 2 -> 4, air 1 -> 7, potion color 7 -> 8,
         * potion ambient 8 -> 9, lead holder 23 -> 38, and the booleans
         * (show nametag, silent, no-ai, leashed) folded into the DATA_FLAGS
         * long as bits 14, 17, 16 and 25.
         * -----------------------------------------------------------------
         */

        /**
         * 0.15 metadata key -> 0.16 metadata key for keys that survived.
         *
         * @var int[]
         */
        private static $metaKeys16 = [
                Entity::DATA_AIR => 7,             //short
                Entity::DATA_NAMETAG => 4,         //string
                Entity::DATA_POTION_COLOR => 8,    //int
                Entity::DATA_POTION_AMBIENT => 9   //byte
        ];

        /**
         * 0.15 metadata keys that became flag bits inside DATA_FLAGS.
         *
         * @var int[] 0.15 key => 0.16 flag bit
         */
        private static $metaFlagBits16 = [
                Entity::DATA_SHOW_NAMETAG => 14,
                Entity::DATA_SILENT => 17,
                Entity::DATA_NO_AI => 16,
                Entity::DATA_LEAD => 25
        ];

        /**
         * 0.15 metadata keys whose meaning is entity-class specific. Keys not
         * listed here that collide across classes (for example key 16 is
         * player flags, sheep colour, villager profession and bat resting)
         * stay unchanged outside the classes listed below, matching src16.
         *
         * @var array<string, int[]> context => [0.15 key => 0.16 key]
         */
        private static $metaKeys16Context = [
                'human' => [
                        16 => 27, //DATA_PLAYER_FLAGS
                        17 => 29  //DATA_PLAYER_BED_POSITION
                ],
                'creeper' => [
                        16 => 21, //DATA_SWELL_DIRECTION
                        17 => 19, //DATA_SWELL
                        18 => 20  //DATA_SWELL_OLD
                ],
                'boat' => [
                        20 => 2   //DATA_WOOD_ID -> DATA_VARIANT
                ]
        ];

        /**
         * Entity-class-specific 0.15 keys that became bits in DATA_FLAGS.
         *
         * @var array<string, int[]> context => [0.15 key => 0.16 flag bit]
         */
        private static $metaFlagBits16Context = [
                'bat' => [
                        16 => 19 //DATA_IS_RESTING -> DATA_FLAG_RESTING
                ],
                'creeper' => [
                        19 => 9  //DATA_POWERED -> DATA_FLAG_POWERED
                ]
        ];

        /**
         * Writes metadata in the 0.16 wire format.
         *
         * @param array            $data    0.15-style properties, [key => [type, value]]
         * @param string|null      $context Entity-specific metadata mapping
         * @param Protocol|null    $protocol wire protocol the metadata is for;
         *                                 1.0 widened the POS type to varints
         *
         * @return string
         */
        private static function writeMetadata16(array $data, $context = null, Protocol $protocol = null){
                $flags = 0;
                $hasFlags = false;

                /*
                 * 1.1 renumbered the DATA_FLAGS bits from RESTING (19) up: three
                 * new flags were inserted at 19-21, so every bit between 19 and
                 * 32 moved +3 and IDLING moved 36 -> 39. The mapping below takes
                 * a 0.16/1.0 bit and returns the bit the target wire expects.
                 */
                $meta110 = $protocol !== null && $protocol->has(ProtocolInfo::CAP_META_FLAGS_33);
                $flagBit = function($bit) use ($meta110){
                        if(!$meta110){
                                return $bit;
                        }
                        if($bit >= 19 and $bit <= 32){
                                return $bit + 3;
                        }
                        if($bit === 36){
                                return 39; //IDLING
                        }
                        return $bit;
                };

                if(isset($data[Entity::DATA_AIR])){
                        $air = (int) $data[Entity::DATA_AIR][1];
                        if($air > 400){
                                $air = 400;
                        }
                        $data[Entity::DATA_AIR] = [Entity::DATA_TYPE_SHORT, $air];
                        if($air >= 400){
                                //DATA_FLAG_BREATHING: bit 30 on 0.16/1.0, bit 33 on 1.1.
                                //Writing the 1.0 bit on the 1.1 wire marks the entity
                                //as GLIDING - 1.1 players have no elytra to glide with.
                                $flags |= 1 << $flagBit(30);
                        }
                        $hasFlags = true;
                        //DATA_MAX_AIR renumbered with the rest of the keys past
                        //40 on 1.0. Writing the 0.16 key there puts a bogus
                        //DATA_MARK_VARIANT on every entity, and the client draws
                        //the villager trade emerald over its head in answer.
                        if($protocol !== null and $protocol->has(ProtocolInfo::CAP_MAXAIR_43)){
                                $data[43] = [Entity::DATA_TYPE_SHORT, 400]; //DATA_MAX_AIR on 1.0
                        }else{
                                $data[44] = [Entity::DATA_TYPE_SHORT, 400]; //DATA_MAX_AIR on 0.16
                        }
                }

                if($meta110 and $context === 'human'){
                        //1.1 players need CAN_CLIMB (bit 19) to climb ladders;
                        //the reference implementation sets it at login.
                        $flags |= 1 << 19;
                        $hasFlags = true;
                }

                $ctxFlagBits = ($context !== null and isset(self::$metaFlagBits16Context[$context])) ? self::$metaFlagBits16Context[$context] : [];
                $folded = [];

                // First pass: collect every flag that now lives in DATA_FLAGS.
                foreach($data as $key => $d){
                        if($key === Entity::DATA_FLAGS){
                                $flags |= ((int) $d[1]) & 0x3f; //low bits mean the same
                                $hasFlags = true;
                        }elseif($key === 14){
                                //Ageable DATA_AGEABLE_FLAGS (bit 0) is DATA_FLAG_BABY (bit 11)
                                if(((int) $d[1] & 1) !== 0){
                                        $flags |= 1 << 11;
                                }
                                $hasFlags = true;
                                $folded[$key] = true;
                        }elseif(isset(self::$metaFlagBits16[$key])){
                                if((int) $d[1] !== 0){
                                        $flags |= 1 << $flagBit(self::$metaFlagBits16[$key]);
                                        if($key === Entity::DATA_SHOW_NAMETAG and $context === 'human'){
                                                //0.16 players/NPCs need CAN_SHOW_NAMETAG (14) and
                                                //ALWAYS_SHOW_NAMETAG (15), matching src16 Player::spawnTo.
                                                $flags |= 1 << 15;
                                        }
                                }
                                $hasFlags = true;
                                $folded[$key] = true;
                        }elseif(isset($ctxFlagBits[$key])){
                                if((int) $d[1] !== 0){
                                        $flags |= 1 << $flagBit($ctxFlagBits[$key]);
                                }
                                $hasFlags = true;
                                $folded[$key] = true;
                        }
                }

                $ctxKeys = ($context !== null and isset(self::$metaKeys16Context[$context])) ? self::$metaKeys16Context[$context] : [];
                $entries = [];

                // Second pass: remap keys and fold the flag records away.
                foreach($data as $key => $d){
                        if(isset($folded[$key])){
                                continue;
                        }
                        if($key === Entity::DATA_FLAGS){
                                $entries[Entity::DATA_FLAGS] = [Entity::DATA_TYPE_LONG, $flags];
                                continue;
                        }

                        $wireKey = $key;
                        if(isset($ctxKeys[$key])){
                                $wireKey = $ctxKeys[$key];
                                if($context === 'boat' and $key === 20){
                                        //0.16 DATA_VARIANT is an int, not a byte
                                        $d = [Entity::DATA_TYPE_INT, (int) $d[1]];
                                }
                        }elseif(isset(self::$metaKeys16[$key])){
                                $wireKey = self::$metaKeys16[$key];
                        }elseif($key === Entity::DATA_LEAD_HOLDER){
                                $wireKey = 38;
                        }
                        $entries[$wireKey] = $d;
                }

                if($hasFlags and !isset($entries[Entity::DATA_FLAGS])){
                        $entries[Entity::DATA_FLAGS] = [Entity::DATA_TYPE_LONG, $flags];
                }

                $stream = new BinaryStream();
                $stream->putUnsignedVarInt(count($entries));

                foreach($entries as $wireKey => $d){
                        $stream->putUnsignedVarInt($wireKey);
                        $stream->putUnsignedVarInt($d[0]);
                        switch($d[0]){
                                case Entity::DATA_TYPE_BYTE:
                                        $stream->putByte($d[1]);
                                        break;
                                case Entity::DATA_TYPE_SHORT:
                                        $stream->putLShort($d[1]); //signed!
                                        break;
                                case Entity::DATA_TYPE_INT:
                                        $stream->putVarInt($d[1]);
                                        break;
                                case Entity::DATA_TYPE_FLOAT:
                                        $stream->putLFloat($d[1]);
                                        break;
                                case Entity::DATA_TYPE_STRING:
                                        $stream->putUnsignedVarInt(strlen($d[1]));
                                        $stream->put($d[1]);
                                        break;
                                case Entity::DATA_TYPE_SLOT:
                                        self::putSlot16($stream, Item::get($d[1][0], $d[1][2], $d[1][1])); //id, damage, count
                                        break;
                                case Entity::DATA_TYPE_POS:
                                        if($protocol !== null and $protocol->has(ProtocolInfo::CAP_POS_VARINT)){
                                                // 1.0: three signed varints
                                                $stream->putVarInt((int) $d[1][0]);
                                                $stream->putVarInt((int) $d[1][1]);
                                                $stream->putVarInt((int) $d[1][2]);
                                        }else{
                                                // 0.16: varint x, byte y, varint z
                                                $stream->putBlockCoords((int) $d[1][0], (int) $d[1][1], (int) $d[1][2]);
                                        }
                                        break;
                                case Entity::DATA_TYPE_LONG:
                                        $stream->putVarInt($d[1]); //server entity ids fit comfortably
                                        break;
                                default:
                                        $stream->putByte(0);
                        }
                }

                return $stream->getBuffer();
        }

        /**
         * Writes an item the way the 0.16 wire writes slots: varint id,
         * varint aux (damage<<8|count), LShort-tagged NBT. A 1.1 Protocol
         * appends the canPlaceOn / canDestroy entry counts behind the NBT.
         *
         * @param BinaryStream $stream
         * @param Item         $item
         * @param Protocol|null $protocol
         */
        public static function putSlot16(BinaryStream $stream, Item $item, Protocol $protocol = null){
                if($item->getId() === 0){
                        $stream->putVarInt(0);

                        return;
                }

                $stream->putVarInt($item->getId());
                $auxValue = (($item->getDamage() === null ? -1 : $item->getDamage()) << 8) | $item->getCount();
                $stream->putVarInt($auxValue);
                $nbt = $item->getCompoundTag();
                $stream->putLShort(strlen($nbt));
                $stream->put($nbt);

                if($protocol !== null and $protocol->has(ProtocolInfo::CAP_SLOT_FILTERS)){
                        // 1.1: every non-empty slot ends with the two filter counts.
                        $stream->putUnsignedVarInt(0); //canPlaceOn entries
                        $stream->putUnsignedVarInt(0); //canDestroy entries
                }
        }

        /**
         * Reads an item the way the 0.16 wire writes slots. A 1.1 Protocol
         * expects the canPlaceOn / canDestroy entry counts behind the NBT.
         *
         * @param BinaryStream $stream
         * @param Protocol|null $protocol
         *
         * @return Item
         */
        public static function getSlot16(BinaryStream $stream, Protocol $protocol = null){
                $id = $stream->getVarInt();

                if($id <= 0){
                        return Item::get(0, 0, 0);
                }

                $auxValue = $stream->getVarInt();
                $data = $auxValue >> 8;
                $cnt = $auxValue & 0xff;

                $nbtLen = $stream->getLShort();
                $nbt = "";

                if($nbtLen > 0){
                        $nbt = $stream->get($nbtLen);
                }

                if($protocol !== null and $protocol->has(ProtocolInfo::CAP_SLOT_FILTERS)){
                        $stream->getUnsignedVarInt(); //canPlaceOn entries
                        $stream->getUnsignedVarInt(); //canDestroy entries
                }

                return Item::get($id, $data, $cnt, $nbt);
        }

        /**
         * Reads metadata in the 0.16 wire format back into 0.15-style properties.
         *
         * @param string         $value
         * @param bool           $types
         * @param Protocol|null  $protocol
         *
         * @return array
         */
        private static function readMetadata16($value, $types, Protocol $protocol = null){
                $stream = new BinaryStream();
                $stream->setBuffer($value);
                $count = $stream->getUnsignedVarInt();
                $data = [];

                $flags = null;
                for($i = 0; $i < $count; ++$i){
                        $wireKey = $stream->getUnsignedVarInt();
                        $type = $stream->getUnsignedVarInt();
                        $v = null;
                        switch($type){
                                case Entity::DATA_TYPE_BYTE:
                                        $v = $stream->getByte();
                                        break;
                                case Entity::DATA_TYPE_SHORT:
                                        $v = $stream->getLShort(true); //signed
                                        break;
                                case Entity::DATA_TYPE_INT:
                                        $v = $stream->getVarInt();
                                        break;
                                case Entity::DATA_TYPE_FLOAT:
                                        $v = $stream->getLFloat();
                                        break;
                                case Entity::DATA_TYPE_STRING:
                                        $len = $stream->getUnsignedVarInt();
                                        $v = $stream->get($len);
                                        break;
                                case Entity::DATA_TYPE_SLOT:
                                        $item = self::getSlot16($stream);
                                        $v = [$item->getId(), $item->getCount(), $item->getDamage()];
                                        break;
                                case Entity::DATA_TYPE_POS:
                                        $v = [0, 0, 0];
                                        if($protocol !== null and $protocol->has(ProtocolInfo::CAP_POS_VARINT)){
                                                $v[0] = $stream->getVarInt();
                                                $v[1] = $stream->getVarInt();
                                                $v[2] = $stream->getVarInt();
                                        }else{
                                                $stream->getBlockCoords($v[0], $v[1], $v[2]);
                                        }
                                        break;
                                case Entity::DATA_TYPE_LONG:
                                        $v = $stream->getVarInt();
                                        break;
                                case Entity::DATA_TYPE_VECTOR3F:
                                        $v = [0.0, 0.0, 0.0];
                                        $stream->getVector3f($v[0], $v[1], $v[2]);
                                        break;
                                default:
                                        $v = [];
                        }

                        if($wireKey === 0){
                                $flags = $v;
                                continue; //expanded below
                        }

                        $key = $wireKey;
                        if($wireKey === 4){
                                $key = Entity::DATA_NAMETAG;
                        }elseif($wireKey === 7){
                                $key = Entity::DATA_AIR;
                        }elseif($wireKey === 8){
                                $key = Entity::DATA_POTION_COLOR;
                        }elseif($wireKey === 9){
                                $key = Entity::DATA_POTION_AMBIENT;
                        }elseif($wireKey === 38){
                                $key = Entity::DATA_LEAD_HOLDER;
                        }

                        if($types === true){
                                $data[$key] = [$v, $type];
                        }else{
                                $data[$key] = $v;
                        }
                }

                if($flags !== null){
                        //unfold the 0.16 flag bits back into 0.15 properties
                        $bits = (int) $flags;
                        $data[Entity::DATA_FLAGS] = $types === true ? [$bits & 0x3f, Entity::DATA_TYPE_BYTE] : $bits & 0x3f;
                        foreach(self::$metaFlagBits16 as $src => $bit){
                                $v = (($bits >> $bit) & 1) === 1 ? 1 : 0;
                                $data[$src] = $types === true ? [$v, Entity::DATA_TYPE_BYTE] : $v;
                        }
                }

                return $data;
        }

}
