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

use pocketmine\network\Protocol;
use pocketmine\network\ProtocolInfo;
use pocketmine\utils\UUID;

/**
 * Login.
 *
 * 0.14 sends a flat list of strings and ints.
 * 0.15 sends a protocol int followed by a zlib-compressed JWT chain.
 * 1.1 keeps the 1.0 framing (edition byte, uvarint-length blob) but
 * ships the chain blob raw - the zlib wrapper is gone.
 *
 * Both are decoded into the same fields, so the rest of the server never has
 * to care which one arrived:
 *
 *   $username           string
 *   $protocol           int      protocol the client claims
 *   $clientUUID         UUID     always a UUID object
 *   $clientId           int|string
 *   $serverAddress      string
 *   $skin               string   raw skin bytes
 *   $skinName           string   0.14 only
 *   $skinId             string   0.15 only
 *   $identityPublicKey  string   0.15 only, null when the chain did not verify
 *   $clientSecret       string   0.14 only
 *
 * $protocol1 and $protocol2 are kept as aliases for 0.14-era code.
 */
class LoginPacket extends DataPacket{
        const NETWORK_ID = Info::LOGIN_PACKET;

        /** @var int[] wire id on older protocols, as [protocol => id] */
        const IDS = [ProtocolInfo::V14 => 0x8f];

        const MOJANG_PUBKEY = "MHYwEAYHKoZIzj0CAQYFK4EEACIDYgAE8ELkixyLcwlZryUQcu1TvPOmI2B7vX83ndnWRUaXm74wFfa5f/lwQNTfrLVHa2PmenpGI6JhIMUJaWZrjmMj90NoKNFSNBuKdm8rYiXsfaz3K36x/1U26HpG0ZxK/V1V";

        const EDITION_POCKET = 0;

        public $username;

        /** @var int */
        public $protocol;

        /** @var int 0.16 only: 0 = Pocket Edition */
        public $gameEdition = 0;

        /** @var UUID|null */
        public $clientUUID;

        /** @var int|string|null */
        public $clientId;

        /** @var string|null */
        public $serverAddress;

        /** @var string|null */
        public $skin;

        /** @var string|null 0.14 only */
        public $skinName;

        /** @var string|null 0.15 only */
        public $skinId;

        /** @var string|null 0.15 only, set when the chain verified */
        public $identityPublicKey;

        /** @var string|null 0.14 only */
        public $clientSecret;

        /** @var int 0.14 alias of $protocol */
        public $protocol1;

        /** @var int 0.14 second protocol field */
        public $protocol2;

        public function decode(){
                if($this->serializer()->needsLoginChain()){
                        $this->decodeChain();
                }else{
                        $this->decodeLegacy();
                }
        }

        public function encode(){

        }

        /**
         * 0.14 and older: flat fields, no compression, no signature.
         */
        private function decodeLegacy(){
                $this->username = $this->getString();
                $this->protocol = $this->getInt();
                $this->protocol1 = $this->protocol;
                $this->protocol2 = $this->getInt();

                $this->clientId = $this->getLong();
                $this->clientUUID = $this->getUUID();
                $this->serverAddress = $this->getString();
                $this->clientSecret = $this->getString();

                $this->skinName = $this->getString();
                $this->skin = $this->getString();
        }

