# Ptcg Module

<cite>
**Referenced Files in This Document**
- [module.json](file://modules/Ptcg/module.json)
- [ptcg.php](file://modules/Ptcg/Config/ptcg.php)
- [PtcgServiceProvider.php](file://modules/Ptcg/Providers/PtcgServiceProvider.php)
- [Card.php](file://modules/Ptcg/Models/Card.php)
- [Expansion.php](file://modules/Ptcg/Models/Expansion.php)
- [Pack.php](file://modules/Ptcg/Models/Pack.php)
- [UserCard.php](file://modules/Ptcg/Models/UserCard.php)
- [UserPackStat.php](file://modules/Ptcg/Models/UserPackStat.php)
- [PackOpeningService.php](file://modules/Ptcg/Services/PackOpeningService.php)
- [PackController.php](file://modules/Ptcg/Http/Controllers/PackController.php)
- [BinderController.php](file://modules/Ptcg/Http/Controllers/BinderController.php)
- [CurrencyController.php](file://modules/Ptcg/Http/Controllers/CurrencyController.php)
- [ImportPokemonDataCommand.php](file://modules/Ptcg/Console/Commands/ImportPokemonDataCommand.php)
- [RewardTrainerWallet.php](file://app/Services/Ptcg/RewardTrainerWallet.php)
- [PackOpener.vue](file://resources/js/pages/front/ptcg/PackOpener.vue)
- [Binder.vue](file://resources/js/pages/front/ptcg/Binder.vue)
- [BoosterPackSlicer.vue](file://resources/js/components/pokemon/BoosterPackSlicer.vue)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Data Model](#data-model)
4. [Pack Opening Flow](#pack-opening-flow)
5. [Coin Economy and Daily Claim](#coin-economy-and-daily-claim)
6. [Card Catalog and Import](#card-catalog-and-import)

## Introduction
The Ptcg module is a Pokémon TCG Pocket-style collection simulation: listeners spend Reward **coins** to open booster packs, collect cards into a binder, and claim a daily coin bonus. It depends on the Reward module (`modules/Ptcg/module.json` declares `dependencies: ["Reward"]`) and is web-only (no API routes).

## Project Structure
```mermaid
graph TB
Cfg["Config<br/>ptcg.php (key: xlocal-ptcg)"]
Prov["PtcgServiceProvider"]
Pack["PackController"]
Bind["BinderController"]
Cur["CurrencyController"]
Svc["PackOpeningService"]
Import["ImportPokemonDataCommand"]
Dataset["Resources/dataset/<br/>card JSON data"]
Wallet["App\\Services\\Ptcg\\RewardTrainerWallet"]
Reward["Reward Module<br/>coins ledger"]
Prov --> Cfg
Pack --> Svc
Svc --> Wallet
Wallet --> Reward
Import --> Dataset
Cur --> Wallet
```

**Diagram sources**
- [PtcgServiceProvider.php](file://modules/Ptcg/Providers/PtcgServiceProvider.php)
- [PackOpeningService.php](file://modules/Ptcg/Services/PackOpeningService.php)
- [RewardTrainerWallet.php](file://app/Services/Ptcg/RewardTrainerWallet.php)

- Config file `modules/Ptcg/Config/ptcg.php` is merged under the **`xlocal-ptcg`** key: `prefix` (`ptcg`), `middleware` (`['web', 'auth']`), `user_model`, `daily_coins_bonus` (500), `pack_cost` (env `PTCG_PACK_COST`, default 120), `god_pack_chance` (env `PTCG_GOD_PACK_CHANCE`, default 0.0005), and `import_dataset` (module-local `Resources/dataset/`).
- Routes are registered with the configured prefix and route names `ptcg.binder`, `ptcg.packs.index`, `ptcg.packs.open`, and `ptcg.currency.claim-daily`; frontend pages are `resources/js/pages/front/ptcg/PackOpener.vue` and `Binder.vue`.
- Note the placement of the Reward bridge: `app/Services/Ptcg/RewardTrainerWallet.php` lives in the shared app shell (registered in `AppServiceProvider`), implementing the `TrainerWallet` contract over `Modules\Reward\Services\XLocalRewardCurrencyService`.

## Data Model
One migration (`modules/Ptcg/Database/Migrations/`) creates five tables:

| Table             | Purpose                                                      |
| ----------------- | ------------------------------------------------------------ |
| `expansions`      | Card expansions/sets                                         |
| `packs`           | Booster packs, each drawing from an expansion's card pool    |
| `cards`           | Individual cards with rarity tiers                          |
| `user_cards`      | A user's owned card copies (the binder)                      |
| `user_pack_stats` | Per-user pack opening statistics                             |

## Pack Opening Flow
1. `PackController` resolves the cost from `config('xlocal-ptcg.pack_cost')`.
2. `PackOpeningService` spends the coins through the wallet bridge, rolls pack contents from the expansion pool, and applies the `god_pack_chance` roll for an elevated-rarity pull.
3. Opened cards are persisted to `user_cards`; statistics go to `user_pack_stats`.
4. The frontend presents the opening animation (`BoosterPackSlicer.vue`, `CardStackOpener.vue`, `CardHolo.vue`, `CatGachaRevealDialog.vue`) and results land in `Binder.vue`.

## Coin Economy and Daily Claim
- `CurrencyController` exposes the daily claim (`ptcg.currency.claim-daily`) worth `daily_coins_bonus` (500) coins, overridable by the `xlocal_reward_ptcg_daily_claim_bonus` setting inside the wallet bridge.
- Double claims are surfaced as a 422 with the seconds until the next claim instead of a zero-coin success; concurrent claims are resolved idempotently by the Reward ledger's reference keys.
- Tests: `tests/Feature/Ptcg/RewardCurrencyServiceTest.php`, `WalletBridgeTest.php`, `DailyClaimTest.php`, and `PackOpenTest.php`.

## Card Catalog and Import
`ImportPokemonDataCommand` loads card JSON datasets from `modules/Ptcg/Resources/dataset/` into `expansions`, `packs`, and `cards`, keeping the catalog reproducible without external API calls at runtime.
