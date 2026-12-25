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

use pocketmine\network\protocol\AddEntityPacket;
use pocketmine\network\protocol\AddHangingEntityPacket;
use pocketmine\network\protocol\AddItemEntityPacket;
use pocketmine\network\protocol\AddItemPacket;
use pocketmine\network\protocol\AddPaintingPacket;
use pocketmine\network\protocol\AddPlayerPacket;
use pocketmine\network\protocol\AdventureSettingsPacket;
use pocketmine\network\protocol\AnimatePacket;
use pocketmine\network\protocol\AvailableCommandsPacket;
use pocketmine\network\protocol\BatchPacket;
use pocketmine\network\protocol\BlockEntityDataPacket;
use pocketmine\network\protocol\BlockEventPacket;
use pocketmine\network\protocol\BlockPickRequestPacket;
use pocketmine\network\protocol\BossEventPacket;
use pocketmine\network\protocol\CameraPacket;
use pocketmine\network\protocol\ChangeDimensionPacket;
use pocketmine\network\protocol\ChunkRadiusUpdatedPacket;
use pocketmine\network\protocol\ClientToServerHandshakePacket;
use pocketmine\network\protocol\ClientboundMapItemDataPacket;
use pocketmine\network\protocol\CommandBlockUpdatePacket;
use pocketmine\network\protocol\CommandStepPacket;
use pocketmine\network\protocol\ContainerClosePacket;
use pocketmine\network\protocol\ContainerOpenPacket;
use pocketmine\network\protocol\ContainerSetContentPacket;
use pocketmine\network\protocol\ContainerSetDataPacket;
use pocketmine\network\protocol\ContainerSetSlotPacket;
use pocketmine\network\protocol\CraftingDataPacket;
use pocketmine\network\protocol\CraftingEventPacket;
use pocketmine\network\protocol\DataPacket;
use pocketmine\network\protocol\DisconnectPacket;
use pocketmine\network\protocol\DropItemPacket;
use pocketmine\network\protocol\EntityEventPacket;
use pocketmine\network\protocol\EntityFallPacket;
use pocketmine\network\protocol\ExplodePacket;
use pocketmine\network\protocol\FullChunkDataPacket;
use pocketmine\network\protocol\HurtArmorPacket;
use pocketmine\network\protocol\Info;
use pocketmine\network\protocol\InteractPacket;
use pocketmine\network\protocol\InventoryActionPacket;
use pocketmine\network\protocol\ItemFrameDropItemPacket;
use pocketmine\network\protocol\LevelEventPacket;
use pocketmine\network\protocol\LevelSoundEventPacket;
use pocketmine\network\protocol\LoginPacket;
use pocketmine\network\protocol\MapInfoRequestPacket;
use pocketmine\network\protocol\MobArmorEquipmentPacket;
use pocketmine\network\protocol\MobEffectPacket;
use pocketmine\network\protocol\MobEquipmentPacket;
use pocketmine\network\protocol\MoveEntityPacket;
use pocketmine\network\protocol\MovePlayerPacket;
use pocketmine\network\protocol\PlaySoundPacket;
use pocketmine\network\protocol\PlayStatusPacket;
use pocketmine\network\protocol\PlayerActionPacket;
use pocketmine\network\protocol\PlayerFallPacket;
use pocketmine\network\protocol\PlayerInputPacket;
use pocketmine\network\protocol\PlayerListPacket;
use pocketmine\network\protocol\RemoveBlockPacket;
use pocketmine\network\protocol\RemoveEntityPacket;
use pocketmine\network\protocol\RemovePlayerPacket;
use pocketmine\network\protocol\ReplaceSelectedItemPacket;
use pocketmine\network\protocol\RequestChunkRadiusPacket;
use pocketmine\network\protocol\RespawnPacket;
use pocketmine\network\protocol\ResourcePackClientResponsePacket;
use pocketmine\network\protocol\ResourcePackChunkDataPacket;
use pocketmine\network\protocol\ResourcePackChunkRequestPacket;
use pocketmine\network\protocol\ResourcePackDataInfoPacket;
use pocketmine\network\protocol\ResourcePackStackPacket;
use pocketmine\network\protocol\ResourcePacksInfoPacket;
use pocketmine\network\protocol\RiderJumpPacket;
use pocketmine\network\protocol\ServerToClientHandshakePacket;
use pocketmine\network\protocol\SetCommandsEnabledPacket;
use pocketmine\network\protocol\SetDifficultyPacket;
use pocketmine\network\protocol\SetEntityDataPacket;
use pocketmine\network\protocol\SetEntityLinkPacket;
use pocketmine\network\protocol\SetEntityMotionPacket;
use pocketmine\network\protocol\SetHealthPacket;
use pocketmine\network\protocol\SetPlayerGameTypePacket;
use pocketmine\network\protocol\SetSpawnPositionPacket;
use pocketmine\network\protocol\SetTimePacket;
use pocketmine\network\protocol\SetTitlePacket;
use pocketmine\network\protocol\ShowCreditsPacket;
use pocketmine\network\protocol\SpawnExperienceOrbPacket;
use pocketmine\network\protocol\StartGamePacket;
use pocketmine\network\protocol\StopSoundPacket;
use pocketmine\network\protocol\TakeItemEntityPacket;
use pocketmine\network\protocol\TextPacket;
use pocketmine\network\protocol\TransferPacket;
use pocketmine\network\protocol\UpdateAttributesPacket;
use pocketmine\network\protocol\UpdateBlockPacket;
use pocketmine\network\protocol\UpdateTradePacket;
use pocketmine\network\protocol\UseItemPacket;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\utils\Binary;
use pocketmine\utils\BinaryStream;
use pocketmine\utils\MainLogger;

