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
 * Multi-version protocol vocabulary.
 *
 * There is exactly ONE packet class per packet in this code base. A packet never
 * asks "am I 0.14 or 0.15?" by name; it asks the Protocol it is bound to whether
 * a capability is present. That keeps version knowledge in a single place and
 * makes adding a protocol a matter of adding a case to Protocol, not of cloning
 * a directory tree.
 */
final class ProtocolInfo{

        /** Minecraft: Pocket Edition 0.14.x */
        const V14 = 70;

        /** Minecraft: Pocket Edition 0.15.10 */
        const V15 = 84;

        /** Minecraft: Pocket Edition 0.16 */
        const V16 = 91;

        /** Minecraft: Pocket Edition(wire format of 1.0.0 - 1.0.9) */
        const V100 = 100;

        /** Minecraft: Pocket Edition 1.1 (wire format of 1.1.0 - 1.1.7) */
        const V110 = 113;

        /**
         * Highest protocol this build speaks. New packets are written for this
         * protocol unless a different Protocol is bound to them.
         *
         * This stays at the 0.15 wire format: the packet classes are written
         * against it and V16 ids live in the per-packet IDS tables, exactly
         * like V14. See Protocol::advertised() for what goes into the ping.
         */
        const CURRENT_PROTOCOL = 84;

        /**
         * Protocol number shown in the server list ping. Can only carry one
         * number, so the newest supported client generation is advertised;
         * older clients still connect (see README).
         */
        const ADVERTISED_PROTOCOL = 113;

        /**
         * Protocol numbers a client is allowed to claim at login, oldest first.
         *
         * This is deliberately wider than WIRE_PROTOCOLS: a 0.14.0 client claims 45
         * and a 0.14.3 client claims 70, and both must be let in.
         */
        const ACCEPTED_PROTOCOLS = [
                41, 42, 43, 44, 45, 46, 60, 70, //0.14
                81, 82, 83, 84, //0.15
                91, //0.16
                100, 101, 102, 103, 104, 105, 106, 107, //1.0.0 - 1.0.9
                110, 111, 112, 113 //1.1.0 - 1.1.7
        ];

        /**
         * The distinct wire formats this build implements. Everything a client
         * claims is mapped onto one of these.
         */
        const WIRE_PROTOCOLS = [70, 84, 91, 100, 113];

        /**
         * Claimed protocol => wire protocol.
         *
         * 0.14.0 through 0.14.3 share one packet set in the upstream source, so
         * they all resolve to the 0.14 wire format.
         */
        const ALIASES = [
                41 => 70,
                42 => 70,
                43 => 70,
                44 => 70,
                45 => 70,
                46 => 70,
                60 => 70,
                81 => 84,
                82 => 84,
                83 => 84,
                101 => 100,
                102 => 100,
                103 => 100,
                104 => 100,
                105 => 100,
                106 => 100,
                107 => 100,
                110 => 113,
                111 => 113,
                112 => 113
        ];

        /*
         * Capability flags. A flag answers one question about the wire, never
         * "which version is this" - that is the whole point of the design.
         */

        /** 0.14 prefixes entity/record lists with a count int. */
        const CAP_COUNT_PREFIX = 0b00000001;

        /** 0.15 packs entity movement rotations as bytes, pitch first. */
        const CAP_BYTE_ROTATION = 0b00000010;

        /** 0.15 scales AddEntity yaw/pitch by ENTITY_ANGLE_SCALE. */
        const CAP_SCALED_ROTATION = 0b00000100;

        /** 0.15 sends an entity "modifiers" int inside AddEntity. */
        const CAP_MODIFIERS = 0b00001000;

        /** 0.15 sends the target position inside ChangeDimension. */
        const CAP_DIMENSION_POS = 0b00010000;

        /** 0.15 logins are zlib-compressed JWT chains. */
        const CAP_JWT_LOGIN = 0b00100000;

