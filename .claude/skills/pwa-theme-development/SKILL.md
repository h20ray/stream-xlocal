---
name: pwa-theme-development
description: "Develop and review this project's PWA and theme behavior. Activate for PWA manifests, install prompts, service workers, offline behavior, icons or icon uploads, PWA settings, theme palettes, CSS variables, Tailwind color tokens, dark mode, appearance preferences, or changes to app/Services/Pwa, app/Services/ThemeService.php, PWA/theme controllers or routes, resources/js/pages/admin/settings/Pwa.vue, resources/js/pages/admin/settings/Theme.vue, resources/css/app.css, public/sw.js, and related locales or tests."
---

# PWA and Theme Development

Use this skill for the global PWA, station-specific premium PWA, global color palette, border radius, and light/dark/system appearance paths.

## Coordinate Other Skills

Activate companion skills instead of duplicating their complete guidance:

- `laravel-best-practices` for controllers, requests, services, storage, validation, middleware, and PHPUnit changes.
- `inertia-vue-development` for the admin settings pages, forms, shared props, and frontend PWA synchronization.
- `wayfinder-development` whenever Vue submits to or links to Laravel routes; do not hardcode backend URLs.
- `i18n` whenever user-visible Vue, Blade, flash, offline, install, or preview text changes.
- `tailwindcss-development` for CSS tokens, utilities, responsive layout, dark variants, or visual styling.
- `shadcn-vue-development` when changing Cards, Buttons, Selects, Checkboxes, Inputs, or other UI primitives.
- `radio-development` for station-specific manifests, premium eligibility, station branding, station icon storage, aliases, or radio page PWA props.

Before changing framework behavior, use the project's version-aware documentation search as required by `AGENTS.md`.

## Implementation Map

Inspect the affected path and its tests before editing:

| Concern                                  | Primary locations                                                                                                            |
| ---------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| Global/station manifest generation       | `app/Http/Controllers/Pwa/PwaManifestController.php`                                                                         |
| Public facade and icon endpoints         | `app/Http/Controllers/PwaController.php`, `app/Http/Controllers/Pwa/PwaIconController.php`                                   |
| Icon resizing and maskable rendering     | `app/Services/Pwa/IconGeneratorService.php`                                                                                  |
| Admin PWA persistence and uploads        | `app/Http/Controllers/Admin/PwaSettingsController.php`                                                                       |
| Admin global theme persistence           | `app/Http/Controllers/Admin/ThemeSettingsController.php`                                                                     |
| Server-side theme compiler               | `app/Services/ThemeService.php`                                                                                              |
| Client palette data and live compiler    | `resources/js/lib/themes-data.ts`, `resources/js/composables/useTheme.ts`                                                    |
| Appearance preference                    | `app/Http/Middleware/HandleAppearance.php`, `resources/js/composables/useAppearance.ts`                                      |
| Initial document head and no-flash theme | `resources/views/app.blade.php`, `app/Providers/AppServiceProvider.php`                                                      |
| Shared Inertia PWA/theme props           | `app/Http/Middleware/HandleInertiaRequests.php`                                                                              |
| Runtime station/global PWA head sync     | `resources/js/composables/usePwaInstall.ts`, `resources/js/layouts/FrontLayout.vue`                                          |
| Admin pages                              | `resources/js/pages/admin/settings/Pwa.vue`, `resources/js/pages/admin/settings/Theme.vue`                                   |
| Tailwind v4 token bridge and defaults    | `resources/css/app.css`                                                                                                      |
| Andoru design system (M3 expressive)     | `resources/css/andoru-text-effects.css` (imported by `app.css`), `resources/js/lib/andoruColorSystem.ts`, `resources/js/lib/andoruTextFxCatalog.ts`, `resources/js/lib/andoruM3/`, `resources/js/lib/colorPalette.ts` |
| Player-specific theming                  | `resources/js/composables/usePlayerTheme.ts` (consumed by `resources/js/layouts/front/XLocalRadioPlayer.vue`)                 |
| Service worker and offline document      | `public/sw.js`, `resources/views/offline.blade.php`                                                                           |
| Routes                                   | `routes/admin.php`, `routes/web.php`                                                                                         |
| Translations                             | `resources/js/locales/en/settings.json`, `resources/js/locales/id/settings.json`, PHP `lang` files used by Blade/controllers |
| Focused feature coverage                 | `tests/Feature/PwaTest.php`, `tests/Feature/Settings/ThemeSettingsTest.php`                                                  |

There are currently no dedicated PWA or theme Form Requests: both admin controllers validate inline. Follow the existing scope unless the task explicitly calls for extracting requests; if extracting one, preserve every rule and add multipart boolean normalization where needed.

## PWA Manifest Invariants

