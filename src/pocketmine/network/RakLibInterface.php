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

use pocketmine\event\player\PlayerCreationEvent;
use pocketmine\network\protocol\DataPacket;
use pocketmine\network\protocol\Info;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\utils\Binary;
use pocketmine\utils\MainLogger;
use raklib\protocol\EncapsulatedPacket;
use raklib\protocol\PacketReliability;
use raklib\RakLib;
use raklib\server\RakLibServer;
use raklib\server\ServerHandler;
use raklib\server\ServerInstance;

/**
 * RakLib transport.
 *
 * The transport is where a session's protocol is discovered. Both 0.14 and 0.15
 * prefix every game packet with a magic byte, and the two magic bytes differ, so
 * the first encapsulated packet of a session is enough to bind 0.14:
 *
 *   0x8e -> protocol 70  (MCPE 0.14.x)
 *   0xfe -> protocol 84 or 91 (MCPE 0.15.x / 0.16)
 *
 * Neither value is a legal packet id in either protocol, so the sniff is
 * unambiguous. 0.15 and 0.16 share the 0xfe prefix, so the login packet is
 * peeked at to split them: both put the claimed protocol int right behind
 * the packet id, and that is enough to bind 84 vs 91 vs 100 before decoding.
 *
 * 1.1 dropped the prefix entirely: its encapsulated payloads start with the
 * packet id itself, the batch moved to id 0xfe, and a 1.1 login therefore
 * arrives either as a bare [0x01][int protocol] or - the chain is no longer
 * compressed, so it is big - as a batched [0xfe][zlib stream] whose first
 * inner packet is the login. A raw 0xfe frame cannot be told apart from the
 * 0.15/0.16/1.0 encapsulation prefix by the byte alone, but a zlib stream
 * always opens with a valid RFC 1950 header (deflate method, low nibble 8,
 * header checksum a multiple of 31), and no game packet id of the prefixed
 * generations ever had that shape - their first frame is the login (0x01) or
 * their batch (0x06). An unbound session that opens 0xfe + a zlib header is
 * therefore a 1.1 batch and falls through to the raw branch below. Because
 * a raw single packet can no longer be told apart on that wire, everything a
 * 1.1 session sends OUT is wrapped in a batch (the 0xfe frame), while older
 * sessions keep the raw single-packet path they always had.
 */
class RakLibInterface implements ServerInstance, AdvancedSourceInterface{

        /** @var Server */
        private $server;

        /** @var Network */
        private $network;

        /** @var RakLibServer */
        private $rakLib;

        /** @var Player[] */
        private $players = [];

        /** @var string[] */
        private $identifiers;

        /** @var int[] */
        private $identifiersACK = [];

        /** @var Protocol[] session identifier => bound protocol */
        private $sessionProtocols = [];

        /** @var ServerHandler */
        private $interface;

        public function __construct(Server $server){

                $this->server = $server;
                $this->identifiers = [];

                $this->rakLib = new RakLibServer($this->server->getLogger(), $this->server->getLoader(), $this->server->getPort(), $this->server->getIp() === "" ? "0.0.0.0" : $this->server->getIp());
                $this->interface = new ServerHandler($this->rakLib, $this);
        }

        public function setNetwork(Network $network){
                $this->network = $network;
        }

        public function process(){
                $work = false;
                if($this->interface->handlePacket()){
                        $work = true;
                        $lasttime = time();
                        while($this->interface->handlePacket()){
                                $diff = time() - $lasttime;
                                if($diff >= 1) break;
                        }
                }

                if($this->rakLib->isTerminated()){
                        $this->network->unregisterInterface($this);

                        throw new \Exception("RakLib Thread crashed");
                }

                return $work;
        }

        public function closeSession($identifier, $reason){
                if(isset($this->players[$identifier])){
                        $player = $this->players[$identifier];
                        unset($this->identifiers[spl_object_hash($player)]);
                        unset($this->players[$identifier]);
                        unset($this->identifiersACK[$identifier]);
                        unset($this->sessionProtocols[$identifier]);
                        $player->close($player->getLeaveMessage(), $reason);
                }
        }

