# XPet Module

<cite>
**Referenced Files in This Document**
- [module.json](file://modules/XPet/module.json)
- [xpet.php](file://modules/XPet/Config/xpet.php)
- [XPetServiceProvider.php](file://modules/XPet/Providers/XPetServiceProvider.php)
- [XPet.php](file://modules/XPet/Models/XPet.php)
- [XPetItem.php](file://modules/XPet/Models/XPetItem.php)
- [XPetService.php](file://modules/XPet/Services/XPetService.php)
- [XPetGachaService.php](file://modules/XPet/Services/XPetGachaService.php)
- [XPetGrowthService.php](file://modules/XPet/Services/XPetGrowthService.php)
- [XPetItemService.php](file://modules/XPet/Services/XPetItemService.php)
- [XPetQuestService.php](file://modules/XPet/Services/XPetQuestService.php)
- [XPetGachaController.php](file://modules/XPet/Http/Controllers/XPetGachaController.php)
- [XPetAdminController.php](file://modules/XPet/Http/Controllers/Admin/XPetAdminController.php)
- [XPet.vue](file://resources/js/components/xpet/XPet.vue)
- [XPetDock.vue](file://resources/js/components/xpet/XPetDock.vue)
- [XPetGacha.vue](file://resources/js/components/xpet/XPetGacha.vue)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Pet Lifecycle and Growth](#pet-lifecycle-and-growth)
4. [Gacha and Item Economy](#gacha-and-item-economy)
5. [Quests and Reward Integration](#quests-and-reward-integration)
6. [Admin Experience](#admin-experience)

## Introduction
XPet is a gamified virtual pet ("xPet") that lives alongside the radio player: it reacts to listening, grows through stages, and ties into the Reward coin/XP economy. The module depends on Core (menu registry) and Reward (coins/exp), registers both web and API routes, and ships its own locale namespace and admin panel.

## Project Structure
```mermaid
graph TB
Cfg["Config<br/>xpet.php"]
Prov["XPetServiceProvider"]
Pet["XPetController"]
Gacha["XPetGachaController"]
Admin["Admin/XPetAdminController<br/>Admin/XPetItemAdminController"]
Svc["XPetService"]
GSvc["XPetGachaService"]
GrSvc["XPetGrowthService"]
ISvc["XPetItemService"]
QSvc["XPetQuestService"]
Models["XPet, XPetItem<br/>tables: xpets, xpet_items"]
Reward["Reward Module<br/>coins + XP"]
Prov --> Cfg
Prov --> Pet
Prov --> Gacha
Prov --> Admin
Pet --> Svc
Gacha --> GSvc
Svc --> GrSvc
Svc --> ISvc
Svc --> QSvc
QSvc --> Reward
```

**Diagram sources**
- [XPetServiceProvider.php](file://modules/XPet/Providers/XPetServiceProvider.php)
- [XPetService.php](file://modules/XPet/Services/XPetService.php)
- [XPetQuestService.php](file://modules/XPet/Services/XPetQuestService.php)

The provider registers XPet's menu entry **inside the existing `reward` admin group at order 4** (`$menu->register('reward', [...], 4)`), so the pet management screen appears under the Reward section of the sidebar rather than as a new group. Ptcg and Profile register no menu entries.

## Pet Lifecycle and Growth
- `XPet` and `XPetItem` persist the pet and its cosmetics/items (tables `xpets`, `xpet_items`, migrated 2026-09-02).
- `XPetGrowthService` evolves pets through stages (common → uncommon → rare → epic → legendary) using `xpet.evolution_milestones`: per-stage day windows (`min_day`/`max_day`), `base_chance` with a `daily_increment` as days accumulate, and an evolution pool. A special cat starter evolution (`target_stage: common`, excluding the "Cat" skin) is also configured.
- Honor titles are unlocked by listener level (`xpet.honor_titles`: Melody Novice at level 1 through Audiophile Legend at level 20).

## Gacha and Item Economy
- `XPetGachaService` implements rarity rolls from `xpet.gacha_weights` (per-tier weight matrices where higher tiers draw mostly their own rarity, e.g. legendary pulls: 0/5/25/45/25 across common→legendary).
- Gacha pricing and refunds are configured per rarity: prices 15/45/100/200/400 coins and refunds 10/30/75/150/300 (`xpet.gacha_prices`, `xpet.gacha_refunds`).
- `XPetItemService` manages cosmetic items (wardrobe, garden, festive drops surfaced in the admin modals).

## Quests and Reward Integration
- `XPetQuestService` runs the daily listening quest: a `daily_listening_target_seconds` of 1200 (20 minutes) awards `daily_listening_reward_coins` (25) coins and `daily_listening_reward_exp` (50) XP, plus small bonuses (`daily_ontime_bonus_exp` 20, `daily_interaction_exp` 10).
- Coins and XP are credited through the Reward module's currency service; the pet's beat/BPM behavior reacts to the player (`xpet.default_bpm` 110).
- The frontend experience lives in `resources/js/components/xpet/` (`XPetDock.vue` physics dock, `XPet.vue`, `XPetGacha.vue`, `XPetGarden.vue`, `XPetShop.vue`, `XPetWardrobe.vue`, `XPetDex.vue`) with composables under `resources/js/composables/xpet/` and strings in `resources/js/locales/{en,id}/xpet.json`.

## Admin Experience
`resources/js/pages/xpet/admin/Index.vue` orchestrates tab panels under `pages/xpet/admin/tabs/` (Overview, Cosmetics, Listeners, Quests, Settings) with modals for cosmetics forms, festive drops, and a listener inspector — split per the project's tab-panel rule. Coverage: `tests/Feature/XPet/` (5 test files).
