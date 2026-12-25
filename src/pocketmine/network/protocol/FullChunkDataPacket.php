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

use pocketmine\level\format\Chunk;
use pocketmine\nbt\NBT;
use pocketmine\network\ProtocolInfo;
use pocketmine\utils\Binary;
use pocketmine\utils\BinaryStream;

class FullChunkDataPacket extends DataPacket{
        const NETWORK_ID = Info::FULL_CHUNK_DATA_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0xbf,
                ProtocolInfo::V16 => 0x39,
                ProtocolInfo::V100 => 0x3b,
                ProtocolInfo::V110 => 0x3a];

        const ORDER_COLUMNS = 0;
        const ORDER_LAYERED = 1;

        public $chunkX;
        public $chunkZ;
        public $order = self::ORDER_COLUMNS;
        public $data;

        public function decode(){

        }

        public function encode(){
                $this->reset();

                if($this->getProtocol()->has(ProtocolInfo::CAP_CHUNK_SECTIONS)){
                        // 1.0: no order byte, and the payload itself is a
                        // section-interleaved structure - see convertChunk100().
                        $data = $this->convertChunk100($this->data);
                        $this->putVarInt($this->chunkX);
                        $this->putVarInt($this->chunkZ);
                        $this->putString($data);

                        return;
                }

                if($this->getProtocol()->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        // 0.16: varint coords and a string-framed payload. The chunk
                        // payload itself (ids/data/light/heightmap/biomes) is shared,
                        // but tile-entity NBT at the tail uses the network NBT format.
                        $data = $this->convertTileNBT16($this->data);
                        $this->putVarInt($this->chunkX);
                        $this->putVarInt($this->chunkZ);
                        $this->putByte($this->order);
                        $this->putUnsignedVarInt(strlen($data));
                        $this->put($data);

                        return;
                }

                $this->putInt($this->chunkX);
                $this->putInt($this->chunkZ);
                $this->putByte($this->order);
                $this->putInt(strlen($this->data));
                $this->put($this->data);
        }

        /**
         * Re-encodes the trailing tile-entity NBT of a chunk payload from the
         * classic little-endian format into the 0.16 network NBT format.
         *
         * @param string $data
         *
         * @return string
         */
        private function convertTileNBT16($data){
                $sections = Chunk::SECTION_COUNT;
                // block ids + data + sky light + block light + heightmap + biome colors
                $offset = $sections * 4096 + $sections * 2048 * 3 + 256 + 1024;
                if(strlen($data) < $offset + 4){
                        return $data;
                }
                $extraCount = Binary::readLInt(substr($data, $offset, 4));
                $tileOffset = $offset + 4 + $extraCount * 6;
                if($tileOffset >= strlen($data)){
                        return $data;
                }

                $tiles = substr($data, $tileOffset);
                try{
                        $nbt = new NBT(NBT::LITTLE_ENDIAN);
                        $nbt->read($tiles, true, false);
                        $converted = $nbt->write(true);
                        if($converted === false){
                                return $data;
                        }

                        return substr($data, 0, $tileOffset) . $converted;
                }catch(\Throwable $e){
                        return $data;
                }
        }

        /**
         * Rebuilds the engine's flat chunk payload in the 1.0 shape.
         *
         * The engine payload (0.14/0.15/0.16 shape) is, macro-wise:
         *   ids[sections*4096] data[sections*2048] skyLight[sections*2048]
         *   blockLight[sections*2048] heightmap[256] biomeColors[1024]
         *   extra: LInt count, [LInt key, LShort value]* tiles
         *
         * but the 3D bytes are NOT stored per-section, so slicing 4096-byte
         * blocks out of it would scramble the world. The byte order depends
         * on the provider the chunk came from ($order):
         *
         *   ORDER_COLUMNS (McRegion, LevelDB): a flat column layout, index
         *     (x << 11) | (z << 7) | y - every (x, z) column holds its 128
         *     blocks in one contiguous run, so a 16-high section is scattered
         *     over 256 runs of 16 bytes (8 for the nibble arrays).
         *
         *   ORDER_LAYERED (Anvil): eight contiguous 4096/2048-byte sections,
         *     each internally (y << 8) | (z << 4) | x - x varies fastest.
         *
         * 1.0 expects 16-high sections, each internally
         *   (x << 8) | (z << 4) | y - y varies fastest - with the nibble
         * arrays at (x << 7) | (z << 3) | (y >> 1), even y in the low nibble.
         *
         * The tail is:
         *   heightmap: 256 LShorts (2D order (z << 4) | x, unchanged)
         *   biomeIds: 256 bytes (top byte of each biome colour)
         *   byte border block count (always 0)
         *   extra: zigzag varint count, [zigzag varint key, LShort value]*
         *     with the key re-packed from (x << 11 | z << 7 | y) to
         *     (x << 12 | z << 8 | y)
         *   tiles: network NBT, same encoding the 0.16 path produces
         *
         * Trailing all-air sections are dropped: 1.0 only accepts a
         * contiguous stack, so the count is "highest section with blocks
         * plus one" - which also halves the payload size for typical
         * terrain, matching the reference 1.0 server.
         *
         * @param string $data engine-format chunk payload
         *
         * @return string
         */
        private function convertChunk100($data){
                $sections = Chunk::SECTION_COUNT;
                $idsLen = $sections * 4096;
                $dataLen = $sections * 2048;
                $payloadLen = $idsLen + $dataLen * 3 + 256 + 1024;
                if(strlen($data) < $payloadLen){
                        // not an engine-shaped payload; send it as-is rather
                        // than mangling it (matches the 0.16 path's fallback)
                        return $data;
                }

                $ids = substr($data, 0, $idsLen);
                $blocks = substr($data, $idsLen, $dataLen);
                $skyLight = substr($data, $idsLen + $dataLen, $dataLen);
                $blockLight = substr($data, $idsLen + $dataLen * 2, $dataLen);
                $heightmap = substr($data, $idsLen + $dataLen * 3, 256);
                $biomeColors = substr($data, $idsLen + $dataLen * 3 + 256, 1024);

                $layered = $this->order === self::ORDER_LAYERED;

                $emptyIds = str_repeat("\x00", 4096);
                $sectionIds = [];
                $sectionBlobs = [];
                for($s = 0; $s < $sections; ++$s){
                        if($layered){
                                $sIds = self::transposeSectionIds(substr($ids, $s * 4096, 4096));
                                $sData = self::transposeSectionNibbles(substr($blocks, $s * 2048, 2048));
                                $sSky = self::transposeSectionNibbles(substr($skyLight, $s * 2048, 2048));
                                $sBlock = self::transposeSectionNibbles(substr($blockLight, $s * 2048, 2048));
                        }else{
                                $sIds = "";
                                $sData = "";
                                $sSky = "";
                                $sBlock = "";
                                for($x = 0; $x < 16; ++$x){
                                        for($z = 0; $z < 16; ++$z){
                                                // column (x, z): 16 ids and 8 nibble
                                                // bytes of this 16-high section
                                                $sIds .= substr($ids, ($x << 11) | ($z << 7) | ($s << 4), 16);
                                                $nBase = ($x << 10) | ($z << 6) | ($s << 3);
                                                $sData .= substr($blocks, $nBase, 8);
                                                $sSky .= substr($skyLight, $nBase, 8);
                                                $sBlock .= substr($blockLight, $nBase, 8);
                                        }
                                }
                        }

                        $sectionIds[$s] = $sIds;
                        $sectionBlobs[$s] = "\x00" . $sIds . $sData . $sSky . $sBlock;
                }

                // 1.0 wants a contiguous stack; trailing empty sections are
                // simply not sent (the client fills them with air)
                $sendCount = $sections;
                while($sendCount > 1 and $sectionIds[$sendCount - 1] === $emptyIds){
                        --$sendCount;
                }

                $out = chr($sendCount);
                for($s = 0; $s < $sendCount; ++$s){
                        $out .= $sectionBlobs[$s];
                }

                // heightmap bytes became little-endian shorts
                for($i = 0; $i < 256; ++$i){
                        $out .= substr($heightmap, $i, 1) . "\x00";
                }

                // biome colors became single biome-id bytes (the top byte)
                for($i = 0; $i < 256; ++$i){
                        $out .= $biomeColors[$i * 4];
                }

                // border block array count; the engine never sends one
                $out .= "\x00";

                // extra data: LInt-framed with the legacy key packing ->
                // zigzag varints with the 1.0 key packing
                $offset = $payloadLen;
                if(strlen($data) >= $offset + 4){
                        $extraCount = Binary::readLInt(substr($data, $offset, 4));
                        $extra = new BinaryStream();
                        $extra->putVarInt(max(0, $extraCount));
                        for($i = 0; $i < $extraCount and $offset + 10 + $i * 6 <= strlen($data); ++$i){
                                $key = Binary::readLInt(substr($data, $offset + 4 + $i * 6, 4));
                                $value = Binary::readLShort(substr($data, $offset + 8 + $i * 6, 2));
                                $x = ($key >> 11) & 0x1f;
                                $z = ($key >> 7) & 0x0f;
                                $y = $key & 0x7f;
                                $extra->putVarInt(($x << 12) | ($z << 8) | $y);
                                $extra->putLShort($value);
                        }
                        $out .= $extra->getBuffer();
                        $tiles = substr($data, $offset + 4 + $extraCount * 6);
                }else{
                        $out .= "\x00";
                        $tiles = "";
                }

                if($tiles !== ""){
                        try{
                                $nbt = new NBT(NBT::LITTLE_ENDIAN);
                                $nbt->read($tiles, true, false);
                                $converted = $nbt->write(true);
                                if($converted !== false){
                                        $out .= $converted;
                                }
                        }catch(\Throwable $e){
                                // tiles stay off; better an unrendered tile than a broken chunk
                        }
                }

                return $out;
        }

        /**
         * Layered (Anvil) section ids are (y << 8) | (z << 4) | x; 1.0 wants
         * (x << 8) | (z << 4) | y. The permutation is built once and reused.
         *
         * @param string $src 4096 bytes, layered order
         *
         * @return string 4096 bytes, section order
         */
        private static function transposeSectionIds($src){
                if(self::$layeredIdPerm === null){
                        $perm = [];
                        for($x = 0; $x < 16; ++$x){
                                for($z = 0; $z < 16; ++$z){
                                        for($y = 0; $y < 16; ++$y){
                                                $perm[($x << 8) | ($z << 4) | $y] = ($y << 8) | ($z << 4) | $x;
                                        }
                                }
                        }
                        self::$layeredIdPerm = $perm;
                }

                $out = "";
                foreach(self::$layeredIdPerm as $srcIndex){
                        $out .= $src[$srcIndex];
                }

                return $out;
        }

        /**
         * Layered (Anvil) nibble arrays are (y << 7) | (z << 3) | (x >> 1)
         * with even x in the low nibble; 1.0 wants (x << 7) | (z << 3) |
         * (y >> 1) with even y in the low nibble. The permutation is built
         * once and reused.
         *
         * @param string $src 2048 bytes, layered order
         *
         * @return string 2048 bytes, section order
         */
        private static function transposeSectionNibbles($src){
                if(self::$layeredNibblePerm === null){
                        $perm = []; // target nibble index => source nibble index
                        for($x = 0; $x < 16; ++$x){
                                for($z = 0; $z < 16; ++$z){
                                        for($y = 0; $y < 16; ++$y){
                                                $t = ((($x << 7) | ($z << 3) | ($y >> 1)) << 1) | ($y & 1);
                                                $s = ((($y << 7) | ($z << 3) | ($x >> 1)) << 1) | ($x & 1);
                                                $perm[$t] = $s;
                                        }
                                }
                        }
                        self::$layeredNibblePerm = $perm;
                }

                $out = str_repeat("\x00", 2048);
                for($t = 0; $t < 4096; $t += 2){
                        $a = self::$layeredNibblePerm[$t];
                        $b = self::$layeredNibblePerm[$t + 1];
                        $nA = (ord($src[$a >> 1]) >> (($a & 1) * 4)) & 0x0f;
                        $nB = (ord($src[$b >> 1]) >> (($b & 1) * 4)) & 0x0f;
                        $out[$t >> 1] = chr($nA | ($nB << 4));
                }

                return $out;
        }

        /** @var int[]|null target byte index => source byte index, layered ids */
        private static $layeredIdPerm = null;

        /** @var int[]|null target nibble index => source nibble index, layered nibbles */
        private static $layeredNibblePerm = null;

}
