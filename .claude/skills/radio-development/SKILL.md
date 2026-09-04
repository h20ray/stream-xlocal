---
name: radio-development
description: "Develop and review this project's radio CMS and streaming domain. Activate for station CRUD, provider integrations (AzuraCast, Icecast, Shoutcast, Revma, RadioJar, or manual), discovery, metadata, stream proxying, listeners, health monitoring, lyrics, artwork, song requests, analytics, imports, sanitization, harvesting, radio plugins, or files under modules/Radio, resources/js/pages/radio, resources/js/locales/*/radio, and tests/Feature/Radio."
---

# Radio Development

Use this skill for changes to the repository's Radio module and its Vue administration or public playback experiences.

## Coordinate Other Skills

Activate the relevant companion skills rather than duplicating their rules:

- `laravel-best-practices` for all PHP and Laravel work.
- `inertia-vue-development` for Vue/Inertia pages and forms.
- `wayfinder-development` whenever frontend code calls a backend route.
- `i18n` whenever user-visible text is added or changed.
- `tailwindcss-development` for component styling and layouts.

## Domain Map

Inspect the affected area before editing:

| Concern                                      | Primary location                                                                                                         |
| -------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| Module bootstrap, bindings, gates, menus     | `modules/Radio/Providers/RadioServiceProvider.php`                                                                       |
| Provider abstraction and drivers             | `modules/Radio/Contracts/ProviderContract.php`, `modules/Radio/Services/ProviderManager.php`, `modules/Radio/Providers/` |
| Station use cases                            | `modules/Radio/Actions/`, `modules/Radio/Services/StationService.php`                                                    |
| Admin HTTP layer                             | `modules/Radio/Http/Controllers/Admin/`, `modules/Radio/Http/Requests/Admin/`                                            |
| Public HTTP layer                            | `modules/Radio/Http/Controllers/Front/`, `modules/Radio/Http/Controllers/PublicApiController.php`                        |
| Web and API routes                           | `modules/Radio/Routes/`                                                                                                  |
| Metadata, artwork, lyrics, health, analytics | `modules/Radio/Services/`, `modules/Radio/Jobs/`, `modules/Radio/Console/`                                               |
| Persistence                                  | `modules/Radio/Models/`, `modules/Radio/Database/Migrations/`                                                            |
| Radio Vue UI                                 | `resources/js/pages/radio/`                                                                                              |
| Radio translations                           | `resources/js/locales/en/radio/`, `resources/js/locales/id/radio/`                                                       |
| Feature coverage                             | `tests/Feature/Radio/`                                                                                                   |

Read sibling implementations and their tests before introducing a new pattern.

## Architecture Rules

- Keep radio backend code in the `Modules\Radio` namespace and under `modules/Radio`; do not move domain behavior into the base `app/` tree.
- Keep controllers focused on HTTP concerns. Put discrete use cases in `Actions`, reusable domain behavior in `Services`, transport data in typed `DTO` classes, and integration boundaries in `Contracts`.
- Preserve the established station mutation flow: Form Request validation, focused controller, action/service, model persistence, then the appropriate domain event.
- **Radio Networks & Syndicates**: Stations can be grouped under `RadioNetwork` (`radio_networks` table). A network can designate a flagship station (`is_network_parent = true`). Sibling network stations are eagerly loaded and resolved in `BuildStationProfileAction`, ordering flagship parent stations first. Use `StationNetworkController` under `admin.radio.networks.*` for network management.
- Emit the existing station and metadata events when their corresponding state changes. Check `modules/Radio/Events/` before creating a new event.
- Use focused controllers such as category, lyrics, monitoring, analytics, discovery, or import/export controllers. Do not expand a controller across multiple radio domains.
- Keep module migrations in `modules/Radio/Database/Migrations` and radio tables prefixed with `radio_` unless an established table intentionally differs.
- Use named routes. Preserve the route ordering constraints documented in `RadioServiceProvider` and `modules/Radio/Routes/`; broad country/slug and filename catch-all routes must not shadow specific endpoints.
- Public mutation and proxy endpoints must retain appropriate throttling. Do not weaken authentication, `radio-manager` middleware, gates, or per-station authorization.

## Station Providers