/**
 * Packet registry, batch handling and interface bookkeeping.
 *
 * There is one packet pool PER PROTOCOL instead of one global pool: the same
 * byte means different things to a 0.14 client and to a 0.15 client, so the
 * id -> class mapping has to be resolved against the session's protocol.
 */
class Network{

        public static $BATCH_THRESHOLD = 512;

        /** @var array[] protocol number => \SplFixedArray of packet prototypes */
        private $packetPool = [];

        /** @var string[] registered packet classes */
        private $packetClasses = [];

        /** @var Server */
        private $server;

        /** @var SourceInterface[] */
        private $interfaces = [];

        /** @var AdvancedSourceInterface[] */
        private $advancedInterfaces = [];

        private $upload = 0;
        private $download = 0;

        private $name;

        public function __construct(Server $server){
                $this->registerPackets();

                $this->server = $server;
        }

        public function addStatistics($upload, $download){
                $this->upload += $upload;
                $this->download += $download;
        }

        public function getUpload(){
                return $this->upload;
        }

        public function getDownload(){
                return $this->download;
        }

        public function resetStatistics(){
                $this->upload = 0;
                $this->download = 0;
        }

        /**
         * @return SourceInterface[]
         */
        public function getInterfaces(){
                return $this->interfaces;
        }

        public function processInterfaces(){
                foreach($this->interfaces as $interface){
                        try{
                                $interface->process();
                        }catch(\Throwable $e){
                                $logger = $this->server->getLogger();
                                if(\pocketmine\DEBUG > 1){
                                        if($logger instanceof MainLogger){
                                                $logger->logException($e);
                                        }
                                }

                                $interface->emergencyShutdown();
                                $this->unregisterInterface($interface);
                                $logger->critical($this->server->getLanguage()->translateString("pocketmine.server.networkError", [get_class($interface), $e->getMessage()]));
                        }
                }
        }

        /**
         * @param SourceInterface $interface
         */
        public function registerInterface(SourceInterface $interface){
                $this->interfaces[$hash = spl_object_hash($interface)] = $interface;
                if($interface instanceof AdvancedSourceInterface){
                        $this->advancedInterfaces[$hash] = $interface;
                        $interface->setNetwork($this);
                }
                $interface->setName($this->name);
        }

