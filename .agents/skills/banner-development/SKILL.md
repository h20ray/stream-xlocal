---
name: banner-development
description: "Develop and review this project's Banner promotion domain. Activate for banner CRUD, image uploads or external images, home/discover placements, activation and scheduling, drag-and-drop ordering, public banner delivery, click tracking and analytics, banner settings, Banner admin Vue pages, or changes under modules/Banner, resources/js/pages/banner, resources/js/locales/*/banner.json, and tests/Feature/Banner."
---

# Banner Development

Use this skill for the repository's promotional Banner module, its administration pages, public API, slider settings, and click analytics.

## Coordinate Companion Skills

Activate relevant companion skills instead of duplicating their general guidance:

- `modular-architecture` for module manifests, providers, routes, migrations, menus, or boundaries.
- `laravel-best-practices` for every PHP or Laravel change.
- `inertia-vue-development` for Banner pages, forms, dialogs, and navigation.
- `wayfinder-development` whenever frontend code calls Banner backend routes.
- `i18n` whenever user-visible or accessibility text changes.
- `shadcn-vue-development` for dialogs, forms, checkboxes, cards, and shared UI primitives.
- `tailwindcss-development` for Banner layouts, responsive behavior, and styling.

## Domain Map

Inspect the affected files and nearby tests before editing:

| Concern                            | Primary location                                                                   |
| ---------------------------------- | ---------------------------------------------------------------------------------- |
| Manifest and module registration   | `modules/Banner/module.json`, `modules/Banner/Providers/BannerServiceProvider.php` |
| Defaults and delivery cache TTL    | `modules/Banner/Config/banner.php`                                                 |
| Admin CRUD and ordering            | `modules/Banner/Http/Controllers/Admin/BannerController.php`                       |
| Settings and analytics             | `modules/Banner/Http/Controllers/Admin/BannerSettingsController.php`               |
| Public delivery and click tracking | `modules/Banner/Http/Controllers/Front/BannerController.php`                       |
| Public response shape              | `modules/Banner/Http/Resources/BannerResource.php`                                 |
| Live/scheduled/placement queries   | `modules/Banner/Models/Banner.php`                                                 |
| Click records                      | `modules/Banner/Models/BannerClickLog.php`                                         |
| Schema                             | `modules/Banner/Database/Migrations/`                                              |
| Admin routes and public API        | `modules/Banner/Routes/web.php`, `modules/Banner/Routes/api.php`                   |
| Admin Vue pages                    | `resources/js/pages/banner/`                                                       |
| Public slider composition          | Search `resources/js` for `BannerSlider` and Banner API consumers                  |
| Frontend translations              | `resources/js/locales/en/banner.json`, `resources/js/locales/id/banner.json`       |
| Backend PHP translations           | `__('banner.*')` keys are used by controllers but `lang/{en,id}/banner.php` do NOT exist yet — these strings are currently untranslated; add both files when touching banner backend text |
| Feature coverage                   | `tests/Feature/Banner/BannerTest.php`                                              |

Keep Banner backend behavior in the `Modules\Banner` namespace and UI compositions in the Banner feature folders.

## Module and Authorization Invariants

- `CoreServiceProvider` discovers `modules/Banner/module.json`; do not register `BannerServiceProvider` separately in application bootstrap.
- The provider merges `banner` config, loads module migrations and routes, defines Banner gates, and registers translated menu entries through `MenuRegistry`.
- Admin routes remain behind `web`, `auth`, `verified`, and `staff`; controllers also authorize `banner.manage` as defense in depth.
- Editors, Admins, and SuperAdmins currently have `banner.view` and `banner.manage`. Do not broaden roles or expose administration without an explicit authorization change and tests.
- Public routes remain rate-limited and use stable `api.banner.*` names under `/api/v1`.
- Keep controllers focused. If CRUD, analytics, upload, or delivery behavior grows substantially, extract focused Requests, Actions, or Services rather than expanding a multi-purpose controller.

## Banner Lifecycle

- A Banner's `placement` is an array currently limited to `home` and `discover`; update validation, scopes, frontend options, public consumers, cache keys, translations, and tests together when adding a placement.
- A banner is publicly live only when `is_active` is true, `starts_at` is null or not in the future, and `ends_at` is null or strictly later than now.
- Keep `scopeActive()` and `isLive()` semantically aligned. Test exact start/end boundaries whenever changing scheduling semantics.
- Preserve the maximum banner count from `banner.max_banners`. Enforce the limit server-side even though the admin UI disables creation at the limit.
- Preserve deterministic delivery order by `sort_order`, then `id`.
- New banners append after the current maximum sort order. Reordering accepts existing banner IDs and non-negative integer positions.
- If ordering updates become more complex, make them transactional and validate duplicates or omissions explicitly.

## Public Delivery and Cache Invalidation

- The public index accepts only known placement keys and returns an empty `data` collection for unknown placements.
- Deliver only `Banner::active()->forPage($page)` records through `BannerResource`; do not expose admin labels, counters, scheduling internals, or click-log data accidentally.
- Preserve the public resource shape unless PHP, TypeScript consumers, and tests are updated together.
- Public lists are cached by placement as `banners.<placement>` using `banner.cache_ttl`.
- Any mutation that can change a public result or order must invalidate every affected placement cache: create, update, delete, active toggle, reorder, schedule, image, or placement changes.
- When introducing dynamic placements, replace hardcoded invalidation safely so no placement retains stale content.
- Do not cache click mutations or personalized analytics responses.

