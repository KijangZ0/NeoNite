# PocketMine-MP multi-version — complete server build

A **complete, drop-in PocketMine-MP (Genisys 1.9.3 "keionbu") source tree** that
speaks **MCPE 0.14.x (protocol 70)**, **MCPE 0.15.10 (protocol 84)**,
**MCPE 0.16 (protocol 91)**, **MCPE/Bedrock 1.0.x (protocols 100–107,
wire format shared by 1.0.0 through 1.0.9)** and **MCPE 1.1.0–1.1.7
(claims 110–113, wire format 113)** on the same port, built from the
`src14` (Genisys 1.7.3), `src15` (Genisys 1.9.3), `src16` (Genisys 0.16 fork),
`src107` (GenisysPro 1.0.x) and `src115` (GenisysPro 1.1.0–1.1.7) sources. It is
not a patch kit: every engine file is present and already wired to the
multi-version network layer.

**Validated on the live Android server**: 0.14.x client — full session,
flawless; 0.15.x client — full session, flawless; **both online at the same
time, playing together — flawless.**

**0.16 (protocol 91) is wired in with the same single-packet-class design**:
the wire layer was validated byte-for-byte against the reference 0.16
implementation — every packet the new tree encodes for wire 91 matches the
reference server's own bytes, and every 0.14/0.15 byte is unchanged
(210-case test matrix, see "The 0.16 wire" below).

**1.0.x (protocols 100–107) follows the same recipe**, integrated from the
GenisysPro 1.0.0–1.0.9 sources (`src107`): one new wire case in `Protocol`,
11 new capability flags, ~20 renumbered-id table entries and the 1.0 body
deltas expressed as capability branches (see "The 1.0 wire" below). A 1.0
client claims 100–107; every claim after 100 resolves onto wire 100, so one
wire covers 1.0.0 through 1.0.9 (1.0.8/1.0.9 kept protocol 107).

**Game content is 0.14.3**: the creative inventory and the crafting recipe set
are the 0.14.3 ones on every client, and every nametag carries the player's
client version — see "0.14.3 game content" below.

```
src/
  pocketmine/            full engine (block / entity / level / item / ...)
    network/
      ProtocolInfo.php    protocol numbers, capability flags, wire constants
      Protocol.php        flyweight per protocol: prefix, capabilities, id lookup
      PacketSerializer.php the version-varying primitives
      Network.php         per-protocol packet pools, batch splitting, broadcast
      RakLibInterface.php per-session protocol binding + encapsulation prefix
      protocol/
        DataPacket.php    $protocol, pid(), encode()/decode() against a Protocol
        Info.php          packet ids of the newest protocol
        <one file per packet>
  raklib/                 transport, unchanged
  spl/                    autoloader, unchanged
  synapse/                unchanged
tests/wire/               differential wire harness (bare PHP 7.0 CLI + python3)
```

The game engine is the 0.15.10 one (newest blocks, items and entities); the
network layer makes the same engine reachable from both client generations.
There is no `protocol/v70/` and no `protocol/v84/`. Every packet exists exactly
once, and the places where the two wire formats diverge are expressed as
capabilities rather than as duplicated files.

## Why not a file per protocol

The obvious way to support two protocols is to fork the packet folder:

```
protocol/v70/AddEntityPacket.php
protocol/v84/AddEntityPacket.php     <- same 40 lines, 3 lines different
```

That doubles the code base for every protocol added, and the two copies drift:
a bug fixed in one is fixed in the other only if somebody remembers. It also
pushes the version into the game logic, because `new AddEntityPacket()` stops
being enough — the caller has to know which folder to instantiate.

Here a packet declares *what* it is, and the `Protocol` it is bound to decides
*how it is written*. `new AddEntityPacket()` is still the whole API.

## The four pieces

### 1. `Protocol` — a flyweight per protocol

```php
$v14 = Protocol::get(70);
$v15 = Protocol::get(84);

$v14->prefix();           // "\x8e"  RakLib encapsulation prefix
$v15->prefix();           // "\xfe"
$v14->has(ProtocolInfo::CAP_BYTE_ROTATION);  // false
$v15->has(ProtocolInfo::CAP_BYTE_ROTATION);  // true
$v15->id(AddEntityPacket::class);            // 0x0b
$v14->id(AddEntityPacket::class);            // 0x98
```

Instances are cached, so `===` is a valid identity test.

### 2. Capabilities, not version numbers

A packet never asks "is this 0.14?". It asks a question about the wire:

| Flag | Question it answers | 70 | 84 | 91 | 100 |
| --- | --- | :-: | :-: | :-: | :-: |
| `CAP_COUNT_PREFIX` | are entity/record lists preceded by a count? | yes | no | no | no |
| `CAP_BYTE_ROTATION` | are movement rotations packed as bytes? | no | yes | yes | yes |
| `CAP_SCALED_ROTATION` | are AddEntity angles pre-scaled? | no | yes | yes | yes |
| `CAP_MODIFIERS` | does AddEntity carry a modifiers int? | no | yes | yes | no |
| `CAP_DIMENSION_POS` | does ChangeDimension carry a position? | no | yes | yes | yes |
| `CAP_JWT_LOGIN` | is the login a zlib JWT chain? | no | yes | yes | yes |
| `CAP_VARINT_WIRE` | are strings/slots/entity ids/lengths varint-coded? | no | no | yes | yes |
| `CAP_NETWORK_NBT` | is tile NBT written in the network format? | no | no | yes | yes |
| `CAP_LOGIN_EDITION` | does the login carry a game-edition byte? | no | no | yes | yes |
| `CAP_RESOURCE_PACKS` | does the login need the pack handshake? | no | no | yes | yes |
| `CAP_COMMANDS` | do the command packets exist? | no | no | yes | yes |
| `CAP_POS_VARINT` | are block positions y-coded as a varint (not a byte)? | no | no | no | yes |
| `CAP_ENTITY_ATTRIBUTES` | does AddEntity carry an attribute list? | no | no | no | yes |
| `CAP_PITCH_FIRST` | does AddEntity write pitch before yaw? | no | no | no | yes |
| `CAP_USE_BLOCK_ID` | does UseItem carry the placed block id? | no | no | no | yes |
| `CAP_SETSLOT_FLAGS` | does ContainerSetSlot carry a trailing flags byte? | no | no | no | yes |
| `CAP_ITEMFRAME_SLOT` | does ItemFrameDropItem carry a slot? | no | no | yes | no |
| `CAP_INV_ACTION_EXTRA` | does InventoryAction carry two extra varints? | no | no | no | yes |
| `CAP_RECIPE_ROW_MAJOR` | are shaped-recipe ingredients row-major? | no | no | no | yes |
| `CAP_PACK_LSHORT` | are pack entry counts/sizes little-endian? | no | no | no | yes |
| `CAP_PACK_STACK` | does the login wait for ResourcePackStack? | no | no | no | yes |
| `CAP_CHUNK_SECTIONS` | is the chunk payload section-interleaved? | no | no | no | yes |

Adding a protocol means answering those questions for it, once. If a future
protocol needs a new question, add a flag — the packets that do not care about
it never change.

### 3. `PacketSerializer` — the version-varying primitives

Packet bodies stay linear and readable. Where upstream would have written
`if($protocol >= 84)`, this layer writes:

```php
$s = $this->serializer();

$s->putEntityRotation($this->yaw, $this->pitch);  // AddEntity angles
$s->putMoveRotation($this->yaw, $this->headYaw, $this->pitch);  // MoveEntity
$s->putModifiers($this->modifiers);
$s->putCount(count($this->entities));
$s->putDimensionPosition($this->x, $this->y, $this->z);
```

Each method is byte-for-byte identical to one of the upstream
implementations. The verifier proves it (see below).

### 4. Per-protocol packet pools

Packet ids were renumbered wholesale between the two protocols (`LOGIN_PACKET`
is `0x8f` on 0.14 and `0x01` on 0.15), so `Network` keeps one pool per protocol
and resolves ids against the session's protocol:

```php
$packet = $network->getPacket($pid, $protocol);   // right class, right id
```

`DataPacket::NETWORK_ID` keeps the **newest** id, so game code can still switch
on `ProtocolInfo::ADD_ENTITY_PACKET` exactly as before. The older ids live next
to the packet they belong to:

```php
class AddEntityPacket extends DataPacket{
    const NETWORK_ID = Info::ADD_ENTITY_PACKET;          // 0x0b on 0.15
    const IDS = [ProtocolInfo::V14 => 0x98];             // 0x98 on 0.14
}
```

## What actually differs between the protocols

This is the complete delta for 0.14 vs 0.15, derived by diffing the two
sources. Everything else is byte-identical. 0.16's own, much larger, delta is
described in "The 0.16 wire" below.