        /**
         * @param SourceInterface $interface
         */
        public function unregisterInterface(SourceInterface $interface){
                unset($this->interfaces[$hash = spl_object_hash($interface)],
                        $this->advancedInterfaces[$hash]);
        }

        /**
         * Sets the server name shown on each interface Query
         *
         * @param string $name
         */
        public function setName($name){
                $this->name = (string) $name;
                foreach($this->interfaces as $interface){
                        $interface->setName($this->name);
                }
        }

        public function getName(){
                return $this->name;
        }

        public function updateName(){
                foreach($this->interfaces as $interface){
                        $interface->setName($this->name);
                }
        }

        /**
         * Register a packet class for every accepted protocol.
         *
         * @param string $class
         */
        public function registerPacket($class){
                $this->packetClasses[] = $class;
                $this->packetPool = [];
        }

        /**
         * Build one prototype pool per protocol. Called lazily so that registerPacket()
         * stays cheap during boot.
         *
         * A packet listing WIRE protocols is only pooled for those; a packet
         * without the constant is pooled for every wire protocol at its
         * per-protocol id.
         */
        private function buildPools(){
                if($this->packetPool !== []){
                        return;
                }

                foreach(Protocol::all() as $protocol){
                        $this->packetPool[$protocol->number()] = new \SplFixedArray(256);
                }

                foreach($this->packetClasses as $class){
                        foreach(Protocol::all() as $protocol){
                                if($class::WIRE !== [] and !in_array($protocol->number(), $class::WIRE, true)){
                                        continue;
                                }
                                $pool = $this->packetPool[$protocol->number()];
                                $pool[$protocol->id($class)] = new $class;
                        }
                }
        }

        public function getServer(){
                return $this->server;
        }

        /**
         * Instantiate a packet for a protocol.
         *
         * @param int           $id
         * @param Protocol|null $protocol
         *
         * @return DataPacket|null
         */
        public function getPacket($id, Protocol $protocol = null){
                if($protocol === null){
                        $protocol = Protocol::current();
                }

                $this->buildPools();

                $pool = isset($this->packetPool[$protocol->number()]) ? $this->packetPool[$protocol->number()] : null;
                if($pool === null or $pool[$id] === null){
                        return null;
                }

                /** @var DataPacket $packet */
                $packet = clone $pool[$id];
                $packet->setProtocol($protocol);

                return $packet;
        }

        /**
         * Split a batch into packets and hand them to the player.
         *
         * The inner framing differs per wire protocol: 0.14/0.15 prefix each
         * encapsulated packet with an int length, 0.16 with a uvarint.
         *
         * @param BatchPacket    $packet
         * @param Player         $p
         * @param Protocol|null  $protocol
         */
        public function processBatch(BatchPacket $packet, Player $p, Protocol $protocol = null){
                if($protocol === null){
                        $protocol = Protocol::current();
                }

                $str = zlib_decode($packet->payload, 1024 * 1024 * 64); //Max 64MB
                $len = strlen($str);
                $offset = 0;
                $varint = $protocol->has(ProtocolInfo::CAP_VARINT_WIRE);
                try{
                        while($offset < $len){
                                if($varint){
                                        $stream = new BinaryStream($str, $offset);
                                        $pkLen = $stream->getUnsignedVarInt();
                                        $offset = $stream->getOffset();
                                }else{
                                        $pkLen = Binary::readInt(substr($str, $offset, 4));
                                        $offset += 4;
                                }

                                $buf = substr($str, $offset, $pkLen);
                                $offset += $pkLen;

                                if(strlen($buf) === 0){
                                        throw new \InvalidStateException("Empty or invalid BatchPacket received");
                                }

                                if(($pk = $this->getPacket(ord($buf{0}), $protocol)) !== null){
                                        if($pk::NETWORK_ID === Info::BATCH_PACKET){
                                                throw new \InvalidStateException("Invalid BatchPacket inside BatchPacket");
                                        }

                                        $pk->setBuffer($buf, 1);

                                        $pk->decode();
                                        $p->handleDataPacket($pk);

                                        if($pk->getOffset() <= 0){
                                                return;
                                        }
                                }
                        }
                }catch(\Throwable $e){
                        if(\pocketmine\DEBUG > 1){
                                $logger = $this->server->getLogger();
                                if($logger instanceof MainLogger){
                                        $logger->debug("BatchPacket " . " 0x" . bin2hex($packet->payload));
                                        $logger->logException($e);
                                }
                        }
                }
        }