        /**
         * 0.16 rewrote the basic scalars: strings are uvarint-length prefixed,
         * slots are varint-composed, entity ids are (zigzag) varints, list
         * counts and most ints became varints, and batches prefix each
         * encapsulated packet with a uvarint length instead of an int.
         */
        const CAP_VARINT_WIRE = 0b01000000;

        /** 0.16 writes tile (block entity) NBT in the network format: varints. */
        const CAP_NETWORK_NBT = 0b10000000;

        /** 0.16 logins carry a game-edition byte after the protocol int. */
        const CAP_LOGIN_EDITION = 0b100000000;

        /** 0.16 clients expect a (possibly empty) resource pack handshake. */
        const CAP_RESOURCE_PACKS = 0b1000000000;

        /** 0.16 has the command packets (AvailableCommands / CommandStep). */
        const CAP_COMMANDS = 0b10000000000;

        /*
         * 1.0 capability flags. Same rule as above: one flag, one question
         * about the wire.
         */

        /**
         * 1.0 re-shaped block positions: the y coordinate became a varint
         * instead of a byte. Covers packet-level block coords (y unsigned)
         * and the entity-metadata POS type (y signed), which both changed.
         */
        const CAP_POS_VARINT = 0b100000000000;

        /** 1.0 AddEntity carries an attribute list instead of a modifiers int. */
        const CAP_ENTITY_ATTRIBUTES = 0b1000000000000;

        /** 1.0 AddEntity writes pitch before yaw. */
        const CAP_PITCH_FIRST = 0b10000000000000;

        /** 1.0 UseItem carries the placed block id behind the coordinates. */
        const CAP_USE_BLOCK_ID = 0b100000000000000;

        /** 1.0 ContainerSetSlot carries a trailing flags byte. */
        const CAP_SETSLOT_FLAGS = 0b1000000000000000;

        /**
         * 0.16 ItemFrameDropItem carries a slot behind the coordinates;
         * 1.0 dropped it. The flag is 0.16-only, like CAP_COUNT_PREFIX.
         */
        const CAP_ITEMFRAME_SLOT = 0b10000000000000000;

        /** 1.0 InventoryAction carries two extra varints behind the slot. */
        const CAP_INV_ACTION_EXTRA = 0b100000000000000000;

        /** 1.0 writes shaped-recipe ingredients row-major (height rows of width). */
        const CAP_RECIPE_ROW_MAJOR = 0b1000000000000000000;

        /**
         * 1.0 resource-pack entries use little-endian counts/sizes
         * (LShort entry counts, LLong pack sizes) instead of big-endian.
         */
        const CAP_PACK_LSHORT = 0b10000000000000000000;

        /**
         * 1.0 logins complete the resource-pack handshake before any world
         * data: the server must answer HAVE_ALL_PACKS with a ResourcePackStack
         * and wait for STATUS_COMPLETED before StartGame. 0.16 just streamed
         * everything and ignored the client's answer.
         */
        const CAP_PACK_STACK = 0b100000000000000000000;

        /**
         * 1.0 chunk payloads are section-interleaved: a subchunk count byte,
         * then per section (version byte + ids + data + sky light + block
         * light), a short heightmap, plain biome ids, a border-block count and
         * varint-coded extra data. 0.16 sent one flat blob and an order byte.
         */
        const CAP_CHUNK_SECTIONS = 0b1000000000000000000000;

        /**
         * 1.0 renumbered the entity metadata keys past 40 (NPC skin 41,
         * URL 42, MAX_AIR 43, MARK_VARIANT 44), one below their 0.16 numbers
         * (URL 43, MAX_AIR 44, MARK_VARIANT 45). The flag asks which key
         * carries MAX_AIR: 43 on 1.0 and 1.1, 44 on 0.16.
         */
        const CAP_MAXAIR_43 = 0b10000000000000000000000;

        /*
         * 1.1 capability flags. Same rule as above: one flag, one question
         * about the wire.
         */