| Packet | Protocol 70 | Protocol 84 |
| --- | --- | --- |
| every packet | ids `0x8f`–`0xca` | ids `0x01`–`0x41` |
| RakLib framing | prefix `0x8e` | prefix `0xfe` |
| `AddEntityPacket` | raw yaw/pitch | yaw/pitch scaled by `0.71111`, plus a `modifiers` int |
| `MoveEntityPacket` | count-prefixed batch, float rotations | single entity, byte rotations, order pitch/yaw/headYaw |
| `SetEntityMotionPacket` | count int before the list | no count |
| `UpdateBlockPacket` | count-prefixed record list | single block |
| `ChangeDimensionPacket` | dimension + trailing byte | dimension, x/y/z, trailing byte |
| `UseItemPacket` | slot + item read in a separate `decodeAdditional()` | read inline |
| `LoginPacket` | flat strings/ints | protocol int, zlib blob, JWT chain |
| `ChunkRadiusUpdatePacket` | — | renamed `ChunkRadiusUpdatedPacket` |
| `RemovePlayerPacket` | `0x97`, sent by `Human::despawnFrom()` to 0.14 players (0.15/0.16 use `RemoveEntityPacket`) | removed |
| `StrangePacket` | kept, inert compat class (not in any pool, never sent by core) | kept, inert — its hardcoded `0x1b` equals `MOB_EQUIPMENT_PACKET` but is never resolved |

## Binding a session to a protocol

0.14 prefixes every game packet with a magic byte that is not a legal packet id
in either protocol:

```
0x8e -> protocol 70
0xfe -> protocol 84 or 91
```

`RakLibInterface` sniffs the first byte of the first encapsulated packet, binds
the session, and frames everything it sends back with the matching prefix. The
protocol is therefore known *before* login — earlier than upstream, which had to
wait for the `LoginPacket`.

RakLib only routes bytes `>= 0x80` up to the server, and the 0.14 ids already
live in `0x8f`–`0xca`, so an unprefixed 0.14 packet is still recognised by its
id range. That covers a client that omits the prefix.

### Splitting 0.15 from 0.16 (and 1.0)

0.15, 0.16 and 1.0 share the `0xfe` prefix, so the prefix alone cannot bind
them.
The first frame of every session is the login, and both generations put the
claimed protocol int directly behind the packet id byte:

```
fe 01 <protocol int>
```

The transport peeks at bytes 2..5 of that first frame: a claim of 81–84 binds
wire 84, a claim of 91 binds wire 91, a claim of 100–107 binds wire 100, and
only then is the login decoded — so `LoginPacket` already knows which shape to
read (0.16 inserts a game-edition byte and frames the JWT blob with a uvarint
length; 1.0 sends the identical login frame, only the claimed int moved). The
claim is only trusted for *choosing a wire*; admission is still decided by
`ACCEPTED_PROTOCOLS` afterwards, exactly as before.

## The 0.16 wire (protocol 91)

0.16 is the biggest jump of the three: the scalar alphabet itself changed. In
line with the design, all of it is expressed as capabilities and per-packet
branches against the reference implementation — one packet class still covers
all three generations.

### Scalars and framing

| Thing | 0.14 / 0.15 | 0.16 |
| --- | --- | --- |
| string | short length | uvarint length |
| item slot | short id, byte count, short data | varint id, varint aux `(damage<<8)\|count` |
| entity id | long | zigzag varint |
| block position | three ints (0.15) | varint x, byte y, varint z |
| vector (pos/motion) | three big-endian floats | three little-endian floats |
| batch: payload length | int | uvarint |
| batch: inner packet lengths | int | uvarint |
| list counts | short/int | uvarint |
| most ints (time, action, difficulty, ...) | int | varint / uvarint |

`DataPacket` overrides `getString/putString`, `getSlot/putSlot`,
`getEntityId/putEntityId` so a packet body stays linear and reads the right
shape for whatever `Protocol` it is bound to. Slot NBT stays the classic
little-endian format on 0.16 — matching the reference server byte for byte.

### Packet ids

Everything was renumbered (`TEXT` moved `0x07 -> 0x0a`, `INTERACT`
`0x1e -> 0x22`, ...). The 0.16 ids live in the packets' `IDS` tables next to
the 0.14 ones. New 0.16-only packets (`ResourcePacksInfo`,
`ResourcePackClientResponse`, `AddHangingEntity`, `LevelSoundEvent`,
`InventoryAction`, `SetCommandsEnabled`, `SpawnExperienceOrb`,
`ReplaceSelectedItem`, `AddItem`, `AvailableCommands`, `CommandStep`) declare
`const WIRE = [ProtocolInfo::V16]`, so their ids — which collide with
unrelated 0.15 ids, e.g. `0x07` is Text on 0.15 but ResourcePacksInfo on
0.16 — are only ever pooled for wire 91.

### Metadata and NBT

Entity metadata changed twice over: the record layout became
uvarint-count / uvarint-key / uvarint-type, the key numbers moved
(nametag 2 -> 4, air 1 -> 7, potion color 7 -> 8, lead holder 23 -> 38), and
the booleans (show-nametag, silent, no-ai, leashed) folded into the
`DATA_FLAGS` long as bits 14/17/16/25. Show-nametag also sets bit 15
(`ALWAYS_SHOW_NAMETAG`) for `human` entities (players), matching src16, so
0.16 player nametags stay visible. Because those properties are folded into
`DATA_FLAGS`, `SetEntityDataPacket` carries the entity's full property
snapshot (`fullMetadata`) alongside partial updates on the 0.16 wire; merging
them keeps the nametag (and the other folded) bits set when only `DATA_AIR`
or `DATA_FLAGS` changes. `Binary::writeMetadata()` takes the
bound `Protocol` and performs the whole translation for 0.16, so the engine
keeps its 0.15 key space everywhere.

Tile (block entity) NBT on the 0.16 wire is the network format: varint tag
names, ints and list sizes. `NBT::write($network)` / `NBT::read($buffer,
$multiple, $network)` carry a `$network` flag through every tag class, and
`Spawnable` tiles pick it from the receiving player's protocol. Slot NBT is
unchanged on all three wires.

### The login handshake

1. client sends `LoginPacket`: protocol int, then (0.16 only) a game-edition
   byte, then the zlib'd JWT chain behind a **uvarint** length (0.15 uses an
   int length). Same chain/skin token contents as 0.15.
2. server sends `PlayStatus LOGIN_SUCCESS` — both JWT generations expect it.
3. **0.16 only**: server sends an empty `ResourcePacksInfoPacket`. The client
   answers with `ResourcePackClientResponsePacket`, which the server accepts
   and ignores — nothing to download. Upstream sends StartGame without waiting
   for that answer and so does this build.
4. StartGame (complete reshape: two entity ids, LFloat position and spawn,
   varint seed/dimension/generator/gamemode/difficulty, achievements, day
   cycle, edu mode, weather levels, `commandsEnabled`, world name).
5. SetTime / SetSpawnPosition / SetHealth / SetDifficulty / creative
   contents / entity data, then chunks on request and `PlayStatus PLAYER_SPAWN`.

For 0.16 the server also sends `AvailableCommandsPacket` after the creative
contents (the 0.16 client dispatches `/commands` through `CommandStepPacket`
instead of chat), and `StartGame` carries the difficulty and world name.

### Batch framing

`Network::processBatch()` and `Network::batchPackets()` read/write the inner
per-packet length with the session's shape (int vs uvarint), one batch per
wire protocol as before. `BatchPacket` itself frames its payload the same way.

### What is deliberately the same

* The chunk payload (ids/data/light/heightmap/biomes) — identical bytes on
  all three wires; only the packet header changed.
* The engine, world format, items, crafting rules and tiles — a 0.16 client
  joins the same 0.15.10 world as everyone else.
* LevelEvent ids and the weather/particle events — 0.16 understands them,
  so `LevelEventPacket` keeps covering sounds on all clients.
* The login JSON/chain semantics, skin sizes and the online-mode check.

### Known limitations on the 0.16 client

Matched one-for-one with the reference 0.16 implementation (`src16`),
i.e. the upstream server behaves the same way:

* **Creative pick-up**: 0.16 clients send `InventoryActionPacket` when taking
  an item from the creative menu. The reference server accepts and ignores
  it, and so does this build — the engine keeps the 0.15 creative flow.
* **Item frames**: 0.16 renders item frames as hanging entities
  (`AddHangingEntityPacket`), this engine spawns them as 0.15-style tiles for
  every client. The packet class exists and is pooled for plugins.
* **CraftingDataPacket**: not sent at login on any wire (the reference server
  does not either); clients use their built-in recipe book, and the server
  validates crafting via `CraftingEventPacket`.
* 0.16's own level-sound events (`LevelSoundEventPacket`) are implemented but
  not emitted by the engine, which keeps using `LevelEventPacket` — which the
  0.16 client still honours.

## The 1.0 wire (protocol 100)

