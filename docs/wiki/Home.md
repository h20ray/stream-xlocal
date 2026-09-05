# Stream XLocal Wiki

Welcome to the in-repo documentation wiki for **Stream XLocal** — a Laravel 13 + Inertia v3 + Vue 3 modular-monolith radio streaming CMS with 7 feature modules (Banner, Core, Profile, Ptcg, Radio, Reward, XPet).

All pages live under `en/content/`, organized by area. This wiki is maintained in-repo and travels with the code.

## Start Here

- [Getting Started](en/content/Getting%20Started.md) — what the platform is, how to install and run it
- [System Architecture](en/content/System%20Architecture/System%20Architecture.md) — overall architecture, modules, and data flow
- [Module Development](en/content/Module%20Development/Module%20Development.md) — creating and evolving modules (auto-discovery via `modules/*/module.json`)
- [Deployment & Operations](en/content/Deployment%20&%20Operations.md)
- [Testing Guide](en/content/Testing%20Guide.md)
- [Troubleshooting & FAQ](en/content/Troubleshooting%20&%20FAQ.md)

## Feature Modules

| Module | Overview | Domain |
| --- | --- | --- |
| Radio | [Radio Module](en/content/Radio%20Module/Radio%20Module.md) | Stations, 6 streaming providers (Icecast, Shoutcast, AzuraCast, Revma, RadioJar, Manual), metadata/artwork, lyrics, stream proxy, Top Chart, GeoIP discovery, health monitoring |
| Reward | [Reward Module](en/content/Reward%20Module/Reward%20Module.md) | Listening sessions, points/XP/coins ledger, levels, streaks, coin wallet |
| XPet | [XPet Module](en/content/XPet%20Module/XPet%20Module.md) | Gamified pet: growth, gacha, quests, wardrobe |
| Ptcg | [Ptcg Module](en/content/Ptcg%20Module/Ptcg%20Module.md) | Pokémon TCG Pocket-style pack opening and binder, coins economy |
| Banner | [Banner Module](en/content/Banner%20Module/Banner%20Module.md) | Placement-based promotional banners, click tracking, analytics |
| Profile | [Profile Module](en/content/Profile%20Module/Profile%20Module.md) | Unified listener profile, handles, avatars, aggregation |
| Core | [Core Platform](en/content/Core%20Platform/Core%20Platform.md) | Auth (Fortify, 2FA, passkeys, Google OAuth), settings, themes, i18n, module auto-discovery |

## Reference

- **[Database Schema](en/content/Database%20Schema/Database%20Schema.md)** — full table documentation with per-module subpages
- **[API Reference](en/content/API%20Reference/API%20Reference.md)** — REST endpoints, real-time transports (SSE / Reverb WebSockets / Centrifugo)
- **[Administrative Dashboard](en/content/Administrative%20Dashboard/Administrative%20Dashboard.md)** — admin and partner dashboard features
- **[Public Interface](en/content/Public%20Interface/Public%20Interface.md)** — player, discovery, song requests, PWA
- **[knowledge/en](knowledge/en/_index.yaml)** — external reference pages (AzuraCast, Icecast/Shoutcast, lyrics APIs, Spotify/Last.fm/iTunes/Musixmatch, Tailwind v4, Vue/Inertia)

## Maintenance Notes

- Pages cite the source files they document via `file://` links in `<cite>` blocks — treat the code as the source of truth when a page disagrees with it.
- The `knowledge/` tree is static external reference material and does not track code changes.
- Generated on 2026-07-23 and refreshed in-repo September 2026 (added Reward/Profile/Ptcg/XPet coverage, radio proxy/Top Chart/GeoIP/Reverb documentation, corrected Banner schema).