        public function close(Player $player, $reason = "unknown reason"){
                if(isset($this->identifiers[$h = spl_object_hash($player)])){
                        unset($this->players[$this->identifiers[$h]]);
                        unset($this->identifiersACK[$this->identifiers[$h]]);
                        unset($this->sessionProtocols[$this->identifiers[$h]]);
                        $this->interface->closeSession($this->identifiers[$h], $reason);
                        unset($this->identifiers[$h]);
                }
        }

        public function shutdown(){
                $this->interface->shutdown();
        }

        public function emergencyShutdown(){
                $this->interface->emergencyShutdown();
        }

        public function openSession($identifier, $address, $port, $clientID){
                $ev = new PlayerCreationEvent($this, Player::class, Player::class, null, $address, $port);
                $this->server->getPluginManager()->callEvent($ev);
                $class = $ev->getPlayerClass();

                $player = new $class($this, $ev->getClientId(), $ev->getAddress(), $ev->getPort());
                $this->players[$identifier] = $player;
                $this->identifiersACK[$identifier] = 0;
                $this->identifiers[spl_object_hash($player)] = $identifier;
                $this->server->addPlayer($identifier, $player);
        }

        public function handleEncapsulated($identifier, EncapsulatedPacket $packet, $flags){
                if(isset($this->players[$identifier])){
                        try{
                                if($packet->buffer !== ""){
                                        $pk = $this->getPacket($packet->buffer, $identifier);
                                        if($pk !== null){
                                                // the session's protocol is known from the prefix sniff
                                                $this->players[$identifier]->setProtocol($this->sessionProtocols[$identifier]);

                                                $pk->decode();
                                                $this->players[$identifier]->handleDataPacket($pk);
                                        }
                                }
                        }catch(\Throwable $e){
                                $logger = $this->server->getLogger();
                                if(\pocketmine\DEBUG > 1 and isset($pk)){
                                        $logger->debug("Exception in packet " . get_class($pk) . " 0x" . bin2hex($packet->buffer));
                                }
                                $logger->logException($e);
                        }
                }
        }

        public function blockAddress($address, $timeout = 300){
                $this->interface->blockAddress($address, $timeout);
        }

        public function unblockAddress($address){
                $this->interface->unblockAddress($address);
        }

        public function handleRaw($address, $port, $payload){
                $this->server->handlePacket($address, $port, $payload);
        }

        public function sendRawPacket($address, $port, $payload){
                $this->interface->sendRaw($address, $port, $payload);
        }

        public function notifyACK($identifier, $identifierACK){

        }

        public function setName($name){

                if($this->server->isDServerEnabled()){
                        if($this->server->dserverConfig["motdMaxPlayers"] > 0) $pc = $this->server->dserverConfig["motdMaxPlayers"];
                        elseif($this->server->dserverConfig["motdAllPlayers"]) $pc = $this->server->getDServerMaxPlayers();
                        else $pc = $this->server->getMaxPlayers();

                        if($this->server->dserverConfig["motdPlayers"]) $poc = $this->server->getDServerOnlinePlayers();
                        else $poc = count($this->server->getOnlinePlayers());
                }else{
                        $info = $this->server->getQueryInformation();
                        $pc = $info->getMaxPlayerCount();
                        $poc = $info->getPlayerCount();
                }

                // The ping string can only carry one protocol number, so the newest one is
                // advertised. Older clients still connect; see the README.
                $this->interface->sendOption("name",
                        "MCPE;" . addcslashes($name, ";") . ";" .
                        Protocol::advertised() . ";" .
                        \pocketmine\MINECRAFT_VERSION_NETWORK . ";" .
                        $poc . ";" .
                        $pc
                );
        }

        public function setPortCheck($name){
                $this->interface->sendOption("portChecking", (bool) $name);
        }

        public function handleOption($name, $value){
                if($name === "bandwidth"){
                        $v = unserialize($value);
                        $this->network->addStatistics($v["up"], $v["down"]);
                }
        }

