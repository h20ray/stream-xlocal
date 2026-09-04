---
kind: logging_system
name: Laravel Monolog Logging with Stack Channels
category: logging_system
scope:
    - '**'
source_files:
    - config/logging.php
    - .env.example
---

The application uses Laravel's built-in logging system backed by Monolog. There is no custom logger wrapper or dedicated logging module — all log calls go through `Illuminate\Support\Facades\Log` directly from controllers and services.

**Configuration**
- Default channel: `stack`, composed of channels listed in `LOG_STACK` (default `single`).
- Available channels: `single`, `daily`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`, plus an `emergency` fallback path.
- Deprecations are silenced (`LOG_DEPRECATIONS_CHANNEL=null`) by default.
- Log level controlled via `LOG_LEVEL`; mailer defaults to the `log` transport so emails are written to the configured log channel.

**Sinks and rotation**
- `single` → `storage/logs/laravel.log`.
- `daily` → same file, rotated after `LOG_DAILY_DAYS` (default 14).
- `stderr` writes via Monolog `StreamHandler` to `php://stderr` with a configurable formatter; used for containerized deployments.
- `slack` sends at `critical` level only.
- `papertrail` uses `SyslogUdpHandler` over TLS.
- `null` handler exists for test/disabled environments.

**Structured fields**
- `replace_placeholders => true` is enabled on every channel, so `{foo}` interpolation works.
- Call sites consistently pass associative arrays as the second argument to carry structured context, e.g. `[ArtworkStorageService] Download failed` with key/value pairs.
- No custom PSR processor is registered globally (only `PsrLogMessageProcessor` is wired into `papertrail`/`stderr`), so there is no app-wide enrichment such as request id or user id attached automatically.

**Usage patterns observed**
- Direct `use Illuminate\Support\Facades\Log;` imports followed by `Log::info/debug/warning/error(...)` calls in controllers and service classes (e.g. `InstallController`, `ArtworkStorageService`, `ItunesArtworkResolver`, `LyricsService`).
- Messages often include a bracketed class prefix like `[ArtworkStorageService] ...` to identify the source before the structured array carries the actual payload.
- No dedicated logger interface or facade alias is defined anywhere in `app/Providers`.

**Rules developers should follow**
- Use `Log::debug/info/warning/error/critical(...)` via the facade; do not introduce a custom logger abstraction unless you add it in a provider.
- Prefer passing structured arrays as the second parameter rather than string concatenation, since `replace_placeholders` is enabled.
- Keep message prefixes consistent (e.g. `[ServiceName] ...`) if you need a human-readable source tag alongside structured fields.
- For containerized runs, set `LOG_CHANNEL=stderr` and optionally `LOG_STDERR_FORMATTER` to get JSON lines suitable for external collectors.
- In tests, switch `LOG_CHANNEL=null` to avoid disk I/O.