1.0 kept the `0xfe` prefix, the RakNet 6 transport and the 0.16 scalar alphabet
(varint strings, varint slots, varint entity ids, LFloat vectors, uvarint batch
framing). What changed is a set of body shapes — every one expressed as a new
capability flag, exactly like the 0.16 integration before it:

| Packet | 0.16 | 1.0 |
| --- | --- | --- |
| every packet | ids `0x01`–`0x4c` | ids `0x01`–`0x58` (IDS tables) |
| block position (any packet) | varint x, **byte y**, varint z | varint x, **uvarint y**, varint z (`CAP_POS_VARINT`) |
| metadata POS value | varint x, byte y, varint z | three signed varints |
| metadata MAX_AIR key | key 44 | **key 43** (`CAP_MAXAIR_43`) |
| `AddEntityPacket` | yaw, pitch, modifiers int | **pitch, yaw**, attribute list (`CAP_ENTITY_ATTRIBUTES`, `CAP_PITCH_FIRST`) |
| `UseItemPacket` | coords, face, ... | coords, **block id**, face, ... (`CAP_USE_BLOCK_ID`) |
| `UseItemPacket` face value | air-use is `0xff` | air-use is **-1**, translated back to `0xff` at decode (`CAP_VARINT_WIRE`) |
| `ContainerSetSlotPacket` | window, slot, hotbar, item | + trailing flags byte (`CAP_SETSLOT_FLAGS`) |
| `ItemFrameDropItemPacket` | coords + slot | coords only (`CAP_ITEMFRAME_SLOT` is 0.16-only) |
| `InventoryActionPacket` | uvarint, slot | uvarint, slot, 2 varints (`CAP_INV_ACTION_EXTRA`) |
| `CraftingDataPacket` | type-1 terminator varint, swapped shaped bounds | no terminator, row-major shaped ingredients (`CAP_RECIPE_ROW_MAJOR`) |
| `ResourcePacksInfoPacket` | short counts, big-endian longs | LShort counts, LLong sizes (`CAP_PACK_LSHORT`) |
| `ResourcePackClientResponsePacket` | status byte + tail (ignored) | status + LShort-framed pack id list, parsed |
| `TextPacket` | types 0–5 | + `TYPE_WHISPER` (6), same shape as chat |
| `AdventureSettingsPacket` | flags bits 0–7 | + bit 8 `worldBuilder` |
| `PlayerActionPacket` | actions 0–14 | + glide actions 15/16 |
| `FullChunkDataPacket` | order byte + flat payload | **no order byte + section-interleaved payload** (`CAP_CHUNK_SECTIONS`) |

### Metadata keys past 40 renumbered, and the use-in-air face

Two more 1.0 body deltas sit outside the packet classes because they are
property conventions rather than field shapes:

* **Entity metadata renumbered its keys from 24 up** (the old Enderman damage
  field at 24 is gone on 1.0): player flags 26 -> 27, bed position 28 -> 29,
  and the block past 40 — NPC skin 41, URL 42, MAX_AIR 43, MARK_VARIANT 44 —
  sits one below its 0.16 number. The engine only synthesizes one of these
  (MAX_AIR, emitted next to AIR), so `CAP_MAXAIR_43` moves that one write
  from key 44 to key 43 on the 1.0 wire. Writing the 0.16 key instead lands
  a bogus MARK_VARIANT on every entity, and the 1.0 client answers by
  drawing the villager trade emerald over its head — that was the
  "emerald above every entity" bug. The keys the engine actually folds
  (player flags 27, bed position 29, lead holder 38, scale 39, interactive
  tag 40) already carried their 1.0 numbers through the 0.16 tables.
* **Use-in-air face.** 0.14 clients write `0xff` in the UseItem face byte
  when they tap "use" with no block in front (snowballs, eggs, xp bottles,
  splash potions, fishing rods, bow draws). The 0.16 and 1.0 wires serialize
  face as a signed varint, and the clients write `-1` there — the engine's
  `face === 0xff` branch never fired, so those clients could not throw
  anything. `UseItemPacket::decode()` now translates `-1` back to `0xff`
  while reading, which restores the whole right-click-air branch for both
  wires and leaves the 0.14 byte path untouched.

### The chunk payload conversion

`FullChunkDataPacket::convertChunk100()` rebuilds the engine's flat payload
into the 1.0 shape at encode time. The critical part is that the engine's
3D bytes are **not** stored per-section, so the conversion has to regroup
them, and how depends on which provider the chunk came from (the packet's
`order` field):

* `ORDER_COLUMNS` (McRegion, LevelDB): the flat arrays are vertical columns,
  index `(x << 11) | (z << 7) | y`. A 16-high section is scattered over 256
  runs of 16 ids (8 nibble bytes), which are gathered per `(x, z)` column.
* `ORDER_LAYERED` (Anvil): eight contiguous sections, each internally
  `(y << 8) | (z << 4) | x` - x varies fastest - which needs a full
  transpose (precomputed permutation tables, built once).

1.0 wants sections internally `(x << 8) | (z << 4) | y` - y varies fastest -
with the nibble arrays at `(x << 7) | (z << 3) | (y >> 1)`, even y in the low
nibble. Then follow a little-endian **short** heightmap, plain biome **id**
bytes (the top byte of each biome colour), a border-block count, and
**zigzag** varint-coded extra data whose key is re-packed from
`(x<<11 | z<<7 | y)` to `(x<<12 | z<<8 | y)`. Tile NBT keeps the 0.16
network encoding. The chunk cache stays raw and builds one batch per
wire, so no memory cost is added.

Trailing all-air sections are not sent: 1.0 only accepts a contiguous stack,
so the count is "highest section with blocks plus one" - the same as the
reference server - which also halves the payload size for typical terrain.
The byte output is verified against the GenisysPro serializer shape for both
provider orders (see the differential harness in the build scripts).

The async chunk request tasks now also carry block extra data across the
worker boundary (it is serialized on the main thread, because
`toFastBinary()` does not include it).

### The login handshake became a state machine

0.16 accepted a fire-and-forget pack acknowledgement; 1.0 gates the world data
on a two-way handshake (`CAP_PACK_STACK`):

```
server: PlayStatus LOGIN_SUCCESS
server: ResourcePacksInfo (empty, 1.0 framing)
client: ResourcePackClientResponse HAVE_ALL_PACKS
server: ResourcePackStack (empty)
client: ResourcePackClientResponse COMPLETED
server: StartGame ... chunks ... PlayStatus PLAYER_SPAWN
```

`Player` defers `processLogin()` until COMPLETED arrives (see the
`V16_RESOURCE_PACK_CLIENT_RESPONSE_PACKET` case); refused/unknown statuses
close the connection with the standard resource-pack kick messages. The 0.16
flow is byte-for-byte unchanged.

### New packets (one file each, `WIRE = [V100]`)

`ServerToClientHandshake`, `ClientToServerHandshake` (encryption exists but is
never enabled, matching the engine), `ResourcePackStack` (login flow above),
`RiderJump`, `BlockPickRequest` (accepted, ignored — the engine keeps the
0.15 pick-block flow), `PlayerFall`, `ClientboundMapItemData`,
`MapInfoRequest`, `Camera`, `BossEvent`, `ShowCredits`, `CommandBlockUpdate`
(no command blocks in the engine; pooled for plugins), `UpdateTrade`,
`ResourcePackDataInfo` / `ResourcePackChunkData` / `ResourcePackChunkRequest`
(no packs are ever advertised; pooled for plugins), `Transfer`, `PlaySound`,
`StopSound`, `SetTitle`. The 1.0 replacement of `ReplaceSelectedItem` is the
same slot-only body, so the existing class gained id `0x48` instead of a
duplicate file. TelemetryEvent (`0x41`) and GameRulesChanged (`0x49`) are not
implemented — the reference server (GenisysPro) ships no packet class for
either.

### Validation

* differential wire harness (41 cases, run against this tree during the
  integration): every re-written V100 packet body is checked against an
  independent encoder transcribed from the src107 packet definitions, and the
  0.14/0.15/0.16 paths of every touched packet are asserted unchanged;
* id-map audit (351 assertions): every registered packet resolves to its
  src107 id on the V100 pool, and no id collides inside any of the four pools
  (this audit is what caught `RequestChunkRadius` / `ChunkRadiusUpdated`
  initially falling back to their 0.15 ids).


## The 1.1 wire (protocol 113)

1.1.0 through 1.1.7 clients claim `110`, `111`, `112` or `113`; all four
resolve onto wire format `V110` (113), exactly the way the 1.0.x claims
collapse onto the V100 wire. The server advertises protocol 113 (`1.1.5`)
so older clients see an up-to-date server on the list. The bodies 1.1
borrowed from 1.0 — attribute lists, chunk sections, the resource-pack
state machine — are inherited by the same capability flags; only the
transport and the renumbered ids are new.

### The transport lost its prefix