- Keep public route names stable: `pwa.manifest`, `pwa.icon`, `pwa.maskable-icon`, `pwa.station-icon`, `pwa.station-icon-maskable`, and `pwa.offline`.
- Return manifests as JSON with `Content-Type: application/manifest+json`.
- Preserve global defaults and fallbacks through `Setting`: site title/name, SEO description, `#4f46e5` theme color, `#0f172a` background, `standalone` display, and `any` orientation.
- Preserve manifest identity fields. The global manifest uses `/` for `id`, `start_url`, and `scope`; a premium station uses its alias or country/slug URL for all three.
- A numeric `station_id` only selects a station manifest when the station exists and `isPremium()` is true. Non-premium, missing, and invalid station IDs fall back to the global manifest without exposing premium customization.
- Preserve icon purpose metadata. Normal icons use `purpose: any`; maskable icons use `purpose: maskable` and retain safe-zone padding.
- Preserve the icon fallback chain: configured PWA icon, site icon, generated size-specific icons, then packaged favicon/icon assets as appropriate.
- Station manifests may use station PWA settings, branding colors, logo, route alias, and production storage URL behavior. Coordinate these changes with `radio-development`.
- Keep Blade head defaults and `HandleInertiaRequests` shared `pwa` props aligned with manifest settings. `FrontLayout.vue` prefers `stationPwa` over global `pwa`, and `syncPwaHead()` updates stable element IDs instead of appending duplicates.

## Icon Uploads and Security

- Keep admin PWA routes behind `auth`, `verified`, and `admin` middleware.
- Validate PWA colors as six-digit hex values and keep display/orientation values on explicit allow-lists.
- Validate the global icon as an image with the established PNG/JPEG/GIF/WebP MIME allow-list and 4096 KB maximum. Keep the frontend `accept` list aligned.
- Store the global icon as `pwa_icon.png` relative to `Storage::disk('public')` (physically `storage/app/public/pwa_icon.png`) and generate its URL from that same disk. Upload, existence checks, reads, replacement, and deletion must all use the `public` disk and the same relative path. Do not use `storeAs('public', ...)` on the default disk and then read or delete through `Storage::disk('public')`; that is the current mismatch to fix, not behavior to preserve.
- Forms containing files become multipart. Normalize string booleans such as `remove_pwa_icon` before Laravel's `boolean` validation runs. Use `prepareForValidation()` in a Form Request; while validation is inline, merge `$request->boolean('remove_pwa_icon')` before `$request->validate()`. Treat the current validate-before-convert ordering as a bug when editing this flow.
- Use `Storage::fake('public')` and `UploadedFile::fake()->image()` for upload, replace, removal, and failure tests. Never write test icons to real storage.
- Constrain requested icon sizes. The generator currently accepts 16–1024 and falls back to 512 outside that range; retain a bounded allocation to prevent memory abuse.
- Treat stored paths, station icon URLs, and remote responses as untrusted. The remote fallback in `IconGeneratorService` is SSRF-sensitive because station-derived URLs can reach Laravel's HTTP client; do not describe the current implementation as already protected. When touching it, explicitly fix or block unrestricted fetching.
- Permit remote icon retrieval only from reviewed HTTP(S) sources. Prefer an allow-listed configured production-storage origin; otherwise validate scheme, host, port, DNS results, and every redirect target, rejecting credentials and loopback, private, link-local, multicast, and reserved addresses. Disable redirects unless each hop is revalidated, retain finite connect/request timeouts, cap response bytes, require an allowed image content type, check successful responses, and fail safely on decode errors.
- Never perform live HTTP requests in tests. Use `Http::fake()` and assert that disallowed local/private URLs are rejected without a request, allowed production-storage URLs are requested, redirects cannot bypass validation, and oversized/non-image responses fall back safely.
- Preserve resource cleanup for GD images and correct response MIME types. If GD or decoding is unavailable, return the existing safe fallback rather than failing the request.

## Service Worker and Cache Behavior

- `resources/js/app.ts` registers `/sw.js` after window load; keep registration browser-guarded and failure-tolerant.
- `public/sw.js` precaches `/offline`, favicon assets, and `/manifest.json`; it uses a versioned `CACHE_NAME`, removes old named caches on activation, and claims clients.
- Keep fetch interception GET-only and HTTP(S)-only.
- Do not cache or intercept API, live event, stream, broadcaster, admin, partner, hot-update, or Vite development traffic. Audio and authenticated/admin behavior must remain network-controlled.
- Preserve network-first behavior. Cache only successful static assets, serve a matching cached response after network failure, and use the offline document only for navigation/HTML requests.
- Increment `CACHE_NAME` when changing precached resources or cache semantics so installed clients activate the new cache and remove stale entries.
- If manifest caching changes, test freshness explicitly. `Setting` currently reads directly from the database and does not provide application-level cache invalidation; do not claim or assume that settings are cached.

## Theme and Appearance Invariants

Treat these as separate concerns:

- Global theme settings are accent palette (`theme`), neutral/base palette (`base_color`), and radius. They come from `Setting`, are shared in `siteSettings`, and apply to every visitor.
- Appearance is the user's `light`, `dark`, or `system` preference. It is persisted in `localStorage` and a `SameSite=Lax` cookie, applied as the root `.dark` class, initialized before paint, and updated when system preference changes.

When adding or changing a theme option, update all of these together:

1. `ThemeSettingsController` validation allow-lists and defaults.
2. `ThemeService::$baseColors` or `$accentColors` for both `light` and `dark`.
3. `resources/js/lib/themes-data.ts` unions and both light/dark maps.
4. `Theme.vue` options and previews.
5. English and Indonesian `settings.theme.presets` translations.
6. Focused validation and generated-CSS tests.

### Andoru Design System

The "Andoru" system sits alongside the global theme pipeline and is **separate** from admin `Theme.vue` palettes: expressive text effects (`resources/css/andoru-text-effects.css`), its own color system/catalog libs (`andoruColorSystem.ts`, `andoruTextFxCatalog.ts`, `lib/andoruM3/`, `colorPalette.ts`), and player-scoped theming via `usePlayerTheme.ts` for `XLocalRadioPlayer.vue`. Changes there do not need `ThemeService`/`themes-data.ts` updates unless a palette is deliberately bridged into the global theme; do not mix the two token sources in one component.

Keep the PHP and TypeScript palette maps semantically identical. Server CSS in `resources/views/app.blade.php` prevents a hydration flash; `useTheme()` rewrites the same `#dynamic-theme-vars` element for live preview. A mismatch causes first-load/live-preview drift.

### Tailwind v4 Dynamic HSL Rule

This invariant is mandatory: dynamic CSS variables must contain complete valid colors.

- Palette data may remain raw HSL coordinates such as `221.2 83.2% 53.3%`.
- Both `ThemeService::getThemeCss()` and `useTheme().updateStyle()` must emit those values as `hsl(221.2 83.2% 53.3%)` for both `:root` and `.dark`.
- Do not emit bare coordinate values into runtime CSS variables. Tailwind CSS v4 can discard them as invalid when `@theme inline` maps utilities such as `bg-primary` to `var(--primary)`.
- Do not double-wrap values that already contain `hsl(...)`.
- Keep `--radius` emitted in `rem` and keep `resources/css/app.css` defaults in the same complete-color format.
- Preserve `@custom-variant dark (&:is(.dark *))` and the token bridge in `@theme inline`.

## Admin Frontend Conventions

- Keep the outer wrapper `class="space-y-6 p-6"`; do not center these administrative settings pages.
- Keep title/description and Save/Restore actions together in the top-right header area.
- Group controls into responsive shadcn Cards. Reuse existing UI components before introducing another primitive.
- Use typed Inertia forms and generated Wayfinder routes from `@/routes/admin/settings/pwa` or `@/routes/admin/settings/theme`.
- Preserve live theme preview by watching form state, while persisting only on submit. Restore changes form state to the `xlocal`/`xlocal`/`0.5` defaults.
- Add a reactive `:key` to project checkbox bindings, and follow the project's shadcn forwarding conventions.
- Every `URL.createObjectURL()` preview must have its previous URL revoked before replacement and its remaining URL revoked on removal/reset and component unmount. Add lifecycle tests when changing preview behavior.
- All user-visible text, placeholders, alt text, descriptions, preview labels, and notices must use translations. Add matching alphabetically sorted keys to both `resources/js/locales/en/settings.json` and `resources/js/locales/id/settings.json`; use PHP locale files for Blade/controller translations.
- Dynamic keys such as `settings.pwa.modes.${value}` and `settings.theme.presets.${name}` require manual verification because static translation audits may classify them as dynamic.

## Focused Testing and Validation

Every behavior change needs a focused PHPUnit test. Extend the existing owner before creating another file.

For PWA changes, cover as applicable:

- Global defaults and configured manifest values, identity/scope, header, and icon entries.
- Premium station selection plus non-premium/invalid fallback.
- Admin authorization, validation allow-lists, icon upload/replacement/removal, and storage failures.
- Normal and maskable icon output, bounded sizes, missing/corrupt sources, GD fallback, and remote fetch failure with fakes.
- Offline route and service-worker behavior when cache logic changes.

For theme changes, cover as applicable:

- Admin access and non-admin denial.
- Inertia props, valid persistence, and invalid palette/radius rejection.
- Null/invalid fallback values.
- Generated `:root` and `.dark` CSS, radius, selected palette values, and the required `hsl(...)` wrapping.
- PHP/TypeScript palette parity when adding or changing options.

Run the narrowest relevant commands first:

```bash
rtk php artisan test --compact tests/Feature/PwaTest.php
rtk php artisan test --compact tests/Feature/Settings/ThemeSettingsTest.php
```

If PHP changed, format it:

```bash
rtk vendor/bin/pint --dirty --format agent
```

If Vue, TypeScript, CSS, or translations changed, run the non-mutating frontend checks and focused tests:

```bash
rtk npm run types:check
rtk npm run lint:check
rtk npm run test:frontend -- resources/js/layouts/__tests__/FrontLayout.test.ts
rtk node resources/js/build/audit-translations.js
```

For admin PWA/theme component behavior, run the concrete co-located Vitest file that owns the change; add one if object-URL cleanup or live-preview behavior is not covered. Run `rtk npm run test:frontend` when changes span several frontend integration points.

For service-worker changes, also inspect browser registration/cache behavior with development tools or existing browser tests; PHP feature tests alone cannot prove client cache activation. Do not claim installability or offline behavior without validating the changed layer.