When adding or changing a provider:

1. Implement every method in `ProviderContract` and return the existing `DiscoveryResult`, `MetadataInfo`, `HealthInfo`, and `ListenersInfo` DTOs.
2. Add the driver under `modules/Radio/Providers/{ProviderName}/` and register its factory method in `ProviderManager`.
3. Add the provider value to station request validation and every frontend provider option that uses the allow-list.
4. Normalize URLs and identifiers consistently. Treat remote payloads as untrusted and guard malformed or missing fields.
5. Set finite connect and request timeouts. Use Laravel's HTTP client so tests can use `Http::fake()` and `Http::assertSent()`.
6. Degrade safely when remote metadata is unavailable. Do not let a provider outage break station pages or monitoring batches.
7. Cache high-frequency metadata calls using provider-specific keys and a bounded TTL where appropriate.
8. Never perform live network calls in tests. Cover discovery, validation, metadata parsing, listeners, health, malformed payloads, and upstream failures with fakes.

## Metadata and Streaming Invariants

- Preserve content classification: advertisements, sweepers, and cue codes belong in song history but must not create canonical music tracks or variants.
- Route metadata changes through the existing metadata pipeline so sanitization, classification, artwork resolution, canonical tracks, variants, history, analytics, and events remain consistent.
- Avoid duplicate history or analytics records when the current track has not changed; inspect the existing cache and deduplication behavior first.
- Treat artist/title strings as external input. Normalize encoding and whitespace before classification or persistence, while preserving intentional display data.
- Do not expose unrestricted server-side fetching. Audit each stream, artwork, lyrics, provider, and proxy path independently; do not assume sibling code already provides SSRF protection. Require reviewed HTTP(S) schemes and ports, resolve and reject loopback/private/link-local/reserved destinations, revalidate or disable redirects, enforce connect/request timeouts and response-size/content-type limits, and add tests proving blocked targets never receive a request.
- Keep SSE and long-lived streaming responses free from accidental buffering or eager full-body reads.
- Preserve station capability flags (`supports_metadata`, `supports_history`, `supports_listeners`, `supports_artwork`, and `supports_requests`) and use them instead of assuming every provider supports every feature.

## Requests and Multipart Forms

- Use dedicated Form Requests for station writes.
- Normalize top-level and nested string booleans in `prepareForValidation()` before applying Laravel's `boolean` rule because station forms may submit multipart data.
- Keep provider, status, visibility, codec, metadata method, upload, coordinate, and promotion constraints aligned between create, update, and quick-edit requests.
- When adding a station setting, update validation, normalization, model/service persistence, Vue form defaults and types, and tests together.

## Vue Radio UI

- Keep `resources/js/pages/radio/Edit.vue` and wizard/page parents as lightweight orchestrators.
- Put each station edit tab in `resources/js/pages/radio/edit/tabs/` and each creation step in `resources/js/pages/radio/create/steps/`.
- Further split complex tab sections into feature-local subcomponents rather than allowing files to become monolithic.
- Reuse radio components and shared shadcn components before creating new ones.
- Bind checkbox state with `v-model:checked` and a reactive `:key` as required by this project.
- Revoke each `URL.createObjectURL()` used for station image/import previews before replacement and on reset/removal and component unmount.
- Use generated Wayfinder route/controller functions rather than hardcoded admin or API URLs.
- Put all radio UI strings in the matching `radio` locale domain for both English and Indonesian.

## Testing and Validation

Every behavior change requires a focused PHPUnit test. Prefer an existing test file in `tests/Feature/Radio`; create a new PHPUnit feature test only when no existing file owns the behavior.

Use the relevant fakes:

- `Http::fake()` for providers, artwork, lyrics, discovery, and health checks.
- `Storage::fake('public')` for station images, imports, exports, and lyric files.
- `Event::fake()` when asserting radio domain events.
- Factories when available; otherwise follow nearby radio test setup.

Cover the happy path, malformed or unavailable upstream services, authorization or validation failures, and domain-specific edge cases.

Run the narrowest relevant checks first:

```bash
rtk php artisan test --compact tests/Feature/Radio/StationManagementTest.php
```

Replace `StationManagementTest.php` with the concrete existing test file that owns the change when it differs.