        /**
         * 0.15 and newer: protocol int, then the JWT chain.
         *
         * 0.15 prefixes the blob with an int length and deflates it; 0.16
         * inserts a game-edition byte and frames the blob with a string
         * (uvarint length), still deflated; 1.1 sends the very same blob
         * raw. All of that is handled here against the protocol this
         * packet is bound to.
         */
        private function decodeChain(){
                $this->protocol = $this->getInt();
                if(!Protocol::accept($this->protocol)){
                        return; //Do not attempt to decode for non-accepted protocols
                }

                if($this->serializer()->needsLoginEdition()){
                        $this->gameEdition = $this->getByte();
                        $str = $this->getString();
                }else{
                        $str = $this->get($this->getInt());
                }

                if($this->serializer()->needsLoginCompression()){
                        // 0.15, 0.16 and 1.0 deflate the chain blob; 1.1 does not
                        $str = zlib_decode($str, ProtocolInfo::MAX_LOGIN_BYTES);
                }

                $this->setBuffer($str, 0);

                $time = time();

                $chainData = json_decode($this->get($this->getLInt()))->{"chain"};
                // Start with the trusted one
                $chainKey = self::MOJANG_PUBKEY;
                while(!empty($chainData)){
                        foreach($chainData as $index => $chain){
                                list($verified, $webtoken) = $this->decodeToken($chain, $chainKey);
                                if(isset($webtoken["extraData"])){
                                        if(isset($webtoken["extraData"]["displayName"])){
                                                $this->username = $webtoken["extraData"]["displayName"];
                                        }
                                        if(isset($webtoken["extraData"]["identity"])){
                                                $this->clientUUID = UUID::fromString($webtoken["extraData"]["identity"]);
                                        }
                                }
                                if($verified){
                                        $verified = isset($webtoken["nbf"]) && $webtoken["nbf"] <= $time and isset($webtoken["exp"]) && $webtoken["exp"] > $time;
                                }
                                if($verified and isset($webtoken["identityPublicKey"])){
                                        // Looped key chain. #blamemojang
                                        if($webtoken["identityPublicKey"] != self::MOJANG_PUBKEY) $chainKey = $webtoken["identityPublicKey"];
                                        break;
                                }elseif($chainKey === null){
                                        // We have already gave up
                                        break;
                                }
                        }
                        if(!$verified && $chainKey !== null){
                                $chainKey = null;
                        }else{
                                unset($chainData[$index]);
                        }
                }
                list($verified, $skinToken) = $this->decodeToken($this->get($this->getLInt()), $chainKey);
                if(isset($skinToken["ClientRandomId"])){
                        $this->clientId = $skinToken["ClientRandomId"];
                }
                if(isset($skinToken["ServerAddress"])){
                        $this->serverAddress = $skinToken["ServerAddress"];
                }
                if(isset($skinToken["SkinData"])){
                        $this->skin = base64_decode($skinToken["SkinData"]);
                }
                if(isset($skinToken["SkinId"])){
                        $this->skinId = $skinToken["SkinId"];
                }
                if($verified){
                        $this->identityPublicKey = $chainKey;
                }
        }

        /**
         * @param string      $token
         * @param string|null $key
         *
         * @return array [bool $verified, array|null $payload]
         */
        public function decodeToken($token, $key){
                $tokens = explode(".", $token);
                list($headB64, $payloadB64, $sigB64) = $tokens;

                if($key !== null and extension_loaded("openssl")){
                        $sig = base64_decode(strtr($sigB64, '-_', '+/'), true);
                        $rawLen = 48; // ES384
                        for($i = $rawLen; $i > 0 and $sig[$rawLen - $i] == chr(0); $i--){}
                        $j = $i + (ord($sig[$rawLen - $i]) >= 128 ? 1 : 0);
                        for($k = $rawLen; $k > 0 and $sig[2 * $rawLen - $k] == chr(0); $k--){}
                        $l = $k + (ord($sig[2 * $rawLen - $k]) >= 128 ? 1 : 0);
                        $len = 2 + $j + 2 + $l;
                        $derSig = chr(48);
                        if($len > 255){
                                throw new \RuntimeException("Invalid signature format");
                        }elseif($len >= 128){
                                $derSig .= chr(81);
                        }
                        $derSig .= chr($len) . chr(2) . chr($j);
                        $derSig .= str_repeat(chr(0), $j - $i) . substr($sig, $rawLen - $i, $i);
                        $derSig .= chr(2) . chr($l);
                        $derSig .= str_repeat(chr(0), $l - $k) . substr($sig, 2 * $rawLen - $k, $k);

                        $verified = openssl_verify($headB64 . "." . $payloadB64, $derSig, "-----BEGIN PUBLIC KEY-----\n" . wordwrap($key, 64, "\n", true) . "\n-----END PUBLIC KEY-----\n", OPENSSL_ALGO_SHA384) === 1;
                }else{
                        $verified = false;
                }

                return array($verified, json_decode(base64_decode($payloadB64), true));
        }

}
