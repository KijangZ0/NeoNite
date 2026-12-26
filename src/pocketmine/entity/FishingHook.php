<?php

/*
 *
 *  _____   _____   __   _   _   _____  __    __  _____
 * /  ___| | ____| |  \ | | | | /  ___/ \ \  / / /  ___/
 * | |     | |__   |   \| | | | | |___   \ \/ /  | |___
 * | |  _  |  __|  | |\   | | | \___  \   \  /   \___  \
 * | |_| | | |___  | | \  | | |  ___| |   / /     ___| |
 * \_____/ |_____| |_|  \_| |_| /_____/  /_/     /_____/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author iTX Technologies
 * @link https://itxtech.org
 *
 */

namespace pocketmine\entity;

use pocketmine\event\player\PlayerFishEvent;
use pocketmine\level\format\FullChunk;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\Player;
use pocketmine\item\Item as ItemItem;
use pocketmine\network\protocol\EntityEventPacket;
use pocketmine\network\protocol\AddEntityPacket;
use pocketmine\network\ProtocolInfo;
use pocketmine\Server;

class FishingHook extends Projectile{
        const NETWORK_ID = 77;

        public $width = 0.25;
        public $length = 0.25;
        public $height = 0.25;

        protected $gravity = 0.1;
        protected $drag = 0.05;

        public $data = 0;
        public $attractTimer = 100;
        public $coughtTimer = 0;
        public $damageRod = false;

        public function initEntity(){
                parent::initEntity();

                if(isset($this->namedtag->Data)){
                        $this->data = $this->namedtag["Data"];
                }

                // $this->setDataProperty(FallingSand::DATA_BLOCK_INFO, self::DATA_TYPE_INT, $this->getData());
        }

        public function __construct(FullChunk $chunk, CompoundTag $nbt, Entity $shootingEntity = null){
                parent::__construct($chunk, $nbt, $shootingEntity);
        }

        public function setData($id){
                $this->data = $id;
        }

        public function getData(){
                return $this->data;
        }

        public function onUpdate($currentTick){
                if($this->closed){
                        return false;
                }

                $this->timings->startTiming();

                $hasUpdate = parent::onUpdate($currentTick);

                if($this->isCollidedVertically && $this->isInsideOfWater()){
                        $this->motionX = 0;
                        $this->motionY += 0.01;
                        $this->motionZ = 0;
                        $this->motionChanged = true;
                        $hasUpdate = true;
                }elseif($this->isCollided && $this->keepMovement === true){
                        $this->motionX = 0;
                        $this->motionY = 0;
                        $this->motionZ = 0;
                        $this->motionChanged = true;
                        $this->keepMovement = false;
                        $hasUpdate = true;
                }
                if($this->attractTimer === 0 && mt_rand(0, 100) <= 30){ // chance, that a fish bites
                        $this->coughtTimer = mt_rand(5, 10) * 20; // random delay to catch fish
                        $this->attractTimer = mt_rand(30, 100) * 20; // reset timer
                        $this->attractFish();
                        if($this->shootingEntity instanceof Player) $this->shootingEntity->sendTip("A fish bites!");
                }elseif($this->attractTimer > 0){
                        $this->attractTimer--;
                }
                if($this->coughtTimer > 0){
                        $this->coughtTimer--;
                        $this->fishBites();
                }

                $this->timings->stopTiming();

                return $hasUpdate;
        }

        public function fishBites(){
                if($this->shootingEntity instanceof Player){
                        $pk = new EntityEventPacket();
                        $pk->eid = $this->shootingEntity->getId();//$this or $this->shootingEntity
                        $pk->event = EntityEventPacket::FISH_HOOK_HOOK;
                        Server::broadcastPacket($this->shootingEntity->hasSpawned, $pk);
                }
        }

        public function attractFish(){
                if($this->shootingEntity instanceof Player){
                        $pk = new EntityEventPacket();
                        $pk->eid = $this->shootingEntity->getId();//$this or $this->shootingEntity
                        $pk->event = EntityEventPacket::FISH_HOOK_BUBBLE;
                        Server::broadcastPacket($this->shootingEntity->hasSpawned, $pk);
                }
        }

        public function reelLine(){
                $this->damageRod = false;

                if($this->shootingEntity instanceof Player && $this->coughtTimer > 0){
                        $fishes = [ItemItem::RAW_FISH, ItemItem::RAW_SALMON, ItemItem::CLOWN_FISH, ItemItem::PUFFER_FISH];
                        $fish = array_rand($fishes, 1);
                        $item = ItemItem::get($fishes[$fish]);
                        $this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new PlayerFishEvent($this->shootingEntity, $item, $this));
                        if(!$ev->isCancelled()){
                                $this->shootingEntity->getInventory()->addItem($item);
                                $this->shootingEntity->addExperience(mt_rand(1, 6));
                                $this->damageRod = true;
                        }
                }

                if($this->shootingEntity instanceof Player){
                        $this->shootingEntity->unlinkHookFromPlayer();
                }

                if(!$this->closed){
                        $this->kill();
                        $this->close();
                }

                return $this->damageRod;
        }

        public function spawnTo(Player $player){
                $pk = new AddEntityPacket();
                $pk->eid = $this->getId();
                $pk->type = FishingHook::NETWORK_ID;
                $pk->x = $this->x;
                $pk->y = $this->y;
                $pk->z = $this->z;
                $pk->speedX = $this->motionX;
                $pk->speedY = $this->motionY;
                $pk->speedZ = $this->motionZ;
                $pk->yaw = $this->yaw;
                $pk->pitch = $this->pitch;
                $pk->metadata = $this->buildSpawnMetadata($player);
                $player->dataPacket($pk);

                parent::spawnTo($player);
        }

        /**
         * Spawn metadata with the owner folded in, so the client's
         * FishHookRenderer draws the reel line from that player's rod to
         * this bobber. Without an owner every protocol renders a bare hook.
         *
         * 0.16/1.0/1.1 carry it as metadata key 5 (DATA_OWNER_EID, long;
         * src16/src107/src115). The 0.14/0.15 wires never documented the
         * slot: key 5 is still sent there as a best-effort, and 0.15 also
         * gets DATA_LEAD_HOLDER (23) pointing at the caster - the era's
         * only synced "a line runs from me to entity X" property, which
         * the 0.16 table generalised into the dedicated owner key.
         *
         * @param Player $player
         *
         * @return array
         */
        private function buildSpawnMetadata(Player $player){
                $metadata = $this->dataProperties;

                if($this->shootingEntity instanceof Entity){
                        $ownerEid = $this->shootingEntity->getId();
                        $metadata[Entity::DATA_OWNER_EID] = [Entity::DATA_TYPE_LONG, $ownerEid];

                        if($player->getProtocol()->is(ProtocolInfo::V15)){
                                $metadata[Entity::DATA_LEAD_HOLDER] = [Entity::DATA_TYPE_LONG, $ownerEid];
                        }
                }

                return $metadata;
        }
}