        /**
         * 1.1 dropped the RakLib encapsulation prefix: an encapsulated
         * payload starts with the packet id itself, and the batch packet
         * moved to id 0xfe carrying the raw zlib stream (no length prefix).
         */
        const CAP_RAW_WIRE = 0b100000000000000000000000;

        /** 1.1 Animate writes the action as a uvarint and the eid as a varlong. */
        const CAP_ANIMATE_VARLONG = 0b1000000000000000000000000;

        /** 1.1 ContainerOpen lost the slots varint that followed the type. */
        const CAP_NO_CONTAINER_SLOTS = 0b10000000000000000000000000;

        /** 1.1 ContainerSetContent carries a uvarint window id and a target eid. */
        const CAP_SETCONTENT_EID = 0b100000000000000000000000000;

        /** 1.1 Disconnect omits the message when the screen is hidden. */
        const CAP_DISCONNECT_CONDITIONAL = 0b1000000000000000000000000000;

        /** 1.1 movement packets carry a trailing field (MoveEntity byte, MovePlayer eid). */
        const CAP_MOVE_TRAILING = 0b10000000000000000000000000000;

        /** 1.1 StartGame writes the player gamemode behind the entity ids. */
        const CAP_PLAYER_GAMEMODE = 0b100000000000000000000000000000;

        /** 1.1 StartGame writes a gamerule count and a premium world template id. */
        const CAP_GAMERULES = 0b1000000000000000000000000000000;

        /** 1.1 ResourcePackStack counts its entries with uvarints instead of LShorts. */
        const CAP_PACK_UVARINT = 0b10000000000000000000000000000000;

        /**
         * 1.1 appended canPlaceOn / canDestroy entry counts (two uvarints)
         * behind the NBT of every non-empty slot. 0.16 and 1.0 slots end at
         * the NBT.
         */
        const CAP_SLOT_FILTERS = 0b1000000000000000000000000000000000;

        /**
         * 1.1 dropped the zlib wrapper around the login JWT chain: the
         * uvarint-length blob behind the edition byte is the raw chain,
         * while 0.16 and 1.0 still deflate it.
         */
        const CAP_LOGIN_RAW_CHAIN = 0b100000000000000000000000000000000;

        /**
         * 1.1 renumbered the entity metadata DATA_FLAGS bits: three new
         * flags (CAN_CLIMB 19, SWIMMER 20, CAN_FLY 21) were inserted, so
         * every bit from RESTING (19) through STACKABLE (32) moved up by
         * three, and IDLING moved 36 -> 39. A 1.0 bit on the 1.1 wire lands
         * on the wrong flag - bit 30 reads as GLIDING where 1.0 meant
         * BREATHING, and 1.1 has no player elytra to glide with.
         */
        const CAP_META_FLAGS_33 = 0b100000000000000000000000000000000000;

        /**
         * 1.0 and 1.1 identify the local player by the entity runtime id
         * StartGame announced, so every packet the client receives about
         * itself (attributes, metadata, effects, held item, its armor
         * container, its own movement) carries the holder's real id.
         * 0.14-0.16 clients instead expect the legacy convention where
         * "id 0" means "you" in those self-targeting packets.
         */
        const CAP_SELF_EID_REAL = 0b1000000000000000000000000000000000000;

        /**
         * 1.0 renumbered the LevelEvent sound table (pop 1030, offhand item
         * frame placement 1042, ...); 1.1 keeps that table. The engine's
         * sound classes speak the 0.15 table, so their events need translating
         * before they reach these clients.
         */
        const CAP_SOUND_RENUMBERED = 0b10000000000000000000000000000000000000;

