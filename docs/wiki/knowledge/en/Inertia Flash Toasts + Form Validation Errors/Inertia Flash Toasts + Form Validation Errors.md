---
kind: error_handling
name: Inertia Flash Toasts + Form Validation Errors
category: error_handling
scope:
    - '**'
source_files:
    - app/Http/Middleware/HandleInertiaRequests.php
    - resources/js/lib/flashToast.ts
    - resources/js/types/ui.ts
    - resources/js/components/InputError.vue
    - resources/js/components/AlertError.vue
    - config/logging.php
---

This Laravel + Inertia + Vue application uses a two-tier error-handling approach with no custom PHP exception hierarchy or global exception handler overrides.

**Server-side (Laravel)**
- Controllers never throw domain exceptions. Instead, they return redirects and surface user-facing feedback via `Inertia::flash('toast', ['type' => 'success'|'error'|'info'|'warning', 'message' => __()])`. This pattern is used uniformly across the Core app and all modules (`Banner`, `Radio`) for both success and failure paths.
- Validation errors come from Laravel's built-in request validation (Form Requests in `app/Http/Requests` and `modules/*/Http/Requests`). When validation fails, Laravel returns the page with `$request->errors()` attached to the Inertia response; controllers do not manually rethrow or wrap them.
- The only explicit try/catch around user-visible logic is in `HandleInertiaRequests::share`, which wraps settings table reads in a `try { … } catch (\Throwable)` block so that an un-migrated database does not crash the initial page load — it falls back to config defaults.
- There is no `app/Exceptions/Handler.php` override and no custom exception classes anywhere in the codebase; Laravel's default exception handling applies.
- Logging is configured through Monolog channels (`single`, `daily`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`) in `config/logging.php`, driven by `LOG_CHANNEL` / `LOG_LEVEL` env vars. No application-level structured logging calls were found beyond framework defaults.

**Client-side (Vue + Inertia)**
- Global flash toasts are consumed via `resources/js/lib/flashToast.ts`, which registers an `Inertia.router.on('flash')` listener and dispatches `vue-sonner` toasts based on the `type` field of the server-flashed payload. The shape is typed as `FlashToast { type: 'success'|'info'|'warning'|'error'; message: string }` in `resources/js/types/ui.ts`.
- Per-field form validation errors are rendered through the shared `<InputError :message="..."/>` component, which displays a red paragraph when its `message` prop is set. Pages bind it to fields like `form.errors.site_title`, `form.errors.password`, etc., relying on Inertia's automatic `form.errors` object.
- Multi-error blocks use `<AlertError :errors="errors"/>` (e.g. Two-Factor setup/recovery), which deduplicates and lists strings under a destructive alert.
- Runtime client errors (audio playback, SSE, PWA registration) fall back to `console.error` or local reactive `state.error` fields rather than surfacing toasts.

**Conventions developers should follow**
1. Surface user-facing status messages exclusively through `Inertia::flash('toast', [...])` from controllers; do not echo or return raw strings.
2. Use Form Request classes for input validation and let Laravel attach `$request->errors()` to the Inertia response; render them with `<InputError>` in Blade/Vue templates.
3. Do not define custom exception classes or override `App\Exceptions\Handler`; rely on Laravel defaults and log unexpected failures via the configured Monolog channels.
4. Keep non-user-facing diagnostics in logs (`Log::error(...)`) rather than returning them to the client.