        /**
         * Broadcast a set of packets, building one batch per protocol.
         *
         * This is the piece that a per-protocol packet folder cannot give you: the
         * caller hands over one list of packets and every player receives a batch
         * compressed in the shape their own client understands.
         *
         * @param Player[] $players
         * @param array    $packets DataPacket or raw string buffers
         * @param bool     $forceSync
         */
        public function batchPackets(array $players, array $packets, $forceSync = false){
                /** @var Protocol[][] $groups */
                $groups = [];

                foreach($players as $player){
                        if($player->isConnected()){
                                $protocol = $this->protocolOf($player);
                                $groups[$protocol->number()][] = $player;
                        }
                }

                foreach($groups as $number => $targets){
                        $protocol = Protocol::get($number);

                        $str = "";
                        foreach($packets as $packet){
                                if($packet instanceof DataPacket){
                                        // A protocol only accepts the packet classes that
                                        // exist on its wire, and a packet instance may
                                        // restrict itself further (sound variants).
                                        if(!$packet->isAvailableFor($protocol)){
                                                continue;
                                        }
                                        // a packet encoded for the other protocol cannot be reused:
                                        // its id byte and its body both belong to that protocol
                                        if(!$packet->isEncoded or $packet->getProtocol() !== $protocol){
                                                $packet->encodeFor($protocol);
                                        }
                                        $str .= $this->writeBatchLength(strlen($packet->buffer), $protocol) . $packet->buffer;
                                }else{
                                        $str .= $this->writeBatchLength(strlen($packet), $protocol) . $packet;
                                }
                        }

                        if($str === ""){
                                continue;
                        }

                        $this->server->broadcastPacketsCallback(
                                zlib_encode($str, ZLIB_ENCODING_DEFLATE, $this->server->networkCompressionLevel),
                                $this->identifiersOf($targets),
                                $protocol
                        );
                }
        }

        /**
         * Inner batch length prefix: int on 0.14/0.15, uvarint on 0.16.
         *
         * @param int      $length
         * @param Protocol $protocol
         *
         * @return string
         */
        private function writeBatchLength($length, Protocol $protocol){
                if($protocol->has(ProtocolInfo::CAP_VARINT_WIRE)){
                        return Binary::writeUnsignedVarInt($length);
                }

                return Binary::writeInt($length);
        }

        /**
         * Protocol a player's session is bound to.
         *
         * @param Player $player
         *
         * @return Protocol
         */
        public function protocolOf(Player $player){
                if(method_exists($player, "getProtocol")){
                        $protocol = $player->getProtocol();
                        if($protocol instanceof Protocol){
                                return $protocol;
                        }
                }

                return Protocol::current();
        }

        /**
         * @param Player[] $players
         *
         * @return string[]
         */
        private function identifiersOf(array $players){
                $identifiers = [];
                foreach($players as $player){
                        $identifier = $this->server->getIdentifier($player);
                        if($identifier !== null){
                                $identifiers[] = $identifier;
                        }
                }

                return $identifiers;
        }

        /**
         * @param string $address
         * @param int    $port
         * @param string $payload
         */
        public function sendPacket($address, $port, $payload){
                foreach($this->advancedInterfaces as $interface){
                        $interface->sendRawPacket($address, $port, $payload);
                }
        }

        /**
         * Blocks an IP address from the main interface. Setting timeout to -1 will block it forever
         *
         * @param string $address
         * @param int    $timeout
         */
        public function blockAddress($address, $timeout = 300){
                foreach($this->advancedInterfaces as $interface){
                        $interface->blockAddress($address, $timeout);
                }
        }