If PHP changed, format it:

```bash
rtk vendor/bin/pint --dirty --format agent
```

If Vue or translations changed, also run non-mutating lint and the focused frontend test:

```bash
rtk npm run types:check
rtk npm run lint:check
rtk npm run test:frontend -- resources/js/pages/radio/edit/tabs/metadata/__tests__/MetadataStreamConfig.test.ts
rtk node resources/js/build/audit-translations.js
```

Use the concrete test file that owns the changed component or composable; run `rtk npm run test:frontend` when the change crosses multiple radio frontend integrations.

- Do not claim provider compatibility from a live manual request; rely on deterministic tests and documented upstream contracts.

## Station Cataloging, Copywriting & SEO Metadata Invariants

When crawling, compiling, or generating station import datasets (e.g. for Jakarta, Semarang, Bandung, Surabaya, etc.):

1. **Target Audience & Tone (Listener-Centric, Never Bureaucratic)**:
    - Copywriting MUST be written for actual **xLocal listeners**, not tax or regulatory officers.
    - **STRICT PROHIBITION**: Never include PT legal entities (`PT Radio ...`), call signs (`PM2...`), building/office addresses, or bureaucratic licensing text in station descriptions.

2. **Distinct `description` vs `seo_description` (Hard Separation)**:
    - **`seo_description`**: 140–160 characters optimized for CTR, keyword density (`live streaming`, `[Nama Radio] [Frekuensi] [Kota]`, `online 24 jam`), and social media preview cards (WhatsApp, Twitter/X, Telegram). Branded with `xLocal`.
    - **`description`**: 2–3 informative, rich, and well-crafted descriptive paragraphs (profile format, not casual blog reviews or dry dictionaries).
        - Detail music format & playlist character (Top 40 hits, dangdut koplo, pop Indonesia, 90s nostalgia, smooth jazz, kajian dakwah, dll.).
        - Atmosphere/vibes & show concepts (energizing morning show, weekly top 40 chart, request session, citizen journalism).
        - Official listener nicknames (_Kawula Muda, Sobat Muda, Sobat Delta, Kawan Suara Surabaya, Teman Hot, Insan Muda Ardan, Baraya Cakra, dll._).
        - Contextual listening scenarios (commuting, office work, relaxing, spiritual reflection).

3. **Anti-Templatic Copywriting & Contextual CTA Guidelines**:
    - **Varied Entry Points**: Never start all descriptions with the same formula (e.g. `[Nama Radio] adalah stasiun radio...`). Vary openings across playlist character, city information role, broadcast tempo, or community roots.
    - **Genre-Specific Vocabulary**: Use authentic, tailored terminology suited to each genre (e.g., rhythmic folk-energy for Dangdut, analytical pacing for News/Talk, student dynamic for Campus, relaxing soundscape for Jazz).
    - **Mandatory Contextual CTA (Call-to-Action)**: Every station description MUST conclude with an organic, contextual closing sentence inviting users to stream on **`xLocal`**.
        - NEVER use a single copy-pasted CTA sentence across all stations.
        - Tailor the CTA to the station's core identity (e.g., _"Ikuti ulasan berita terpercaya dan dialog inspiratif [Radio] di xLocal"_, _"Putar dan rasakan kehangatan musik dangdut rakyat [Radio] di xLocal"_, _"Nikmati alunan smooth jazz berkelas bersama [Radio] di xLocal"_).

4. **Anti-Hallucination & Evergreen Rules**:
    - **NEVER use transient presenter/announcer names** (e.g. past announcers like Desta Gina, host names that frequently rotate) as they expire quickly. Focus on timeless show concepts (_Morning Show_, _Top 40 Chart_, _Night Shift_).
    - Cross-check station identities and slogans against verified sources (Radio Garden place API, official station websites, PRSSNI).

5. **12 Standardized Categories**:
    - Normalize every station into one of 12 standard categories: `Pop & Hits`, `Berita & Informasi`, `Dangdut & Tradisional`, `Religi & Dakwah`, `Rohani Kristen & Katolik`, `Bisnis & Finansial`, `Nostalgia & Tembang Kenangan`, `Rock & Alternatif`, `Jazz & Chillout`, `Dance & Electronic`, `Asian Music & Budaya`, `Komunitas & Kampus`.
    - Preserve niche keywords (e.g. _koplo_, _betawi_, _lenong_, _murottal_, _top 40_, _j-pop_, _campus_, _ihsg_) in `tags_list`.

