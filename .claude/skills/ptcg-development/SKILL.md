---
name: ptcg-development
description: "Develop and review this project's Ptcg domain. Activate for the Pokémon TCG pack opening, binder, card/expansion/pack catalog, daily coin claim, god-pack odds, pack opening animations, or changes under modules/Ptcg, app/Services/Ptcg, resources/js/pages/front/ptcg, resources/js/components/pokemon, resources/js/locales/*/ptcg.json, and tests/Feature/Ptcg."
license: MIT
metadata:
    author: project
---

# Ptcg Development

Use this skill for the Pokémon TCG Pocket-style collection simulation: listeners spend Reward coins to open booster packs and collect cards into a binder.

## Coordinate Companion Skills

- `reward-development` for the coins ledger and wallet bridge.
- `laravel-best-practices`, `inertia-vue-development`, `wayfinder-development`, `i18n`, `tailwindcss-development`, `shadcn-vue-development` as applicable.

## Domain Map

| Concern | Primary location |
| --- | --- |
| Config (`prefix`, `pack_cost`, `god_pack_chance`, `daily_coins_bonus`, dataset path) | `modules/Ptcg/Config/ptcg.php` — merged under key **`xlocal-ptcg`** |
| Provider, routes | `modules/Ptcg/Providers/PtcgServiceProvider.php`, `modules/Ptcg/Routes/web.php` |
| Controllers | `PackController.php`, `BinderController.php`, `CurrencyController.php` |
| Pack opening | `modules/Ptcg/Services/PackOpeningService.php` |
| Card catalog import | `modules/Ptcg/Console/Commands/ImportPokemonDataCommand.php` + `modules/Ptcg/Resources/dataset/` |
| Coin bridge | `app/Services/Ptcg/RewardTrainerWallet.php` (app shell; registered in `AppServiceProvider`) |
| Frontend pages | `resources/js/pages/front/ptcg/PackOpener.vue`, `Binder.vue` |
| Opening animations | `resources/js/components/pokemon/` (BoosterPackSlicer, CardStackOpener, CardHolo), `components/ptcg/` |
| Locales | `resources/js/locales/{en,id}/ptcg.json` |
| Tests | `tests/Feature/Ptcg/` (RewardCurrencyServiceTest, WalletBridgeTest, DailyClaimTest, PackOpenTest) |

## Rules

- Module depends on Reward (`module.json` `dependencies: ["Reward"]`); web-only routes under the `ptcg` prefix with `['web', 'auth']` middleware. Route names: `ptcg.binder`, `ptcg.packs.index`, `ptcg.packs.open`, `ptcg.currency.claim-daily`.
- Pack cost always resolves via `config('xlocal-ptcg.pack_cost')` (default 120); god-pack roll via `xlocal-ptcg.god_pack_chance` (default 0.0005). Never hardcode costs or odds in controllers or Vue.
- Coins move only through the `TrainerWallet` bridge → `XLocalRewardCurrencyService`. The bridge honors the `xlocal_reward_ptcg_daily_claim_bonus` setting for daily claims and surfaces double claims as 422 with `seconds_until_claim` — preserve that contract.
- Card/expansion/pack tables use string PKs sourced from the dataset (`cards.set_code` FK → `expansions.id`); user collections are `user_cards` (unique `(user_id, card_id)`, `quantity`) and `user_pack_stats` (`packs_opened_count`).
- Re-imports run through `ImportPokemonDataCommand` against `Resources/dataset/` JSON — do not add runtime external API calls for the catalog.
- Object URLs in the opening animations must be revoked before replacement and on unmount; keep heavy animation components split rather than growing them (several already exceed the 500-line ceiling).
- i18n: all strings via `ptcg.*` keys in both locales; audit gate must report 0 missing.