        /**
         * Unblocks an IP address from the main interface.
         *
         * @param string $address
         */
        public function unblockAddress($address){
                foreach($this->advancedInterfaces as $interface){
                        $interface->unblockAddress($address);
                }
        }

        private function registerPackets(){
                $this->packetClasses = [
                        LoginPacket::class,
                        PlayStatusPacket::class,
                        DisconnectPacket::class,
                        BatchPacket::class,
                        TextPacket::class,
                        SetTimePacket::class,
                        StartGamePacket::class,
                        AddPlayerPacket::class,
                        AddEntityPacket::class,
                        RemoveEntityPacket::class,
                        RemovePlayerPacket::class,
                        AddItemEntityPacket::class,
                        TakeItemEntityPacket::class,
                        MoveEntityPacket::class,
                        MovePlayerPacket::class,
                        RemoveBlockPacket::class,
                        UpdateBlockPacket::class,
                        AddPaintingPacket::class,
                        ExplodePacket::class,
                        LevelEventPacket::class,
                        BlockEventPacket::class,
                        EntityEventPacket::class,
                        MobEffectPacket::class,
                        MobEquipmentPacket::class,
                        MobArmorEquipmentPacket::class,
                        InteractPacket::class,
                        UseItemPacket::class,
                        PlayerActionPacket::class,
                        HurtArmorPacket::class,
                        SetEntityDataPacket::class,
                        SetEntityMotionPacket::class,
                        UpdateAttributesPacket::class,
                        SetEntityLinkPacket::class,
                        SetHealthPacket::class,
                        SetSpawnPositionPacket::class,
                        AnimatePacket::class,
                        RespawnPacket::class,
                        DropItemPacket::class,
                        ContainerOpenPacket::class,
                        ContainerClosePacket::class,
                        ContainerSetSlotPacket::class,
                        ContainerSetDataPacket::class,
                        ContainerSetContentPacket::class,
                        CraftingDataPacket::class,
                        CraftingEventPacket::class,
                        AdventureSettingsPacket::class,
                        BlockEntityDataPacket::class,
                        FullChunkDataPacket::class,
                        SetDifficultyPacket::class,
                        PlayerListPacket::class,
                        PlayerInputPacket::class,
                        SetPlayerGameTypePacket::class,
                        ChangeDimensionPacket::class,
                        RequestChunkRadiusPacket::class,
                        ChunkRadiusUpdatedPacket::class,
                        ItemFrameDropItemPacket::class,

                        // 0.16-only packets (see their WIRE constants)
                        ResourcePacksInfoPacket::class,
                        ResourcePackClientResponsePacket::class,
                        AddHangingEntityPacket::class,
                        LevelSoundEventPacket::class,
                        InventoryActionPacket::class,
                        SetCommandsEnabledPacket::class,
                        SpawnExperienceOrbPacket::class,
                        ReplaceSelectedItemPacket::class,
                        AddItemPacket::class,
                        AvailableCommandsPacket::class,
                        CommandStepPacket::class,

                        // 1.0-only packets (see their WIRE constants)
                        ServerToClientHandshakePacket::class,
                        ClientToServerHandshakePacket::class,
                        ResourcePackStackPacket::class,
                        RiderJumpPacket::class,
                        BlockPickRequestPacket::class,
                        PlayerFallPacket::class,
                        EntityFallPacket::class, //1.1 renamed PlayerFall
                        ClientboundMapItemDataPacket::class,
                        MapInfoRequestPacket::class,
                        CameraPacket::class,
                        BossEventPacket::class,
                        ShowCreditsPacket::class,
                        CommandBlockUpdatePacket::class,
                        UpdateTradePacket::class,
                        ResourcePackDataInfoPacket::class,
                        ResourcePackChunkDataPacket::class,
                        ResourcePackChunkRequestPacket::class,
                        TransferPacket::class,
                        PlaySoundPacket::class,
                        StopSoundPacket::class,
                        SetTitlePacket::class
                ];
        }
}
