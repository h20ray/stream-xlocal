---
name: xpet-development
description: "Develop and review this project's XPet domain. Activate for the virtual pet, pet growth or evolution stages, gacha rolls, pet items/cosmetics/wardrobe, quests or daily listening rewards in XPet, the pet dock or garden UI, or changes under modules/XPet, resources/js/components/xpet, resources/js/pages/xpet, resources/js/composables/xpet, resources/js/locales/*/xpet.json, and tests/Feature/XPet."
license: MIT
metadata:
    author: project
---

# XPet Development

Use this skill for the gamified virtual pet ("xPet") that reacts to radio listening: growth stages, gacha, items, quests, and the coin/XP economy tie-in.

## Coordinate Companion Skills

- `reward-development` for the coins/XP ledger this module consumes.
- `modular-architecture` for module wiring, manifests, and menu registration.
- `laravel-best-practices`, `inertia-vue-development`, `wayfinder-development`, `i18n`, `tailwindcss-development`, `shadcn-vue-development` as applicable.

## Domain Map

| Concern | Primary location |
| --- | --- |
| Config (gacha prices/weights, rewards, evolution) | `modules/XPet/Config/xpet.php` (key `xpet`) |
| Bootstrap, menu, routes, migrations | `modules/XPet/Providers/XPetServiceProvider.php` |
| Pet orchestration | `modules/XPet/Services/XPetService.php` |
| Growth/evolution | `modules/XPet/Services/XPetGrowthService.php` |
| Gacha | `modules/XPet/Services/XPetGachaService.php`, `Http/Controllers/XPetGachaController.php` |
| Items/cosmetics | `modules/XPet/Services/XPetItemService.php` |
| Quests | `modules/XPet/Services/XPetQuestService.php` |
| Admin | `modules/XPet/Http/Controllers/Admin/`, `resources/js/pages/xpet/admin/` (tabs + modals) |
| Frontend components | `resources/js/components/xpet/` (XPetDock, XPet, XPetGacha, XPetGarden, XPetShop, XPetWardrobe, XPetDex) |
| Composables | `resources/js/composables/xpet/` |
| Locales | `resources/js/locales/{en,id}/xpet.json` |
| Tests | `tests/Feature/XPet/` |

## Rules

- Depends on Core (MenuRegistry) and Reward. XPet registers its admin entry **inside the existing `reward` menu group at order 4** (`$menu->register('reward', [...], 4)`) — do not create a new menu group without deliberate design work.
- Configures web AND `api/v1` routes; keep both in sync when adding endpoints.
- Rewards flow only through the Reward currency service (`xpet.daily_listening_reward_coins` 25, `daily_listening_reward_exp` 50, `daily_ontime_bonus_exp` 20, `daily_interaction_exp` 10, target `daily_listening_target_seconds` 1200). Never write coins/XP to Reward tables directly.
- Gacha rarity comes from `xpet.gacha_weights` (per-tier matrices); prices/refunds from `gacha_prices`/`gacha_refunds`. Evolution uses `evolution_milestones` (day windows, `base_chance` + `daily_increment`, stage pools; special cat-starter rule excludes the "Cat" skin). Honor titles map listener level thresholds (`xpet.honor_titles`).
- Admin pages follow the tab-panel rule: `pages/xpet/admin/tabs/` sub-components, modals under `admin/modals/`, parent as orchestrator.
- Pet tables: `xpets` (one per user, unique `user_id`) and `xpet_items` (catalog with rarity, `price_coins`, `stock` where `-1` = infinite).
- i18n: all strings via `xpet.*` keys in both locales; run `node resources/js/build/audit-translations.js` (expect 0 missing).
- Tests: extend `tests/Feature/XPet/`; cover gacha odds boundaries, duplicate-refund behavior, quest claim idempotency, and reward-service failures (e.g. insufficient coins).
