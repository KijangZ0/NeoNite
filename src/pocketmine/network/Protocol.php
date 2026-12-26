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

/**
 * One immutable, cached description of a wire protocol.
 *
 * A Protocol owns three things and nothing else:
 *   - the packet id table for that protocol (delegated to the packets themselves)
 *   - the RakLib encapsulation prefix its clients expect (empty from 1.1 on)
 *   - the set of capabilities its packets may rely on
 *
 * Instances are flyweights, so `===` on two Protocols is a valid identity test.
 * To add a protocol you add a case to the constructor, add its number to
 * ProtocolInfo::ACCEPTED_PROTOCOLS, and add its ids to the packets that were
 * renumbered. No new files, no new directories.
 */
final class Protocol{

        /** @var Protocol[] */
        private static $instances = [];

        /** @var int */
        private $number;

        /** @var string */
        private $prefix;

        /** @var int */
        private $capabilities;

        private function __construct($number){
                $this->number = (int) $number;

                switch($this->number){
                        case ProtocolInfo::V14:
                                $this->prefix = chr(ProtocolInfo::PREFIX_V14);
                                $this->capabilities = ProtocolInfo::CAP_COUNT_PREFIX;
                                break;

                        case ProtocolInfo::V15:
                                $this->prefix = chr(ProtocolInfo::PREFIX_V15);
                                $this->capabilities = ProtocolInfo::CAP_BYTE_ROTATION
                                        | ProtocolInfo::CAP_SCALED_ROTATION
                                        | ProtocolInfo::CAP_MODIFIERS
                                        | ProtocolInfo::CAP_DIMENSION_POS
                                        | ProtocolInfo::CAP_JWT_LOGIN;
                                break;

                        case ProtocolInfo::V16:
                                // Same encapsulation prefix as 0.15: the two are told
                                // apart by the protocol int inside the login packet,
                                // which the transport peeks at (RakLibInterface).
                                $this->prefix = chr(ProtocolInfo::PREFIX_V15);
                                $this->capabilities = ProtocolInfo::CAP_BYTE_ROTATION
                                        | ProtocolInfo::CAP_SCALED_ROTATION
                                        | ProtocolInfo::CAP_MODIFIERS
                                        | ProtocolInfo::CAP_JWT_LOGIN
                                        | ProtocolInfo::CAP_VARINT_WIRE
                                        | ProtocolInfo::CAP_NETWORK_NBT
                                        | ProtocolInfo::CAP_LOGIN_EDITION
                                        | ProtocolInfo::CAP_RESOURCE_PACKS
                                        | ProtocolInfo::CAP_COMMANDS;
                                break;

                        case ProtocolInfo::V100:
                                // 1.0.x keeps the 0xfe prefix and the 0.16 scalar
                                // alphabet; what changed is the body shapes the
                                // capability flags below describe. The modifiers
                                // int is gone (replaced by an attribute list),
                                // the pack handshake became a two-way state
                                // machine, and the chunk payload was re-sectioned.
                                $this->prefix = chr(ProtocolInfo::PREFIX_V15);
                                $this->capabilities = ProtocolInfo::CAP_BYTE_ROTATION
                                        | ProtocolInfo::CAP_SCALED_ROTATION
                                        | ProtocolInfo::CAP_JWT_LOGIN
                                        | ProtocolInfo::CAP_DIMENSION_POS
                                        | ProtocolInfo::CAP_VARINT_WIRE
                                        | ProtocolInfo::CAP_NETWORK_NBT
                                        | ProtocolInfo::CAP_LOGIN_EDITION
                                        | ProtocolInfo::CAP_RESOURCE_PACKS
                                        | ProtocolInfo::CAP_COMMANDS
                                        | ProtocolInfo::CAP_POS_VARINT
                                        | ProtocolInfo::CAP_ENTITY_ATTRIBUTES
                                        | ProtocolInfo::CAP_PITCH_FIRST
                                        | ProtocolInfo::CAP_USE_BLOCK_ID
                                        | ProtocolInfo::CAP_SETSLOT_FLAGS
                                        | ProtocolInfo::CAP_INV_ACTION_EXTRA
                                        | ProtocolInfo::CAP_RECIPE_ROW_MAJOR
                                        | ProtocolInfo::CAP_PACK_LSHORT
                                        | ProtocolInfo::CAP_PACK_STACK
                                        | ProtocolInfo::CAP_CHUNK_SECTIONS
                                        | ProtocolInfo::CAP_MAXAIR_43
                                        | ProtocolInfo::CAP_SELF_EID_REAL
                                        | ProtocolInfo::CAP_SOUND_RENUMBERED
                                        | ProtocolInfo::CAP_LEVEL_SOUND_EXTRA
                                        | ProtocolInfo::CAP_PARTICLE_RENUMBERED
                                        | ProtocolInfo::CAP_MOUSEOVER_ACK
                                        | ProtocolInfo::CAP_SERVER_SWING;
                                break;

                        case ProtocolInfo::V110:
                                // 1.1.x inherits the 1.0 body shapes (attribute
                                // lists, chunk sections, pack-stack handshake)
                                // and rewrote the transport: the encapsulation
                                // prefix is gone - an encapsulated payload starts
                                // with the packet id itself, and the batch moved
                                // to the freed 0xfe slot with the raw zlib stream
                                // behind it. The packets that differ carry their
                                // own 1.1 capability flags below.
                                $this->prefix = ""; //no encapsulation prefix on the 1.1 wire
                                $this->capabilities = ProtocolInfo::CAP_BYTE_ROTATION
                                        | ProtocolInfo::CAP_SCALED_ROTATION
                                        | ProtocolInfo::CAP_JWT_LOGIN
                                        | ProtocolInfo::CAP_DIMENSION_POS
                                        | ProtocolInfo::CAP_VARINT_WIRE
                                        | ProtocolInfo::CAP_NETWORK_NBT
                                        | ProtocolInfo::CAP_LOGIN_EDITION
                                        | ProtocolInfo::CAP_RESOURCE_PACKS
                                        | ProtocolInfo::CAP_COMMANDS
                                        | ProtocolInfo::CAP_POS_VARINT
                                        | ProtocolInfo::CAP_ENTITY_ATTRIBUTES
                                        | ProtocolInfo::CAP_PITCH_FIRST
                                        | ProtocolInfo::CAP_USE_BLOCK_ID
                                        | ProtocolInfo::CAP_SETSLOT_FLAGS
                                        | ProtocolInfo::CAP_INV_ACTION_EXTRA
                                        | ProtocolInfo::CAP_RECIPE_ROW_MAJOR
                                        | ProtocolInfo::CAP_PACK_LSHORT
                                        | ProtocolInfo::CAP_PACK_STACK
                                        | ProtocolInfo::CAP_CHUNK_SECTIONS
                                        | ProtocolInfo::CAP_MAXAIR_43
                                        | ProtocolInfo::CAP_RAW_WIRE
                                        | ProtocolInfo::CAP_ANIMATE_VARLONG
                                        | ProtocolInfo::CAP_NO_CONTAINER_SLOTS
                                        | ProtocolInfo::CAP_SETCONTENT_EID
                                        | ProtocolInfo::CAP_DISCONNECT_CONDITIONAL
                                        | ProtocolInfo::CAP_MOVE_TRAILING
                                        | ProtocolInfo::CAP_PLAYER_GAMEMODE
                                        | ProtocolInfo::CAP_GAMERULES
                                        | ProtocolInfo::CAP_PACK_UVARINT
                                        | ProtocolInfo::CAP_SLOT_FILTERS
                                        | ProtocolInfo::CAP_LOGIN_RAW_CHAIN
                                        | ProtocolInfo::CAP_META_FLAGS_33
                                        | ProtocolInfo::CAP_SELF_EID_REAL
                                        | ProtocolInfo::CAP_SOUND_RENUMBERED
                                        | ProtocolInfo::CAP_LEVEL_SOUND_EXTRA
                                        | ProtocolInfo::CAP_BLOCK_BREAK_EVENTS
                                        | ProtocolInfo::CAP_PARTICLE_RENUMBERED
                                        | ProtocolInfo::CAP_MOUSEOVER_ACK
                                        | ProtocolInfo::CAP_SERVER_SWING;
                                break;

                        default:
                                throw new \InvalidArgumentException("Unknown protocol " . $this->number);
                }
        }