        public function putPacket(Player $player, DataPacket $packet, $needACK = false, $immediate = false){
                if(isset($this->identifiers[$h = spl_object_hash($player)])){
                        $identifier = $this->identifiers[$h];
                        $protocol = $this->protocolOf($identifier);

                        if(!$packet->isAvailableFor($protocol)){
                                return null;
                        }

                        if(!$packet->isEncoded or $packet->getProtocol() !== $protocol){
                                $packet->encodeFor($protocol);
                        }

                        if($protocol->has(ProtocolInfo::CAP_RAW_WIRE) and $packet::NETWORK_ID !== Info::BATCH_PACKET){
                                // 1.1 removed the encapsulation prefix, so a raw single
                                // packet cannot be told apart from anything else on the
                                // wire. Its clients receive everything inside a batch,
                                // which is the 0xfe frame itself.
                                $this->network->batchPackets([$player], [$packet], true);

                                return null;
                        }

                        if(!$immediate and !$needACK and $packet::NETWORK_ID !== Info::BATCH_PACKET
                                and Network::$BATCH_THRESHOLD >= 0
                                and strlen($packet->buffer) >= Network::$BATCH_THRESHOLD){
                                $this->network->batchPackets([$player], [$packet], true);

                                return null;
                        }

                        $pk = $this->encapsulate($packet, $protocol, $needACK, $identifier);

                        $this->interface->sendEncapsulated($identifier, $pk, ($needACK === true ? RakLib::FLAG_NEED_ACK : 0) | ($immediate === true ? RakLib::PRIORITY_IMMEDIATE : RakLib::PRIORITY_NORMAL));

                        return $pk->identifierACK;
                }

                return null;
        }

        /**
         * Protocol bound to a session, or the newest one when nothing was sniffed yet.
         *
         * @param string $identifier
         *
         * @return Protocol
         */
        private function protocolOf($identifier){
                return isset($this->sessionProtocols[$identifier]) ? $this->sessionProtocols[$identifier] : Protocol::current();
        }

        /**
         * Wrap an encoded packet for the wire.
         *
         * The wrapper is cached per protocol, so a packet object reused across a
         * 0.14 player and a 0.15 player gets two independent wrappers instead of
         * leaking one protocol's prefix to the other.
         *
         * @param DataPacket $packet
         * @param Protocol   $protocol
         * @param bool       $needACK
         * @param string     $identifier
         *
         * @return EncapsulatedPacket
         */
        private function encapsulate(DataPacket $packet, Protocol $protocol, $needACK, $identifier){
                $number = $protocol->number();

                if($packet->isEncoded and !$needACK){
                        if(!isset($packet->__encapsulatedPackets[$number])){
                                $cached = new CachedEncapsulatedPacket();
                                $cached->identifierACK = null;
                                $cached->buffer = $protocol->prefix() . $packet->buffer;
                                $cached->reliability = PacketReliability::RELIABLE_ORDERED;
                                $cached->orderChannel = 0;

                                $packet->__encapsulatedPackets[$number] = $cached;
                        }

                        return $packet->__encapsulatedPackets[$number];
                }

                $pk = new EncapsulatedPacket();
                $pk->buffer = $protocol->prefix() . $packet->buffer;
                $pk->reliability = PacketReliability::RELIABLE_ORDERED;
                $pk->orderChannel = 0;

                if($needACK === true){
                        $pk->identifierACK = $this->identifiersACK[$identifier]++;
                }

                return $pk;
        }

        /**
         * True when the buffer opens with a valid RFC 1950 zlib header
         * (deflate method, window <= 32k, header checksum a multiple of 31).
         * Only used to recognise a 1.1 batch on an unbound session: no
         * prefixed generation ever opened a frame with such a byte pair.
         *
         * @param string $buffer
         *
         * @return bool
         */
        private static function startsWithZlib($buffer){
                if(strlen($buffer) < 3){
                        return false;
                }

                $cmf = ord($buffer{1});
                $flg = ord($buffer{2});

                return ($cmf & 0x0f) === 0x08 //deflate
                        and ($cmf >> 4) <= 0x07 //window <= 32k
                        and (($cmf << 8) | $flg) % 31 === 0; //header checksum
        }