        /**
         * 1.0 renumbered the particle type ids that ride inside the
         * EVENT_ADD_PARTICLE_MASK event id (smoke 3 -> 4, explode 4 -> 5,
         * ...). The engine's particle classes speak the 0.14-0.16 table,
         * so the id has to be translated before it reaches these clients -
         * otherwise they render a different particle than the 0.14-0.16
         * players standing next to them ("particle mismatch").
         */
        const CAP_PARTICLE_RENUMBERED = 0b1000000000000000000000000000000000000000000000;

        /**
         * 1.0 and 1.1 clients only show the interact action button ("Ride"
         * on a boat, ...) after the server acknowledges their entity
         * mouseover: the client sends InteractPacket ACTION_MOUSEOVER and
         * waits for the same packet back, plus the interactive-tag metadata
         * that carries the button text. 0.14-0.16 clients draw the button
         * entirely on their own.
         */
        const CAP_MOUSEOVER_ACK = 0b10000000000000000000000000000000000000000000000;

        /**
         * 1.0 and 1.1 clients are unreliable animation peers: they attach no
         * AnimatePacket to many of their clicks (attack, start mining, block
         * place), and they do not reliably render their own swing locally
         * either - the acting client needs the animation echoed back to show
         * it. The server therefore synthesizes the arm swing for every such
         * click (Player::broadcastArmSwing) and relays whatever the client
         * does send back to itself. 0.14-0.16 clients both send the packet
         * and animate locally, so they are rebroadcast the usual way.
         */
        const CAP_SERVER_SWING = 0b100000000000000000000000000000000000000000000000;

        /**
         * 1.0 and 1.1 LevelSoundEvent carries extraData where 0.16 carried
         * volume, and their sound enum is the 1.0 numbering (1.1 adds entries).
         */
        const CAP_LEVEL_SOUND_EXTRA = 0b100000000000000000000000000000000000000;

        /**
         * 1.1 has block-break progress events: PlayerAction ACTION_CONTINUE_BREAK
         * and LevelEvent BLOCK_START_BREAK / BLOCK_STOP_BREAK / PUNCH_BLOCK.
         */
        const CAP_BLOCK_BREAK_EVENTS = 0b10000000000000000000000000000000000000000;

        /*
         * Packet ids that exist ONLY on the 0.16 wire. Their numbers overlap
         * the 0.15 id space (e.g. 0x07 is Text on 0.15 but ResourcePacksInfo on
         * 0.16), which is why they live here and not in protocol/Info.php.
         */
        const V16_RESOURCE_PACKS_INFO_PACKET = 0x07;
        const V16_RESOURCE_PACK_CLIENT_RESPONSE_PACKET = 0x09;
        const V16_ADD_HANGING_ENTITY_PACKET = 0x11;
        const V16_LEVEL_SOUND_EVENT_PACKET = 0x1a;
        const V16_INVENTORY_ACTION_PACKET = 0x2e;
        const V16_SET_COMMANDS_ENABLED_PACKET = 0x3a;
        const V16_SPAWN_EXPERIENCE_ORB_PACKET = 0x40;
        const V16_REPLACE_SELECTED_ITEM_PACKET = 0x46;
        const V16_ADD_ITEM_PACKET = 0x49;
        const V16_AVAILABLE_COMMANDS_PACKET = 0x4b;
        const V16_COMMAND_STEP_PACKET = 0x4c;