## Images and Links

- Banner creation requires either an uploaded image or an image value. Uploads use the `public` disk under `banners/` and accept the established JPEG, PNG, WebP, and GIF MIME allow-list up to 5 MB.
- Keep the browser `accept` list and server validation aligned.
- Forms containing an image use multipart data. Normalize every submitted string boolean before Laravel's `boolean` rules run. Use `prepareForValidation()` in a Form Request; if validation remains inline, merge `$request->boolean('field_name')` before calling `$request->validate()`. Do not validate multipart `"true"`/`"false"` strings first.
- The model stores local relative paths and resolves them through `asset('storage/...')`; absolute HTTP(S) URLs pass through unchanged.
- Use `getRawOriginal('image_url')` when deciding whether storage cleanup is needed. Never pass an accessor-expanded public URL directly to disk deletion.
- Delete replaced local images as well as images belonging to deleted banners, while never attempting to delete external URLs. Preserve legacy full-storage-URL handling until data is migrated.
- Validate click-through URLs and constrain `link_target` to `_self` or `_blank`. Public components opening `_blank` links must use safe rel attributes such as `noopener noreferrer`.
- Treat banner titles as admin labels and `alt_text` as public accessibility content. Public images need meaningful fallback behavior when alt text is absent; preview and control labels must be translated.
- Revoke replaced `URL.createObjectURL()` previews on replacement, dialog reset, and unmount.

## Click Tracking and Analytics

- A click may be recorded only for a currently active/scheduled-live Banner. Inactive, expired, future, or missing banners must not create logs or increment counters.
- Normalize the reported page to the placement allow-list; unknown values currently fall back to `home`.
- Keep click-log insertion and the denormalized `click_count` consistent. If stronger consistency is required, update them in one transaction and add failure-path tests.
- Click logs currently store page, IP, user agent, referer, and timestamp. Treat these as potentially personal data: do not expose raw values in public or admin props, logs, exports, or telemetry without an explicit requirement and privacy review.
- Analytics timeframes are `24h`, `7d`, `30d`, and `90d`, with `30d` as fallback. Validate or normalize new filters rather than interpolating request values into queries.
- Keep optional banner filtering aligned across total clicks, daily trend, page breakdown, and per-banner/page breakdown.
- Avoid N+1 queries in analytics and preserve deleted-banner fallback behavior where click history can outlive display context.
- Test aggregate counts and filters when modifying analytics; page-render tests alone do not prove query correctness.

## Settings and Vue UI

- Config supplies defaults for maximum banners, autoplay interval, transition, and cache TTL. Runtime display settings are stored in `Setting` as strings.
- Keep these runtime fields aligned across controller props, validation, persistence, frontend form types, and consumers: autoplay interval, transition, enabled state, indicators, and arrows.
- Autoplay stays between 1000 and 30000 milliseconds and transition is limited to `fade` or `slide` unless the full display implementation is extended.
- Banner Vue forms use generated Wayfinder routes and force `FormData` for image uploads; do not replace these with hardcoded URLs.
- Preserve the feature decomposition in `resources/js/pages/banner/components/` for form dialogs, list items, and PDF reporting. Split new complex behavior into Banner-local components or composables.
- Use the project Checkbox's `v-model:checked`/`:checked` contract with a reactive `:key`.
- Administrative pages use the established left-aligned `space-y-6 p-6`, Card-based layout, and top-right primary actions.
- Put every frontend heading, label, placeholder, alt text, dialog description, filter, status, and accessible name in both Banner JSON locale files.
- PHP `__()` does not load the frontend JSON namespace files. Backend controllers (e.g. `BannerController`, `BannerSettingsController`) currently use `__('banner.*')` keys while `lang/en/banner.php` and `lang/id/banner.php` do not exist — those messages fall back to the raw keys. If you touch banner backend text, create both PHP files with the used keys rather than assuming the Vue translations are available server-side.

## Testing and Validation

Every behavior change requires focused PHPUnit coverage. Extend `tests/Feature/Banner/BannerTest.php` while it remains cohesive; split dedicated test classes when analytics, uploads, delivery, or authorization needs substantial independent coverage.

Use:

- `RefreshDatabase` for Banner schema and query behavior.
- `User::factory()` with explicit `UserRole` values for access tests.
- `Storage::fake('public')` and `UploadedFile::fake()->image()` for upload, replace, and deletion behavior.
- Time control rather than sleeping for schedule boundaries.
- Cache assertions or repeated requests when changing invalidation behavior.

Cover authorization, validation, maximum count, upload and external-image paths, scheduling boundaries, placements, deterministic order, cache invalidation, public resource shape, click eligibility, counter/log consistency, settings, and analytics filters as applicable.

Run the narrowest tests first:

```bash
rtk php artisan test --compact tests/Feature/Banner/BannerTest.php
```

If PHP changed:

```bash
rtk vendor/bin/pint --dirty --format agent
```

If Vue or TypeScript changed, run non-mutating checks and the focused frontend test when one owns the behavior:

```bash
rtk npm run types:check
rtk npm run lint:check
```

Then run `rtk npm run test:frontend` with the concrete co-located Banner test path that owns the change; if no frontend test exists for the changed behavior, add one and run it with its concrete path before relying on the full suite.

If Banner UI or locale files changed:

```bash
rtk node resources/js/build/audit-translations.js
```