Every earlier wire prefixes each encapsulated packet with a one-byte RakLib
encapsulation prefix (the byte the 0.14 and 0.15 wires call their session
prefix). On the 1.1 wire that prefix is gone: an encapsulated payload starts
directly with the packet id. The batch packet moved into the freed `0xfe` slot
(it left the game id space), and the zlib stream behind it is raw — no
payload-count header in front of the stream. The `Protocol` flag
`CAP_RAW_WIRE` and the batch path keyed on it are the only places this
surfaces.

A 1.1 client opens its session with the login in one of two shapes: a bare
`[0x01][int protocol]` frame, or — because the chain is no longer compressed
(see below) and therefore large — a batched `[0xfe][zlib stream]` whose first
inner packet is the login. The bare frame is sniffed by the raw branch like
any other 1.1 packet. The batched one is the hard case: `0xfe` is also the
encapsulation prefix of 0.15/0.16/1.0, so on an unbound session the byte
alone is ambiguous. The disambiguator is the zlib stream itself: it always
opens with a valid RFC 1950 header (deflate method — low nibble `8` — and a
header checksum that is a multiple of 31), and no game packet id of the
prefixed generations ever had that shape; their first frame is the login
(`0x01`) or their own batch (`0x06`). `RakLibInterface::startsWithZlib()`
performs that check, and only for a session that is not bound yet — once a
session has its wire, a `0xfe` first byte means whatever that wire says it
means.

### The login chain lost its zlib wrapper

0.15, 0.16 and 1.0 deflate the JWT chain blob behind the edition byte; 1.1
ships it raw, still behind the same uvarint length (`src115` reads it with a
plain `getString()` and never inflates). `CAP_LOGIN_RAW_CHAIN` carries that
difference: `PacketSerializer::needsLoginCompression()` is false on the 1.1
wire, so `LoginPacket::decodeChain()` skips the `zlib_decode()` the older
wires still perform. The 1.1 chain blob is therefore *larger* on the wire
than 1.0's, which is exactly why clients batch it (see above).

### The id table, and PlayerFall grew up

The pool is a full re-shuffle — 86 ids against the 1.0 table — built from the
`src115` `Info.php` ids through the same per-packet `IDS`/`WIRE` mechanism the
other wires use. One packet was renamed upstream: `PlayerFallPacket` became
`EntityFallPacket` (`0x25`) and gained an entity id and a bool. The engine
tracks fall damage itself, so the packet is decoded and accepted, matching
1.0's behaviour.

### Bodies that differ

* `Login` — the JWT chain blob is no longer zlib-wrapped
  (`CAP_LOGIN_RAW_CHAIN`); see the transport section above.
* `StartGame` — the 1.1 body carries the same fields the V100 wire grew,
  built by the same encoder; the transport-level differences above are what
  actually change on the wire.
* `Animate` — the action became a varlong (`CAP_ANIMATE_VARLONG`).
* `ContainerSetSlot` — slot/action indices are gone from the wire bodies
  (`CAP_NO_CONTAINER_SLOTS`); `ContainerSetContent` gained an entity id
  (`CAP_SETCONTENT_EID`), and the batch packer for it uses uvarint lengths
  (`CAP_PACK_UVARINT`).
* `MovePlayer` / `MoveEntity` — the trailing-field layout of 1.1
  (`CAP_MOVE_TRAILING`).
* `Disconnect` — the hide-disconnect-screen switch is conditionally present
  (`CAP_DISCONNECT_CONDITIONAL`).
* `SetPlayerGameType` carries the player's own game mode
  (`CAP_PLAYER_GAMEMODE`); `GameRulesChanged` packets are not generated —
  GenisysPro ships no packet class for it either.

### 1.1 content

The 1.1 blocks are registered from the `src115` id table: the sixteen glazed
terracottas (white `220` … black `235`, with purple at `219` and `230`
unused, exactly as GenisysPro numbers them), concrete `236` and concrete
powder `237`, each dyed through its 16 damage values. Glazed terracotta
faces the placing player; concrete powder falls like sand and gravel.
1.1-renumbered item ids ride the same per-packet `IDS` map, so a 1.1 client
sees its own ids on the wire while the engine keeps the 1.0 numbering.

### Validation

* the V110 pool is asserted equal to the `src115` id table, id for id (86
  ids), through the same id-map audit as the other wires;
* a differential byte harness (10 cases) transliterates this tree's V110
  encoders and GenisysPro 1.1's own encoders and requires identical output
  for identical inputs: `StartGame`, `Batch`, `Animate`, `ContainerOpen`,
  `ContainerSetContent`, `MovePlayer`, `MoveEntity`, `Disconnect` (shown and
  hidden), `ResourcePackStack` — all byte-identical;
* a full-diff audit of the `src107` (1.0) against the `src115` (1.1) packet
  bodies, with constants resolved and comments stripped, confirmed the
  capability list above is complete: the login chain wrapper is the only
  1.0→1.1 body change that was not already carried by a flag;
* two harnesses run the real classes on a real PHP 7.0 engine:
  `scripts/php110_flow_test.php` replays the whole join — bare login,
  `LOGIN_SUCCESS`, `ResourcePacksInfo`, batched `HAVE_ALL_PACKS` answer,
  `ResourcePackStack`, `COMPLETED`, `StartGame` — asserting every frame
  byte-for-byte, with 1.0 and 0.15 zlib logins as regressions; and
  `scripts/php110_transport_test.php` exercises the real
  `RakLibInterface::getPacket()` binding for every first-frame shape a
  client can produce (bare and batched 1.1 logins, 0.14/0.15/0.16/1.0
  prefixed logins, a 0.15 prefixed batch, and a bound 1.1 batch), 23 checks,
  all green.


## Two different things called "protocol"

A client *claims* a protocol number in its login packet, and the server picks a
*wire format* to speak. These are not the same set:

| | Values |
| --- | --- |
| what a client may claim (`ACCEPTED_PROTOCOLS`) | `41, 42, 43, 44, 45, 46, 60, 70, 81, 82, 83, 84, 91, 100–107, 110–113` |
| wire formats implemented (`WIRE_PROTOCOLS`) | `70, 84, 91, 100, 113` |

0.14.0 claims 45, 0.14.3 claims 70, and the upstream 0.14 source used one packet
set for all four numbers. So every 0.14-era claim (41, 42, 43, 44, 45, 46, 60)
resolves onto wire 70, and every earlier 0.15-era claim (81, 82, 83) resolves onto
wire 84. The 1.0 line works the same way: 1.0.0 claims 100 and 1.0.1–1.0.7 each
claimed one more (101–107); 1.0.8 and 1.0.9 kept 107. The upstream 1.0 source
used one packet set for the whole line, so every claim (101–107) resolves onto
wire 100:

```php
Protocol::accept($packet->protocol);   // may this client join?
Protocol::resolve($packet->protocol);  // which wire format to speak?
```

`Protocol::get()` stays strict and only accepts 70, 84, 91 and 100 — use
`resolve()` for anything that came off the wire.

This distinction matters: comparing the claimed number against the wire
protocols directly is what makes a 0.14 client see "Outdated client" even though
the server can speak its protocol.

## Two classes named ProtocolInfo

There are two, and they are not the same file:

| Class | Read by | Role |
| --- | --- | --- |
| `pocketmine\network\protocol\Info` | game code (`use ...Info as ProtocolInfo;`) | packet ids, `ACCEPTED_PROTOCOLS` |
| `pocketmine\network\ProtocolInfo` | the wire layer, this package's packets | protocol numbers, capabilities, aliases |

Upstream `Player.php` imports the interface as `ProtocolInfo`, so its login check

```php
in_array($packet->protocol, ProtocolInfo::ACCEPTED_PROTOCOLS)
```

reads the **interface**. Both tables therefore carry the full claim list
`[41, 42, 43, 44, 45, 46, 60, 70, 81, 82, 83, 84, 91, 100, 101, 102, 103, 104, 105, 106, 107]`,
and they must never disagree. `tools/verify_layouts.py` fails if they drift apart, and `ProtocolMapTest`
asserts the same, because a `[84]` in the interface is exactly what refuses
every 0.14 client.

## 0.14.3 game content

Both client generations play on the same 0.15.10 engine, but the *game
content* is the 0.14.3 one:

* **Creative inventory** — `inventory/CreativeItems.php` now carries the
  0.14.3 creative list (511 entries, extracted verbatim from the 0.14.3
  engine, upstream order preserved, including its quirks such as the melon
  slice listed twice). `resources/creativeitems.json` (used when
  `server.creative-items-from-json` is on) is the 0.14.3 file as well, so both
  paths serve the same inventory.