6. **Brand & Status Invariants**:
    - **Brand Copy Casing**: Brand name casing in copy and UI strings MUST be strictly **`xLocal`** (lowercase `x`, capital `L`).
    - **Component & Code Naming Authenticity**: Core shared frontend domain components, player composables, and module services MUST use the **`XLocal`** brand prefix in PascalCase (e.g. `XLocalStationCard.vue`, `XLocalRadioPlayer.vue`, `useXLocalPlayer.ts`, `XLocalListeningRewardService.php`, `XLocalRewardSettings.php`). Do not use generic names like `StationCard.vue` or `RadioPlayer.vue` for shared top-level components.
    - **Standard import status**: `"status": "published"`, `"visibility": "public"`.

7. **Station Title (`name`) & Frequency Field Invariants**:
    - **Clean Station Name**: The `name` field MUST NOT contain frequency numbers (e.g. use `Gajahmada FM`, `Radio Imelda FM`, `X Channel FM`, `Ardan FM`, `Prambors FM` instead of `Gajahmada FM 102.4`, `X Channel FM 102.3`).
    - **Terrestrial Frequency Priority**: When a station has both a terrestrial frequency and online streaming (e.g. `95.6 FM & Streaming`, `1062 AM & Streaming`), **always prioritize the terrestrial broadcast frequency** (`95.6 FM`, `1062 AM`).
    - **Online / Digital Fallback**: Only designate `"Streaming Online"` or `"Digital Streaming"` for pure web/digital stations without any terrestrial AM/FM frequency.

8. **Radio Garden Authoritative Stream & Identifier Source (Competitor URL Prohibition)**:
    - Radio Garden (`https://radio.garden/api/ara/content/page/{placeId}/channels`) is the primary discovery source for live station channels and identifiers across all city catalogs.
    - **Competitor URL Prohibition**: `radio.garden` is a direct competitor directory. We must NEVER expose competitor URLs to users or frontend player widgets.
        - `stream_url`: MUST ALWAYS resolve the HTTP 302/307 redirect from `https://radio.garden/api/ara/content/listen/{channelId}/channel.mp3` to extract and store the **REAL, native direct audio stream URL** (e.g. Icecast, Shoutcast, AudioPump, Zeno Media, Klikhost, Siar.us, Arenastreaming server endpoint). NEVER leave the Radio Garden redirect masking URL in `stream_url`.
        - `website`: MUST NEVER point to `https://radio.garden/listen/...` or any `radio.garden` link. Only use official station websites, official social media pages, or `null` if none exists.
        - `station_identifier`: Store the Radio Garden channel ID (e.g. `6x39dbiY`, `wB3ff7yI`, `ReG0gBdN`, `YZKTp_Qw`) for internal deduplication and track metadata synchronization.
        - `settings_json.radio_garden_id`: Store the Radio Garden channel ID as an internal setting.
        - `settings_json.direct_stream_url`: Store the verified native direct stream URL.

9. **Mandatory Province in Collections Mapping (`collections`)**:
    - Every cataloged station MUST include **at least one valid province collection slug** in its `collections` array matching its geographical location (e.g. `jawa-tengah` for Semarang/Solo/Jepara, `jawa-timur` for Surabaya/Malang, `jawa-barat` for Bandung, `jakarta` for DKI Jakarta, `daerah-istimewa-yogyakarta` for Jogja, `bali` for Denpasar, `sumatera-utara` for Medan, `sulawesi-selatan` for Makassar).
    - Standard baseline array format: `["<city>-popular", "indonesia-live", "<province-slug>"]` (e.g. `["semarang-popular", "indonesia-live", "jawa-tengah"]`, `["malang-popular", "indonesia-live", "jawa-timur"]`, `["denpasar-popular", "indonesia-live", "bali"]`).
    - Ensures all imported stations are automatically bound to their respective province in the `radio_collections` taxonomy for regional filtering and discovery across the frontend and API.