        /**
         * Resolve the wire id for a session and build the matching packet object.
         *
         * The first byte of the encapsulated payload is sniffed, but a binding
         * that was made earlier in the session wins: a 1.1 client's batch also
         * starts with 0xfe (the byte the older generations use as their
         * encapsulation prefix), and it must not re-bind the session.
         *
         * @param string $buffer
         * @param string $identifier
         *
         * @return DataPacket|null
         */
        private function getPacket($buffer, $identifier){
                $protocol = isset($this->sessionProtocols[$identifier]) ? $this->sessionProtocols[$identifier] : null;

                $first = ord($buffer{0});
                $start = 1;
                $pid = $first;

                if($first === ProtocolInfo::PREFIX_V14){
                        // 0.14 prefixes every frame with 0x8e
                        $protocol = Protocol::get(ProtocolInfo::V14);
                        $pid = ord($buffer{1});
                        $start = 2;
                }elseif($first === ProtocolInfo::PREFIX_V15 and ($protocol === null or !$protocol->has(ProtocolInfo::CAP_RAW_WIRE))
                                and !($protocol === null and self::startsWithZlib($buffer))){
                        // 0.15/0.16/1.0 prefix every frame with 0xfe. A bound 1.1
                        // session never reaches this branch: for it the same byte is
                        // the batch packet id and is handled by the raw branch below.
                        // An UNBOUND frame that opens 0xfe + a zlib header is a 1.1
                        // client's batched login: it also falls through to the raw
                        // branch, where 0xfe is the batch id.
                        $pid = ord($buffer{1});
                        $start = 2;

                        if($pid === Info::LOGIN_PACKET and strlen($buffer) >= 6 and $protocol === null){
                                // the first frame of a session is always the login,
                                // whose second int is the claimed protocol. Peek at it
                                // to split wire 84 from 91 and 100.
                                $claimed = Binary::readInt(substr($buffer, 2, 4));
                                $protocol = Protocol::accept($claimed) ? Protocol::resolve($claimed) : Protocol::get(ProtocolInfo::V15);
                        }elseif($protocol === null){
                                $protocol = Protocol::get(ProtocolInfo::V15);
                        }
                }elseif($first >= 0x8f and $first <= 0xca and ($protocol === null or $protocol->is(ProtocolInfo::V14))){
                        // 0.14 client that did not prefix its frame: its ids already live in
                        // this range, and RakLib only routes bytes >= 0x80 to the server
                        $protocol = Protocol::get(ProtocolInfo::V14);
                        $pid = $first;
                        $start = 1;
                }else{
                        // raw frame: the first byte is the packet id itself. That is
                        // always true of a 1.1 client; the older generations are also
                        // known to sometimes skip their prefix.
                        $pid = $first;
                        $start = 1;

                        if($pid === Info::LOGIN_PACKET and strlen($buffer) >= 5){
                                // bare [0x01][int protocol]: peek at the claim to
                                // bind the wire before decoding anything
                                $claimed = Binary::readInt(substr($buffer, 1, 4));
                                if(Protocol::accept($claimed)){
                                        $protocol = Protocol::resolve($claimed);
                                }
                        }

                        if($protocol === null or !$protocol->has(ProtocolInfo::CAP_RAW_WIRE)){
                                // not a raw-speaking binding: keep the session's own
                                // protocol, or fall back to 1.1, the raw wire
                                $protocol = $protocol === null ? Protocol::get(ProtocolInfo::V110) : $protocol;
                        }
                }

                if($protocol === null){
                        $protocol = Protocol::current();
                }

                $this->sessionProtocols[$identifier] = $protocol;

                if(($data = $this->network->getPacket($pid, $protocol)) === null){
                        return null;
                }
                $data->setBuffer($buffer, $start);

                return $data;
        }
}