* **Crafting recipes** — the hard-coded recipe set is 0.14.3's: 0.14-only
  recipes restored (snow layer as the 1×1 stack shape, stonecutter, nether
  reactor core, golden apple from 9 gold nuggets), 0.15-only recipes removed
  (quartz stairs, dispenser, dropper, hopper, rabbit stew, cooked
  rabbit/mutton). A 0.14 client's stonecutter recipe book now matches the
  server recipe-for-recipe, so nothing it offers can fail validation; 0.15
  clients receive the same list through `CraftingDataPacket`.

  `resources/recipes.json` (the optional `server.recipes-from-json` path) was
  already byte-equivalent to 0.14.3's and is unchanged. Brewing is unchanged
  in content — only the potion constants were renamed between the engines.

### Versioned nametags

Every player's nametag shows the client generation at a glance:

```
KijangZ
0.14.3(70)
```

Format: `NAME\nVERSION(PROTOCOL)`. The label comes from
`ProtocolInfo::versionLabel()`:

| Claim | 41-45 | 46 | 60 | 70 | 81 | 82 | 83 | 84 | 91 | 100-106 | 107 |
| --- | :-: | :-: | :-: | :-: | :-: | :-: | :-: | :-: | :-: | :-: | :-: |
| Version | 0.14.0 | 0.14.1 | 0.14.2 | 0.14.3 | 0.15.0/0.15.1 | 0.15.4/0.15.6 | 0.15.9 | 0.15.10 | 0.16 | 1.0.0–1.0.6 | 1.0.7–1.0.9 |

The chat display name and the player list are untouched — only the floating
nametag changes.

## Deploying it

The archive mirrors a source PocketMine install (`src/` at the root of your
server folder). On the Android device:

```
# back up first
cp -r /storage/emulated/0/PocketMine /storage/emulated/0/PocketMine.bak

# replace the sources
cp -r pocketmine-multiversion/src/* /storage/emulated/0/PocketMine/src/
```

Keep your existing `server.properties`, worlds, `plugin_data` and plugins —
the API is Genisys `GENISYS_API_VERSION 1.9.3` / `API_VERSION 2.0.0`, and all
plugin-facing signatures are preserved (see "Engine changes" below for the one
behavioural difference, `Player::getProtocol()`).

## Engine changes in this build

Everything outside `network/` is stock Genisys 1.9.3 except the four files
below. Each change is the minimum needed to make the engine multi-version
aware; no behaviour changes for 0.15-only servers.

### `Player.php`

* carries the wire `Protocol` alongside the claimed number:
  `setProtocol()` binds the session (called by the transport on every packet),
  `getProtocol()` returns the bound `Protocol`, and the number the client
  claimed at login stays available via `getProtocolNumber()`.