        /**
         * Wire protocol for a number a client claimed.
         *
         * Aliases collapse onto the wire format that implements them, so a 0.14.0
         * client claiming 45 resolves to the same Protocol as one claiming 70.
         *
         * @param int $number
         *
         * @return Protocol
         */
        public static function resolve($number){
                $number = (int) $number;

                if(isset(ProtocolInfo::ALIASES[$number])){
                        $number = ProtocolInfo::ALIASES[$number];
                }

                return self::get($number);
        }

        /**
         * @param int $number
         *
         * @return Protocol
         */
        public static function get($number){
                $number = (int) $number;

                if(!isset(self::$instances[$number])){
                        if(!in_array($number, ProtocolInfo::WIRE_PROTOCOLS, true)){
                                throw new \InvalidArgumentException("Protocol $number is not implemented by this build");
                        }
                        self::$instances[$number] = new Protocol($number);
                }

                return self::$instances[$number];
        }

        /**
         * May a client that claims this number join?
         *
         * @param int $number
         *
         * @return bool
         */
        public static function accept($number){
                $number = (int) $number;

                if(isset(ProtocolInfo::ALIASES[$number])){
                        $number = ProtocolInfo::ALIASES[$number];
                }

                return in_array($number, ProtocolInfo::WIRE_PROTOCOLS, true);
        }