        /*
         * Packet ids that exist ONLY on the 1.0 wire. Kept here for the same
         * reason as the V16 block above: their numbers overlap the id space of
         * every other protocol.
         */
        const V100_SERVER_TO_CLIENT_HANDSHAKE_PACKET = 0x03;
        const V100_CLIENT_TO_SERVER_HANDSHAKE_PACKET = 0x04;
        const V100_RESOURCE_PACK_STACK_PACKET = 0x08;
        const V100_RIDER_JUMP_PACKET = 0x15;
        const V100_BLOCK_PICK_REQUEST_PACKET = 0x23;
        const V100_PLAYER_FALL_PACKET = 0x26;
        const V100_CLIENTBOUND_MAP_ITEM_DATA_PACKET = 0x43;
        const V100_MAP_INFO_REQUEST_PACKET = 0x44;
        const V100_REPLACE_ITEM_IN_SLOT_PACKET = 0x48;
        const V100_CAMERA_PACKET = 0x4a;
        const V100_BOSS_EVENT_PACKET = 0x4c;
        const V100_SHOW_CREDITS_PACKET = 0x4d;
        const V100_COMMAND_BLOCK_UPDATE_PACKET = 0x50;
        const V100_UPDATE_TRADE_PACKET = 0x51;
        const V100_RESOURCE_PACK_DATA_INFO_PACKET = 0x52;
        const V100_RESOURCE_PACK_CHUNK_DATA_PACKET = 0x53;
        const V100_RESOURCE_PACK_CHUNK_REQUEST_PACKET = 0x54;
        const V100_TRANSFER_PACKET = 0x55;
        const V100_PLAY_SOUND_PACKET = 0x56;
        const V100_STOP_SOUND_PACKET = 0x57;
        const V100_SET_TITLE_PACKET = 0x58;

        /*
         * Packet ids that exist ONLY on the 1.1 wire. The batch is not
         * listed here because 0xfe is the encapsulation-level id the
         * transport special-cases; see BatchPacket.
         */
        const V110_ENTITY_FALL_PACKET = 0x25;

        /** RakLib encapsulation prefix used by 0.14 clients. */
        const PREFIX_V14 = 0x8e;

        /** RakLib encapsulation prefix used by 0.15 and 0.16 clients. */
        const PREFIX_V15 = 0xfe;

        /** Byte-packed angles cover a full circle in 256 steps. */
        const ANGLE_STEP = 360.0 / 256;

        /** 0.15 re-scales entity spawn angles by this factor. */
        const ENTITY_ANGLE_SCALE = 0.71111;

        /** Upper bound for an inflated login blob. */
        const MAX_LOGIN_BYTES = 1024 * 1024 * 64;

        /**
         * 0.16 re-scales entity spawn angles the same way 0.15 does, but with
         * the constant written as a ratio: 256 / 360. It is numerically the
         * ENTITY_ANGLE_SCALE below, so the flag is shared.
         */

        /** Upper bound for a uvarint on the wire, in bytes. */
        const MAX_VARINT_BYTES = 10;

        /**
         * Claimed protocol => the game version the client is running, for
         * display purposes (nametags, status lines).
         *
         * Labels follow the Minecraft Wiki protocol table: 41-44 are the
         * 0.14.0 development builds, 81/82 are shared by the hotfix pairs
         * 0.15.0/0.15.1 and 0.15.4/0.15.6.
         */
        const VERSION_LABELS = [
                41 => "0.14.0", 42 => "0.14.0", 43 => "0.14.0", 44 => "0.14.0",
                45 => "0.14.0", 46 => "0.14.1", 60 => "0.14.2", 70 => "0.14.3",
                81 => "0.15.0", 82 => "0.15.4", 83 => "0.15.9", 84 => "0.15.10",
                91 => "0.16",
                100 => "1.0.0", 101 => "1.0.1", 102 => "1.0.2", 103 => "1.0.3",
                104 => "1.0.4", 105 => "1.0.5", 106 => "1.0.6",
                107 => "1.0.9",
                110 => "1.1.0", 111 => "1.1.1", 112 => "1.1.2",
                113 => "1.1.5" //1.1.3 through 1.1.7 share the claim 113
        ];

        /**
         * Human-readable version of a protocol a client claimed at login,
         * e.g. "0.14.3" for 70. Unknown claims resolve to "unknown".
         *
         * @param int $protocol claimed protocol number
         *
         * @return string
         */
        public static function versionLabel($protocol){
                $protocol = (int) $protocol;

                return isset(self::VERSION_LABELS[$protocol]) ? self::VERSION_LABELS[$protocol] : "unknown";
        }
}