* the login branch decodes both login formats through the normalized
  `LoginPacket` (`clientUUID` is a `UUID` object on both wires, `skinId` falls
  back to 0.14's `skinName`, `clientSecret` is captured for 0.14).
* `online-mode` is only enforced on wires that carry JWT logins — a 0.14
  client can never present an Xbox key, so it is not refused for lacking one.
* the early `LOGIN_SUCCESS` PlayStatus is only sent to 0.15 clients; upstream
  0.14 never sends one before accepting the login.
* batches from a client are decoded against the session protocol:
  `processBatch($packet, $this, $this->getProtocol())`.
* `getChunkCacheFromData()` takes an optional `Protocol`, so a cached chunk
  batch is built for the protocol it will be sent on.

### `Server.php`

* `batchPackets()` delegates to `Network::batchPackets()`, which groups the
  targets by wire protocol and compresses one batch per protocol.
* `broadcastPacketsCallback()` accepts the protocol the payload was built for.
* `getIdentifier(Player)` exposes the session identifier the network layer
  needs to route broadcasts.
* `broadcastPacket()` passes the packet object (not a pre-encoded buffer) into
  the batch path, so large packets are re-encoded per protocol.
* async batch compression (`CompressBatchedTask`) is replaced by synchronous
  per-protocol compression in core; the class is kept in the tree for plugin
  API compatibility, and the `network.async-compression` setting is inert.

### `level/Level.php`

* the chunk cache (`chunk-sending.cache-chunks`) now stores the raw payload
  and builds one compressed batch per wire protocol, lazily, on first use by
  a player of that protocol. Previously a single cached batch would have
  carried one protocol's packet ids to everybody.

### `PocketMine.php`

* version strings only (`VERSION 1.9.3mv`, target shown as
  `v0.14.x & v0.15.10 alpha multiversion`).

## The 0.14 login crash: `hex2bin()` even length / `Must have exactly 16 bytes`

A 0.14 client that passes the protocol check and then times out with

```
Warning: hex2bin(): Hexadecimal input string must have an even length
        in .../src/pocketmine/utils/UUID.php on line 54
[Server thread/CRITICAL]: InvalidArgumentException: "Must have exactly 16 bytes"
        in .../src/pocketmine/utils/UUID at line 66
```

has NOT hit a wire bug. The 0.14 login decodes perfectly; the crash is
`UUID::fromString()` being fed a field that is not a uuid. Both lines of that
signature come from `UUID::fromString()` -> `fromBinary(hex2bin($input))`:
`hex2bin()` warns when the input has odd length and returns `false`, and
`fromBinary()` then throws on the empty string.

Reproduced with a real 0.14 login packet (username `KijangZ`, 19-digit
clientId), against the device's own `UUID.php`:

| what `fromString()` was fed | result |
| --- | --- |
| `$packet->clientUUID` (object or its string form) | OK — round-trips |
| `$packet->clientId` (`8388830675556400000`, 19 chars, odd) | exact crash above |
| `$packet->username` (`KijangZ`, 7 chars, odd) | exact crash above |
| `$packet->skinName` (`Standard_Custom`, 15 chars, odd) | exact crash above |

This build removes the crash by construction: the 0.14 wire is bound before
login (prefix sniff), so the flat `LoginPacket` layout is decoded and
`clientUUID` is read as the 16 raw bytes it is — `UUID::fromBinary()`, never
`fromString()`. The login branch also guards against a missing UUID outright.

## The ping string can only advertise one protocol

`MCPE;name;protocol;version;players;max` carries a single number, so the newest
protocol is advertised. Older clients still connect — the ping string is not
enforced at login — but the server list will show them an "outdated server"
style entry for the version line. If that matters, answer the query per client
version in `RakLibInterface::setName()`.

## Adding a protocol

1. Add the number to `ProtocolInfo::WIRE_PROTOCOLS`, and to
   `ACCEPTED_PROTOCOLS` if clients may claim it.
2. Add a `case` to `Protocol::__construct()` with its prefix and capabilities.
3. Add its packet ids to the `IDS` constant of each renumbered packet.
4. Add a capability flag only if the new protocol needs a question the existing
   flags cannot ask.
5. If the new number is a minor revision that shares a wire format with an
   existing one, add it to `ProtocolInfo::ALIASES` instead of writing a new
   `case` — that is how 0.14.0–0.14.2 are handled.

No new files, no new directories. (0.16 needed exactly eleven new files — one
per packet that did not exist before — plus the capability flags; everything
else was a `case`, an `IDS` entry or a branch. 1.0.x needed twenty new packet
files, eleven new capability flags, and the rest was again `case`, `IDS` and
`WIRE` entries plus capability branches — the file count is driven purely by
packets that did not exist on any earlier wire.)

Watch the id table: a packet that hardcodes an id instead of using `IDS` can
collide with a real packet on another protocol and silently take its place in
the pool. `tools/verify_layouts.py` checks for that, and so does
`ProtocolMapTest` — and the same class of audit caught two real collisions
during the 1.0 integration (see "Validation" above).

## Notes

* PHP 7.0 only: no `void`, no nullable types, no `iterable`, no short list
  destructuring, no multi-catch.
* `RemovePlayerPacket` exists only on the 0.14 wire (`WIRE = [V14]`, id
  `0x97`). `Human::despawnFrom()` sends it to 0.14 clients so leaving players
  are removed correctly; 0.15/0.16 keep using `RemoveEntityPacket`.
* `ChunkRadiusUpdatePacket` (0.14) and `ChunkRadiusUpdatedPacket` (0.15) are the
  same packet with different names; the newer name is used.
* `StrangePacket` is present as an inert compatibility class: it is not
  registered in any packet pool and never sent by core, so its hardcoded
  `0x1b` (which equals `MOB_EQUIPMENT_PACKET` on 0.15) is never resolved on
  the wire. Upstream Genisys 0.15 ships the same class with the same id.
* Every 0.14-era claim (41–46, 60) resolves onto the 0.14 wire format, and
  every 0.15-era claim (81–83) onto the 0.15 one, matching the upstream
  sources, which used one packet set per line. One known divergence remains
  for the pre-0.14.3 claims (41–46, 60): their clients omit the trailing slot
  in `UseItemPacket`, which this layer always reads. Protocol 70 and 84
  clients are unaffected.
* RakLib itself is unchanged: both sources ship RakLib 0.8.0 / protocol 6, and
  the only differences are cosmetic. 0.16 and 1.0.x speak over the same RakNet 6
  transport with the same `0xfe` encapsulation prefix as 0.15.
* The 0.16 wire layer was validated against the reference implementation
  (`src16`) with a byte-exact differential harness: every packet encoded for
  wire 91 matches the reference server's own encoder output, every 0.14/0.15
  byte is unchanged from the previous build, decoders cross-agree on
  field values, and a synthetic 0.16 login (JWT chain + skin token + edition
  byte) decodes identically on both trees.
* The 1.0 wire layer was validated the same way against `src107`
  (GenisysPro 1.0.0–1.0.9): the differential harness and the id-map audit
  (see "The 1.0 wire") both pass, with every 0.14/0.15/0.16 path of every
  touched packet asserted byte-identical to the previous build.
* 1.0 renders 0.16-style metadata unchanged except for the POS type; the
  `minecraft:` attribute names and the `NAMES16` remap apply to both wires.
* The 1.0 chunk payload keeps the 0.16 tile NBT encoding, so `Spawnable`
  tiles need no changes.
* `StrangePacket` is now explicitly `WIRE = [ProtocolInfo::V14]`: its
  hardcoded `0x1b` equals `MOB_EQUIPMENT_PACKET` on 0.15 and
  `LEVEL_EVENT_PACKET` on 0.16, so it must never be pooled for those wires.
  It remains unregistered and inert, as upstream.


## 1.0.5 — the 1.1 release

Version `1.0.5` adds the fifth wire, 1.1.0–1.1.7 (see "The 1.1 wire"), and
is a drop-in replacement over 1.0.4: same layout, same plugin API
(`API_VERSION 2.0.0`, Genisys `1.9.3`), same behaviour for the four older
clients, validated byte-for-byte against the unchanged 1.0.4 tree.

### The startup crash in the first 1.0.5 build

The first 1.0.5 build shipped a PHP 7 fatal on boot:

```
Fatal error: Declaration of pocketmine\block\GlazedTerracotta::getName()
must be compatible with pocketmine\block\Block::getName(): string
```

`Block::getName()` declares the `: string` return type, and the three new
1.1 block classes (`GlazedTerracotta`, `Concrete`, `ConcretePowder`)
overrode it without one. On PHP 7.0 that is a fatal error the moment the
class is declared during `Block::init()`. All three now declare
`getName() : string` like every other block.

`Husk::getName()` had the same latent signature (inherited from 1.0.4,
where the class is registered by name but the mismatch never fired on the
author's runtime); it now also declares `: string` for consistency with
its siblings `Stray` and `ZombieVillager`.

### The second hotfix: 1.1 players stuck at "syncing resource packs"

With the crash fixed, 1.1 clients connected but never got past the pack
screen — the session never reached the resource-pack handshake. Two
overlapping causes, both fixed:

1. **1.1 ships the login chain uncompressed.** 0.15/0.16/1.0 deflate the
   JWT chain blob behind the edition byte; `LoginPacket::decodeChain()`
   unconditionally ran `zlib_decode()` on it, so a 1.1 login decoded to
   garbage and the session died at validation. The fix is the new
   capability flag `CAP_LOGIN_RAW_CHAIN` (V110 only): on that wire the
   blob is used raw, exactly as the `src115` reference reads it.
2. **A 1.1 client may batch its login.** The first frame of a 1.1 session
   can be `[0xfe][zlib stream]` — the byte that is also the encapsulation
   prefix of 0.15/0.16/1.0. The prefix sniff grabbed it as a prefix, read
   the first zlib byte as a packet id, resolved nothing, bound the session
   to wire 84 and silently dropped every frame afterwards — a permanent
   hang on the pack screen. `RakLibInterface` now recognises a zlib
   header (RFC 1950: deflate method, window <= 32k, checksum a multiple
   of 31) behind the `0xfe` of an unbound session and routes it to the
   raw-wire branch instead; a prefixed first frame (login `0x01`, old
   batch `0x06`) can never look like a zlib header, so the older wires
   are untouched.

### How the fixes were verified

* a full-diff audit of the `src107` (1.0) vs `src115` (1.1) packet bodies,
  constants resolved and comments stripped, proving the login-chain
  wrapper is the *only* 1.0→1.1 body change the capability set had
  missed — every other difference was already behind a flag (and the
  renamed `CommandStep` fields decode the same bytes either way);
* two harnesses running the real classes on a real PHP 7.0.33 engine:
  the join-flow harness replays bare login → `LOGIN_SUCCESS` →
  `ResourcePacksInfo` → batched `HAVE_ALL_PACKS` → `ResourcePackStack` →
  `COMPLETED` → `StartGame` byte-for-byte, with 1.0 and 0.15 zlib
  logins as regressions; the transport harness drives the real
  `RakLibInterface::getPacket()` with every first-frame shape a client
  can produce (bare/batched 1.1, 0.14/0.15/0.16/1.0 prefixed logins, a
  0.15 prefixed batch, a bound 1.1 batch) — 23 checks, all green;
* a static signature checker emulating PHP 7.0 inheritance rules
  (`scripts/check_signatures.py`) walks every class in the tree against
  every ancestor: zero fatal-class mismatches remain (the five
  parameter-count warnings it still reports are inherited unchanged from
  1.0.4 and are E_WARNING, not fatal, on PHP 7.0 — GenisysPro 1.1 ships
  the same signatures);
* `php -l` over the whole tree on real PHP 7.0.33: no syntax failures;
* a class-binding harness (`scripts/bind_harness.py`) declares every class
  of both trees on a real PHP engine, parents first: zero regressions, and
  `Husk` now binds where the 1.0.4 tree fails;
* the 1.1 pool audit and the differential byte harness both still pass.

### Compatibility notes

* PHP 7.0.x, exactly like 1.0.4 — no PHP 7.1+ syntax is used anywhere in
  the changed files (nullable types, `void`, arrow functions are all
  absent, enforced by scan);
* the two pre-existing PHP 8.0 incompatibilities (the `Void`/`Object`
  class names of the old generators) are unchanged from 1.0.4 — legal on
  PHP 7.0, where this server runs.

## 1.1.1 — the gameplay round: animations, particles, block-place sound, action buttons

Same tree as 1.1.0 with four gameplay fixes on the newer wires. Three new
capability flags carry them, and every one of them only ever *adds* packets
for 1.0/1.1 — 0.14-0.16 behaviour is untouched.

### 1.0/1.1 players never swung (arm swing, eating feedback)

`CAP_SERVER_SWING` (V100, V110). The 1.0/1.1 client stopped sending
`AnimatePacket` when it punches: entity attacks, air-punches, boat hits and
block hits arrive as bare `InteractPacket ACTION_LEFT_CLICK` /
`PlayerActionPacket ACTION_START_BREAK` with no animation attached, so
nobody — not even other 1.0/1.1 players — ever saw these players swing.
`Player::broadcastArmSwing()` now fires the `AnimatePacket(ARM_SWING)`
broadcast on those two paths. The eating completion broadcast
(`EntityEventPacket USE_ITEM` out of `Food::onConsume()`) was already
wire-correct; the codec itself is byte-for-byte the reference one, which
the differential harness re-proves on every run.

### Particle mismatch between 0.16 and 1.0/1.1

`CAP_PARTICLE_RENUMBERED` (V100, V110). 1.0 renumbered the particle type
ids that ride inside the `EVENT_ADD_PARTICLE_MASK` event id: it inserted
BLOCK_FORCE_FIELD(3), EVAPORATION(6), RISING_RED_DUST(11),
HUGE_EXPLODE_SEED(15), SUSPENDED_TOWN(19), SPLASH(21) and FALLING_DUST(25),
so nearly every id after the insertion point moved (smoke 3->4, explode
4->5, heart 15->17, ...). The engine particle classes speak the 0.14-0.16
table, so a 1.0/1.1 player next to a 0.15 player saw a different particle
for the same event. `LevelEventPacket` now translates the id through a
31-entry map (built from the `src16`/`src107` particle class pairs, with
WHITE_SMOKE->EVAPORATION, TOWN_AURA->SUSPENDED_TOWN, WATER_SPLASH->SPLASH
and DUST->FALLING_DUST following the src107 aliases). Ids 1-2 are
unchanged on both tables; unknown ids pass through untouched.

### Block placing sound on 0.16-1.1

The 0.16 client does not play the legacy `LevelEvent 1052` any more — the
place sound moved to the new `LevelSoundEventPacket` when that packet
appeared in 0.16, and 1.0/1.1 follow the `src115` reference
(`BlockPlaceSound` there is `SOUND_PLACE`, pitch 1, extraData = block id).
`BlockPlaceSound::encode()` now returns two packets: the 1052 event
restricted to `[V14, V15]`, and a `LevelSoundEventPacket(SOUND_PLACE)`
restricted to `[V16, V100, V110]` with `extraData` = block id and
`volume` = 1 filled for both shapes (0.16 writes the volume scalar, 1.0/1.1
the extraData). 0.14/0.15 keep their unchanged legacy sound.

### Action buttons on 1.0/1.1 (Ride on boat, ...)

`CAP_MOUSEOVER_ACK` (V100, V110). These clients draw the interact action
button only after the server acknowledges their entity mouseover: the
client sends `InteractPacket ACTION_MOUSEOVER` and waits for the same
packet back, with the entity's interactive-tag metadata (key 40, string —
`Entity::DATA_INTERACTIVE_TAG`, new constant matching the references)
carrying the button text. `Player::acknowledgeMouseover()` echoes the
packet and writes a per-viewer `SetEntityDataPacket` with the tag
("Ride" for boats and normal minecarts, never broadcast, cleared again
when the crosshair leaves the entity). The Fish button on a held fishing
rod is client-side item logic; rod usage itself already goes through the
use-in-air face fix from 1.0.4.

### Validation

* the differential byte harness (285 packet shapes across the five wires,
  neonite vs `src14`/`src15`/`src16`/`src107`/`src115`) still passes with
  zero new diffs, and the animate round-trip, pool-collision and capability
  audits are all green;
* a dedicated fix harness checks all 31 particle translations against the
  `src107` TYPE table for V100/V110 and byte-identity on V14/V15/V16, the
  place-sound delivery matrix per wire (1052 on 70/84 only, SOUND_PLACE on
  91/100/113 only), and the exact 1.1 `LevelSoundEvent` bytes
  (`19 05 ... 02 02 00 00` — sound 5, extraData 1, pitch 1 — for stone);
* the interactive-tag `SetEntityDataPacket` encodes as
  `27 <eid> 01 28 04 04 52696465` on wire 113 (one metadata entry: key 40,
  string "Ride"), and the mouseover echo as `21 04 <eid>`;
* `php -l` over the whole tree on the real PHP 7.0.3 engine: 1110 files,
  no syntax failures.

## 1.1.2 — the animation round: swings for the 1.0/1.1 player himself

1.1.1 made other players see a 1.0/1.1 player swing. Field testing showed
the acting client itself still showed nothing, and swings the client does
send were not echoed either: a 1.0/1.1 player never saw *his own* breaking
or interact animation, and the whole swing channel stayed one-directional.
The swing model is reworked around that:

### The actor matters too

`Player::broadcastArmSwing()` now serves **both directions**: it still
broadcasts the `AnimatePacket(ARM_SWING)` to the viewers, and — on
`CAP_SERVER_SWING` wires only — **echoes the same packet back to the acting
player**, so a 1.0/1.1 client that does not reliably render its own swing
locally visibly moves its arm. 0.14-0.16 clients animate locally and get no
echo, exactly as before.

The `ANIMATE_PACKET` handler relays client-sent animations to the viewers as
it always did, and now also echoes a client-sent swing back to the 1.0/1.1
actor on arrival.

### Every click swings

The synthesis now covers the whole click surface on the 1.0/1.1 wires,
not just attacks and mining starts:

* `InteractPacket` `ACTION_LEFT_CLICK` and **`ACTION_RIGHT_CLICK`** (entity
  attack, boat hit, air-punch, entity interact);
* `UseItemPacket` with a block face 0-5 (block place, door/chest open -
  placed and failed alike) and with face `0xff` for every non-consumable
  held item (rod cast, projectile throw; eating a consumable is left to the
  client's own eating animation);
* `PlayerActionPacket` `ACTION_START_BREAK` and, on the 1.1 wire, every
  `ACTION_CONTINUE_BREAK` mining tick (paced to the vanilla swing rate);
* `RemoveBlockPacket` (creative instant-break).

### One swing per click

A click that carries its own `AnimatePacket` (whenever a client does send
one) and the synthesized swing describe the same physical arm movement.
`Player::$lastArmSwing` (the new suppression window,
`SWING_SUPPRESS_SECONDS` = 0.25 s) makes whichever arrives first win:
the handler records a client-sent swing, the synthesis skips while the
window is open, and mining ticks are paced to the vanilla rate through the
same window.

### Validation

* `tests/` swing-flow harness (reflection-built `Player` on wires 84/100/
  113): viewer receives the swing, the 1.0/1.1 actor receives the echo, a
  0.15 actor receives none, duplicates within the suppression window are
  dropped and a client-sent swing suppresses the synthesis;
* the animate round-trip harness still proves the codec byte-for-byte
  (V70 `b2 01 <long>`, V84 `27 01 <long>`, V91/V100 `2d/2b 02 0a`,
  V113 `2c 01 0a`) against the references;
* pool-collision audit still clean on all five wires; `php -l` over the
  whole tree on the real PHP 7.0.3 engine.

## 1.1.3 — the held-item action button: the "Fish" button for the rod

1.1.2 drew the crosshair action button for the entities a 1.0/1.1 player aims
at (the boat "Ride"). Field testing showed the **held-item** button never
appeared: holding a fishing rod, a 1.0/1.1 client shows no "Fish" button at
all, so mobile players have no cast control.

### Why the button was missing

The mechanism comes straight out of the 1.0.2 client engine: a 1.0/1.1 client
draws its crosshair action button from the **`INTERACT_TEXT` entity metadata
(key 40)** — the tag of the entity under the crosshair, and, while the
crosshair is on no entity, **the tag of its own player entity**. The vanilla
server's tick keeps that own-entity tag set to the **held item's interact
text** (`Player::normalTick` in the client engine: aim entity's text when
targeting one, else the carried item's text, written into
`EntityDataIDs::INTERACT_TEXT`), and a fishing rod's interact text is what
renders as the "Fish" button. The 1.0/1.1 wires are also the only ones with
the button at all: 0.14–0.16 never send it and no other item than the rod
carries an interact text on this engine.

`sendInteractiveTag()` only ever wrote the key-40 metadata of *other*
entities a viewer aims at, so the own-entity half of the protocol — the whole
held-item channel — was simply never spoken.

### The fix

`Player::sendHeldItemInteractTag()` fills the missing half: while the held
item is a fishing rod it sets the own-entity interactive tag to `"Fish"`
through the same per-viewer `SetEntityDataPacket` the "Ride" tag uses, and
clears it (empty string) whenever the held item changes to anything else.
One packet per change, deduplicated through `Player::$heldItemTag`, and
nothing at all outside the `CAP_MOUSEOVER_ACK` wires.

The tag is kept in step from every path the held item can change:

* the client's hotbar switch — `MOB_EQUIPMENT_PACKET`, right after
  `setHeldItemIndex()`;
* the inventory's held-item refresh — `PlayerInventory::sendHeldItem()`,
  whenever the holder itself is among the targets (give, craft, pickup,
  creative, item consumption — the same paths that tell the client what it
  holds);
* the join sequence — `doFirstSpawn()`, right after the inventory contents,
  so a player who logs in holding a rod starts with the button in place.

For parity with the vanilla tick, `acknowledgeMouseover()` also tags a
**player entity holding a rod** for whoever aims at them, so one player
aiming at another rod holder reads "Fish" there too (boat "Ride" and rod
"Fish" are the two interactive-tag sources, entity and item, exactly as in
the client engine's own priority order).

### Validation

* the fish-button harness (reflection-built `Player` on wires 70/84/91/
  100/113 with a stub inventory): rod in hand sends exactly one
  `SetEntityDataPacket` about the player's own entity id with key-40 string
  `"Fish"`, unchanged item sends nothing, switching away clears, switching
  back re-sets, empty hand starts silent — and the three older wires send
  nothing at all;
* wire-frame assertion on the 1.0/1.1 bytes: `[id][eid zigzag][count 1]
  [key 0x28][type 4][len 4]"Fish"` and the zero-length clear frame —
  matching the `src115` reference `putEntityMetadata` byte for byte;
* every prior harness re-run green: swing flow, animate round-trip, fixes,
  pool-collision audit; `php -l` over the whole 1110-file tree on the real
  PHP 7.0.3 engine, no failures.

## 1.1.4 — the fishing round: reel line, potion splash color, launch sounds

Three reports, one per legacy subsystem, all fixed on the same principle as
the earlier rounds: find what the reference servers actually put on the wire,
and make the engine speak it per protocol.

### The fishing rod threw its hook without a line (every protocol)

`linkHookToPlayer()` / `unlinkHookFromPlayer()` — the pair that broadcasts
`EntityEventPacket::FISH_HOOK_POSITION` (12) / `FISH_HOOK_TEASE` (14) for the
hook's entity id — existed in the engine (and in every reference source,
unchanged since 0.14) but the rod-use block never called them: it assigned
`$this->fishingHook` directly and spawned the entity. The legacy client only
draws the reel line from the hook back to the rod-holding player once it
receives the hook-position event for the hook's entity id; without it the
hook flies out bare, which is exactly what was reported ("only the fishing
hook entity, no fishing reel line", on all protocols).

The cast now calls `linkHookToPlayer()` right after `spawnToAll()` — one
broadcast to every player in the level, the same frame the references use —
and the reel-in paths (`unlinkHookFromPlayer()` on rod release, on moving
>33 blocks from the hook, on switching the held item away from the rod)
broadcast the tease so the line is taken down instead of just vanishing with
the entity. The cast also plays the launch sound, matching the reference
servers, which play it for every projectile spawn including the hook.

### The splash potion burst as fireworks on 1.0/1.1

The splash effect is `LevelEventPacket` evid 2002 with the potion's ARGB
color in `data` — same on every protocol. But `data` on the varint wires
(0.16, 1.0, 1.1) is a **signed zigzag varint32**, and a color like
`0xFFF4444C` stays above `2^31-1` on 64-bit PHP: the zigzag encoded the raw
64-bit value into a **five-byte varint whose fifth byte carries bits past
the 32nd** — an illegal varint32. A strict client truncates or rejects it,
the decoded channels shift, and the potion renders as a burst of
wrong-colored droplets — the reported "fireworks particle".

The reference servers never hit this because they ran 32-bit PHP, where
`(255 << 24 | rgb)` overflowed to a negative int automatically and the
zigzag emitted the proper four-byte form. `LevelEventPacket::encode()` now
wraps `data` to signed int32 before `putVarInt()` (a `pack`/`unpack`
round-trip), restoring the 32-bit semantics the wire contract always had.
The 0.14/0.15 big-endian `putInt` path is untouched (its low 32 bits were
already correct). Verified on the wire: the data varint is now 3 bytes with
no bits past the 32nd and decodes back to the exact `0xAARRGGBB` value on
0.16, 1.0 and 1.1.

### The bow and snowball launch sounds vanished on 1.0/1.1

`LaunchSound` is `LevelEventPacket` evid 1002 (`EVENT_SOUND_SHOOT`) — which
1.0/1.1 dropped from their renumbered sound table (the same removal that
took the block-place 1052 and spell 3504 sounds). Nothing plays there; the
1.0+ clients hear projectile launches through the `LevelSoundEventPacket`
wire instead.

`LaunchSound::encode()` now returns two frames, like `BlockPlaceSound`:
the legacy 1002 event restricted to the 0.14/0.15/0.16 wires, and a
`LevelSoundEventPacket` `SOUND_THROW` (38) — the snowball/egg/pearl/bottle
(and rod cast) "whoosh" — for 1.0/1.1. The bow release gets its own
`BowShootSound` with `SOUND_BOW` (20), the dedicated bow "twang", since the
two are distinct sounds on the 1.0+ enum. Every existing call site
(snowball, egg, experience bottle, splash potion, bow) now sounds on every
protocol, and the fishing cast joined them.

### Validation

* a wire-level harness ran the three flows per protocol (70/84/91/100/113):
  the potion-splash `LevelEventPacket` body decodes to the exact int32 color
  with a legal varint on every varint wire (the pre-fix bytes are shown in
  the commit for contrast); `LaunchSound` and `BowShootSound` produce the
  legacy 1002 event restricted to 0.14–0.16 and the LevelSoundEvent frame
  (sound byte 38 / 20) restricted to 1.0/1.1, each unavailable on the other
  wires; the `FISH_HOOK_POSITION` event byte-12 frame encodes identically to
  the references on all five wires;
* `php -l` on the real PHP 7.0.3 engine over every touched file
  (`LevelEventPacket`, `LaunchSound`, `BowShootSound`, `Player`), no
  failures.

## 1.1.5 — the reel line actually needs an owner, and the sound audit

Live-client feedback on 1.1.4: the reel line still did not render, on any
protocol. That falsifies the event theory recorded above — `FISH_HOOK_POSITION`
and friends are bobber *state* events (the 1.9-era client symbol dump shows
them landing on `FishingHook::handleEntityEvent`, driving the bubble/hook/tease
animations), not the line. The line is drawn by the client's
`FishHookRenderer`, and what it needs is the hook's **owner**: the renderer
walks from the bobber back to the owning player's held rod.

### The owner travels as entity metadata key 5

`DATA_OWNER_EID = 5` (type long) is defined by every reference from 0.16 on
(`src16`, `src107`, `src115`) and by nothing else — it is the fishing hook's
owner slot, the reason the key exists. No server in the lineage ever wrote it
onto the hook, which is why the whole PocketMine/Genisys family has rendered
bare bobbers since 0.14: the client spawns no bobber of its own on these wires,
so a hook that arrives without an owner has nothing to draw a line to.

`FishingHook::spawnTo()` now folds the caster's EID into the spawn metadata
per viewer:

* **0.16 / 1.0 / 1.1** — `DATA_OWNER_EID` (key 5, long) = the caster's entity
  id, exactly the slot the references name;
* **0.15** — the same key 5 plus `DATA_LEAD_HOLDER` (23): the era's only
  synced "a line runs from me to entity X" property (the 0.16 table
  generalised it into the dedicated owner key), sent as the era's best-effort;
* **0.14** — key 5 alone, best-effort (the 0.14 wire never documented the
  slot; unknown keys are ignored harmlessly by tolerant clients).

The 0.14/0.15 part is honest archaeology — no reference in the tree documents
those wires' owner mechanism — while the 0.16+ part is the reference-backed
fix. The metadata is assembled per viewer in `buildSpawnMetadata()` and never
enters the entity's broadcast `dataProperties`, so no `SetEntityDataPacket`
regime or 0.16 key-remap (23 → LEAD_HOLDER_EID 38) can pick it up wrongly.

### The sound audit for 1.0+

Sweeping every `LevelEventPacket` sound the engine can emit against the
renumbered 1.0/1.1 tables (src107/src115) turned up four dropped sounds, now
restored:

* **Explosions were silent on everything but 1.1.** `Explosion::explodeB()`
  broadcast `SOUND_EXPLODE` restricted to `[V110]`, so 0.14/0.15/0.16/1.0
  heard nothing at all when TNT or a creeper went off. `ExplodeSound` now
  splits like the other fixed sounds — legacy 3501 on 0.14/0.15,
  `SOUND_EXPLODE` (45) on the LevelSoundEvent wire from 0.16 on, the split
  the src115 reference uses — and `explodeB()` calls it for every protocol.
* **The cauldron dye-water sound was dropped.** `SpellSound` is evid 3504,
  which 1.0/1.1 re-aimed at cauldron *potion fill*; it sat on the drop list
  so dyeing water played nothing on 1.0+. The dye sound exists there as
  **3508 (`CAULDRON_ADD_DYE`)**, so `getWireEvid()` remaps 3504 → 3508 on
  the renumbered wires (0.14–0.16 keep 3504, which their tables still list).
* **Bat wing flaps, zombie infect and zombie heal had no 1.0+ leg.** The
  legacy 1015/1016/1017 events were removed from the 1.0/1.1 table, so
  `BatSound` / `ZombieInfectSound` / `ZombieHealSound` (unused by the engine
  but loadable by plugins) would have played nothing. They now split:
  legacy event on 0.14–0.16 and `SOUND_FLAP` (27) / `SOUND_DEATH_TO_ZOMBIE`
  (15) / `SOUND_REMEDY` (53) on the 1.0/1.1 LevelSoundEvent wire.

Everything else the engine emits survives the renumbering unchanged — door
1003, fizz 1004, ignite 1005, ghast 1007/1008, blaze shoot 1009, enderman
teleport 1018, anvil 1020–1022, item frames 1040–1044 (1041→1042 remap
already handled), orb pickup 1051, redstone trigger 3500, cauldron water
3506/3507, weather 3001–3004 — verified entry by entry against both
reference tables.

### Validation

* a wire-level harness decoded the spawn metadata per protocol: the hook's
  owner rides as key 5 type long decoding to the caster's eid on 0.16/1.0/1.1
  (zigzag varint, the same encoding the working DATA_FLAGS entry uses), and
  as key 5 + key 23 eight-byte longs on the 0.15/0.14 legacy wires;
* `SOUND_SPELL` encodes to wire evid 3508 on 1.0/1.1 and 3504 elsewhere, and
  `isAvailableFor()` keeps BAT_FLY/ZOMBIE_INFECT/ZOMBIE_HEAL/
  THROW_PROJECTILE/BLOCK_PLACE off the renumbered wires (their LevelSoundEvent
  legs carry them) while SPELL/EXPLODE/DOOR/TNT/ORB/BUTTON/SPLASH stay on;
* `ExplodeSound`/`BatSound`/`ZombieInfectSound`/`ZombieHealSound::encode()`
  emit exactly the two frames with the right protocol lists;
* `php -l` on the PHP 7.0.3 engine over every touched file (`FishingHook`,
  `Entity`, `Explosion`, `LevelEventPacket`, the four sound classes), no
  failures.