        /**
         * @return Protocol[] oldest first
         */
        public static function all(){
                $out = [];
                foreach(ProtocolInfo::WIRE_PROTOCOLS as $number){
                        $out[] = self::get($number);
                }

                return $out;
        }

        /**
         * @return Protocol
         */
        public static function current(){
                return self::get(ProtocolInfo::CURRENT_PROTOCOL);
        }

        /**
         * Protocol number advertised in the server-list ping. Older clients
         * still connect: admission is decided by ACCEPTED_PROTOCOLS at login.
         *
         * @return int
         */
        public static function advertised(){
                return ProtocolInfo::ADVERTISED_PROTOCOL;
        }

        /**
         * @return int
         */
        public function number(){
                return $this->number;
        }

        /**
         * RakLib encapsulation prefix, already packed as a one byte string.
         * Empty on the 1.1 wire: its packets are never prefixed, so the
         * encapsulated payload starts with the packet id itself.
         *
         * @return string
         */
        public function prefix(){
                return $this->prefix;
        }

        /**
         * @param int $capability one of the ProtocolInfo::CAP_* flags
         *
         * @return bool
         */
        public function has($capability){
                return ($this->capabilities & $capability) !== 0;
        }

        /**
         * @return int
         */
        public function capabilities(){
                return $this->capabilities;
        }

        /**
         * @param int $number
         *
         * @return bool
         */
        public function is($number){
                return $this->number === (int) $number;
        }

        /**
         * Wire id of a packet on this protocol.
         *
         * A packet declares its id for the newest protocol in NETWORK_ID and only
         * lists the older ids it was renumbered to in IDS. This is what replaces the
         * per-protocol packet folders.
         *
         * @param DataPacket|object|string $packet
         *
         * @return int
         */
        public function id($packet){
                $class = is_object($packet) ? get_class($packet) : (string) $packet;

                $ids = $class::IDS;
                if(isset($ids[$this->number])){
                        return $ids[$this->number];
                }

                return $class::NETWORK_ID;
        }

        /**
         * @param DataPacket|object|string $packet
         *
         * @return string short class name, e.g. "AddEntityPacket"
         */
        public function name($packet){
                $class = is_object($packet) ? get_class($packet) : (string) $packet;

                return substr($class, (int) strrpos($class, "\\") + 1);
        }

        /**
         * @return string
         */
        public function __toString(){
                return (string) $this->number;
        }
}
