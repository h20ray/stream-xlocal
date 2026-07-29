# Troubleshooting & FAQ

<cite>
**Referenced Files in This Document**
- [app.php](file://config/app.php)
- [database.php](file://config/database.php)
- [queue.php](file://config/queue.php)
- [logging.php](file://config/logging.php)
- [services.php](file://config/services.php)
- [session.php](file://config/session.php)
- [cache.php](file://config/cache.php)
- [install.blade.php](file://resources/views/install.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)
- [app.blade.php](file://resources/views/app.blade.php)
- [InstallController.php](file://app/Http/Controllers/InstallController.php)
- [RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [sw.js](file://public/sw.js)
- [vite.config.ts](file://vite.config.ts)
- [package.json](file://package.json)
- [composer.json](file://composer.json)
- [phpunit.xml](file://phpunit.xml)
- [redis-setup.md](file://docs/redis-setup.md)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Core Components](#core-components)
4. [Architecture Overview](#architecture-overview)
5. [Detailed Component Analysis](#detailed-component-analysis)
6. [Dependency Analysis](#dependency-analysis)
7. [Performance Considerations](#performance-considerations)
8. [Troubleshooting Guide](#troubleshooting-guide)
9. [Conclusion](#conclusion)
10. [Appendices](#appendices)

## Introduction
This document provides comprehensive troubleshooting and frequently asked questions for Stream XLocal, focusing on installation problems, environment configuration, debugging techniques (backend and frontend), performance diagnostics, streaming server connectivity, metadata fetching, real-time connections, browser and mobile compatibility, PWA installation issues, diagnostic commands, log locations, error interpretation, community resources, and contribution guidelines.

## Project Structure
Stream XLocal is a Laravel-based application with:
- Backend: Laravel controllers, services, jobs, models, middleware, and configuration files
- Frontend: Vue 3 + Inertia pages and composables, Vite build, Service Worker for PWA
- Modules: Radio module providing station management, health checks, metadata fetching, lyrics, artwork proxying, and real-time updates via Server-Sent Events (SSE)

```mermaid
graph TB
subgraph "Frontend"
FE_App["Vue App<br/>Inertia Pages"]
FE_Composables["Composables<br/>useRadioSSE, useNowPlaying, usePwaInstall"]
FE_SW["Service Worker<br/>sw.js"]
end
subgraph "Backend"
BE_Router["Routes<br/>web.php, front.php, api.php"]
BE_Controllers["Controllers<br/>InstallController, MetadataController, LyricsController, ArtworkProxyController"]
BE_Services["Services<br/>HealthService, MetadataService"]
BE_Jobs["Jobs<br/>FetchMetadataJob, HealthCheckJob"]
BE_Middleware["Middleware<br/>RedirectIfNotInstalled"]
BE_Config["Config<br/>app, database, queue, logging, session, cache, services"]
BE_Models["Models<br/>RadioStation"]
end
subgraph "External"
Ext_DB["Database"]
Ext_Queue["Queue Driver<br/>Redis/Sync"]
Ext_Streaming["Streaming Servers<br/>Icecast/Shoutcast/AzuraCast"]
Ext_Artwork["Artwork Providers<br/>iTunes/Spotify/Last.fm"]
Ext_Lyrics["Lyrics Providers<br/>Genius/Musixmatch/Chartlyrics"]
end
FE_App --> BE_Router
FE_Composables --> BE_Router
FE_SW --> BE_Router
BE_Router --> BE_Controllers
BE_Controllers --> BE_Services
BE_Services --> BE_Models
BE_Services --> BE_Jobs
BE_Controllers --> BE_Middleware
BE_Services --> Ext_DB
BE_Jobs --> Ext_Queue
BE_Services --> Ext_Streaming
BE_Services --> Ext_Artwork
BE_Services --> Ext_Lyrics
```

**Diagram sources**
- [app.blade.php](file://resources/views/app.blade.php)
- [InstallController.php](file://app/Http/Controllers/InstallController.php)
- [RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [sw.js](file://public/sw.js)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)

**Section sources**
- [app.blade.php](file://resources/views/app.blade.php)
- [install.blade.php](file://resources/views/install.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)

## Core Components
- Installation flow: InstallController orchestrates initial setup; RedirectIfNotInstalled ensures first-run experience; install.blade.php renders the installer UI.
- Real-time updates: useRadioSSE composable connects to SSE endpoints exposed by backend controllers; useNowPlaying manages playback state and metadata display.
- Metadata and media assets: MetadataService fetches track info; ArtworkProxyController proxies images; LyricsController serves lyrics; FetchMetadataJob handles background processing.
- Health monitoring: HealthService and HealthCheckJob periodically probe streaming servers and persist results.
- Configuration: app, database, queue, logging, session, cache, and services config files control runtime behavior.

**Section sources**
- [InstallController.php](file://app/Http/Controllers/InstallController.php)
- [RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [install.blade.php](file://resources/views/install.blade.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [app.php](file://config/app.php)
- [database.php](file://config/database.php)
- [queue.php](file://config/queue.php)
- [logging.php](file://config/logging.php)
- [session.php](file://config/session.php)
- [cache.php](file://config/cache.php)
- [services.php](file://config/services.php)

## Architecture Overview
The system integrates frontend and backend components through Inertia and HTTP APIs. Real-time updates are delivered via SSE. Background jobs process metadata and health checks. External providers supply artwork and lyrics. The Service Worker enables PWA capabilities.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant FE as "Frontend Composables"
participant BE as "Laravel Controllers"
participant SVC as "Services"
participant JOB as "Queue Jobs"
participant EXT as "External Services"
Browser->>FE : Initialize app and connect SSE
FE->>BE : GET /api/radio/metadata
BE->>SVC : Fetch current metadata
SVC->>EXT : Query streaming server
EXT-->>SVC : Stream status and track info
SVC->>JOB : Dispatch FetchMetadataJob if needed
JOB->>EXT : Resolve artwork/lyrics
EXT-->>JOB : Artwork/lyrics data
JOB-->>SVC : Persisted metadata
SVC-->>BE : Metadata payload
BE-->>FE : JSON response
FE-->>Browser : Update UI and player state
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)

## Detailed Component Analysis

### Installation Flow
- InstallController handles initial setup steps and validation.
- RedirectIfNotInstalled middleware redirects uninstalled instances to the installer view.
- install.blade.php provides the UI for configuration inputs.

```mermaid
flowchart TD
Start(["Request Received"]) --> CheckInstalled{"Application Installed?"}
CheckInstalled --> |No| RedirectInstaller["Redirect to Installer"]
CheckInstalled --> |Yes| Proceed["Proceed to Application"]
RedirectInstaller --> RenderInstaller["Render install.blade.php"]
RenderInstaller --> SubmitConfig["Submit Configuration"]
SubmitConfig --> Validate["Validate Environment"]
Validate --> Success{"Valid?"}
Success --> |Yes| CompleteInstallation["Complete Installation"]
Success --> |No| ShowErrors["Show Errors"]
CompleteInstallation --> Proceed
ShowErrors --> RenderInstaller
```

**Diagram sources**
- [InstallController.php](file://app/Http/Controllers/InstallController.php)
- [RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [install.blade.php](file://resources/views/install.blade.php)

**Section sources**
- [InstallController.php](file://app/Http/Controllers/InstallController.php)
- [RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [install.blade.php](file://resources/views/install.blade.php)

### Real-Time Updates (SSE)
- useRadioSSE establishes an EventSource connection to backend SSE endpoints.
- useNowPlaying consumes events to update playback state and metadata.

```mermaid
sequenceDiagram
participant FE as "useRadioSSE"
participant BE as "SSE Endpoint"
participant SVC as "MetadataService"
participant DB as "Database"
FE->>BE : Connect EventSource
loop Every event
BE->>SVC : Get latest metadata
SVC->>DB : Read current track info
DB-->>SVC : Track data
SVC-->>BE : Metadata object
BE-->>FE : SSE event {type : "metadata", data}
FE->>FE : Update player state
end
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)

### Metadata and Media Assets
- MetadataService coordinates fetching from streaming servers and external providers.
- ArtworkProxyController proxies artwork URLs to handle CORS and caching.
- LyricsController retrieves lyrics from configured providers.
- FetchMetadataJob performs background tasks like resolving artwork and lyrics.

```mermaid
classDiagram
class MetadataService {
+fetchCurrentMetadata(stationId)
+resolveArtwork(trackInfo)
+fetchLyrics(trackInfo)
}
class ArtworkProxyController {
+proxy(url)
+cacheKey(url)
}
class LyricsController {
+getLyrics(trackId)
+providerFor(trackInfo)
}
class FetchMetadataJob {
+handle()
-persistArtwork()
-persistLyrics()
}
MetadataService --> ArtworkProxyController : "uses"
MetadataService --> LyricsController : "uses"
FetchMetadataJob --> MetadataService : "dispatched by"
```

**Diagram sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)

### Health Monitoring
- HealthService probes streaming servers and records latency and status.
- HealthCheckJob schedules periodic health checks and persists logs.

```mermaid
flowchart TD
Start(["HealthCheckJob"]) --> Probe["Probe Streaming Server"]
Probe --> Result{"Server Reachable?"}
Result --> |Yes| RecordSuccess["Record Success and Latency"]
Result --> |No| RecordFailure["Record Failure and Error"]
RecordSuccess --> Persist["Persist Log Entry"]
RecordFailure --> Persist
Persist --> End(["Done"])
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)

### PWA and Offline Support
- sw.js implements caching strategies for offline access.
- usePwaInstall.ts guides users through PWA installation prompts.
- offline.blade.php renders fallback content when offline.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant SW as "Service Worker"
participant FE as "usePwaInstall"
participant View as "offline.blade.php"
Browser->>SW : Register service worker
SW->>SW : Cache static assets
FE->>Browser : Prompt install PWA
Browser-->>FE : User accepts/rejects
alt Offline detected
FE->>View : Render offline page
else Online
FE->>SW : Request cached assets
SW-->>FE : Serve from cache or network
end
```

**Diagram sources**
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [offline.blade.php](file://resources/views/offline.blade.php)

**Section sources**
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [offline.blade.php](file://resources/views/offline.blade.php)

## Dependency Analysis
- Composer dependencies defined in composer.json include Laravel framework and modules.
- NPM dependencies defined in package.json include Vue, Inertia, Vite, and related tooling.
- Build configuration in vite.config.ts controls asset pipeline and development server.

```mermaid
graph TB
Composer["composer.json"]
Package["package.json"]
Vite["vite.config.ts"]
PHP["PHP Runtime"]
Node["Node.js Runtime"]
Laravel["Laravel Framework"]
Vue["Vue + Inertia"]
ViteBuild["Vite Build"]
Composer --> PHP
Package --> Node
PHP --> Laravel
Node --> Vue
Vite --> ViteBuild
ViteBuild --> Vue
```

**Diagram sources**
- [composer.json](file://composer.json)
- [package.json](file://package.json)
- [vite.config.ts](file://vite.config.ts)

**Section sources**
- [composer.json](file://composer.json)
- [package.json](file://package.json)
- [vite.config.ts](file://vite.config.ts)

## Performance Considerations
- Queue driver selection: Ensure queue.php is configured for Redis or appropriate driver to avoid sync bottlenecks.
- Database queries: Use Eloquent query optimization and indexes; monitor slow queries via Laravel debug tools.
- Caching: Configure cache.php for file, Redis, or other backends to reduce repeated computations.
- Logging: Adjust logging.php to balance verbosity and disk usage; rotate logs appropriately.
- Memory leaks: Monitor job memory usage; consider chunking large operations and releasing references.
- Artwork and lyrics: Leverage caching and proxying to minimize external API calls.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide

### Installation Problems
- Dependency conflicts:
  - Verify PHP version and extensions match requirements in composer.json.
  - Run dependency resolution and clear caches after updates.
- Permission issues:
  - Ensure storage and bootstrap/cache directories are writable by the web server user.
  - Fix ownership and permissions recursively if necessary.
- Environment configuration errors:
  - Confirm .env values for APP_URL, database credentials, queue driver, and mail settings.
  - Rebuild compiled assets if frontend routes fail to load.

Diagnostic commands:
- Clear caches: php artisan optimize:clear
- Recompile assets: npm run build or pnpm build
- Check queue workers: php artisan queue:work --queue=high,default,low

Log locations:
- Laravel logs: storage/logs/laravel.log
- Web server logs: check your server’s error log path (e.g., Apache/Nginx)

Error message interpretations:
- “Application not installed”: Indicates missing installation marker; complete the installer or verify installation state.
- “Permission denied” on storage: Adjust filesystem permissions or SELinux/AppArmor policies.

**Section sources**
- [InstallController.php](file://app/Http/Controllers/InstallController.php)
- [RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [install.blade.php](file://resources/views/install.blade.php)
- [app.php](file://config/app.php)
- [database.php](file://config/database.php)
- [queue.php](file://config/queue.php)
- [logging.php](file://config/logging.php)
- [session.php](file://config/session.php)
- [cache.php](file://config/cache.php)
- [services.php](file://config/services.php)

### Backend Debugging (Laravel)
- Enable debug mode temporarily for detailed stack traces in development.
- Use Laravel Telescope or built-in debug bar to inspect requests, queries, and jobs.
- Inspect queued jobs via Horizon or queue monitoring tools.
- Validate route definitions and controller responses using tinker or curl.

Common issues:
- Middleware blocking requests: Review RedirectIfNotInstalled and auth-related middleware.
- Queue failures: Check queue driver configuration and worker processes.
- Database connectivity: Verify database.php settings and credentials.

**Section sources**
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [queue.php](file://config/queue.php)
- [database.php](file://config/database.php)

### Frontend Debugging (Browser Developer Tools)
- Network tab: Inspect SSE connections, API responses, and asset loading.
- Console: Look for JavaScript errors and warnings.
- Application tab: Check Service Worker registration and cache storage.
- Performance tab: Identify long tasks and layout thrashing.

Real-time connection issues:
- SSE not connecting: Verify endpoint availability and CORS headers.
- Frequent disconnects: Check server keep-alive settings and firewall rules.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [sw.js](file://public/sw.js)

### Streaming Server Connectivity
- Symptoms: No metadata updates, health checks failing, artwork missing.
- Checks:
  - Confirm streaming server URL and port accessibility.
  - Validate authentication tokens or mount points.
  - Inspect HealthService logs for latency and error details.
- Fixes:
  - Update station configuration with correct stream URL.
  - Adjust timeouts and retry policies in services.

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Metadata Fetching Failures
- Symptoms: Missing track info, artwork, or lyrics.
- Causes:
  - External provider rate limits or downtime.
  - Incorrect track identifiers or malformed stream metadata.
- Solutions:
  - Retry logic via FetchMetadataJob.
  - Fallback providers and caching strategies.
  - Validate input normalization in MetadataService.

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)

### Real-Time Connection Problems
- SSE disconnections:
  - Ensure server supports persistent connections.
  - Check reverse proxy buffering and timeout settings.
- Client-side reconnection:
  - Implement exponential backoff in useRadioSSE.
  - Handle network changes and visibility API events.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)

### Browser Compatibility and Mobile Issues
- Feature support:
  - SSE availability across browsers.
  - Service Worker and PWA install prompts on mobile.
- Workarounds:
  - Provide fallback polling for unsupported environments.
  - Use progressive enhancement for core features.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [sw.js](file://public/sw.js)

### PWA Installation Failures
- Common causes:
  - Missing manifest or invalid icons.
  - HTTPS requirement not met.
  - Service Worker registration blocked by CSP or mixed content.
- Steps:
  - Validate manifest and icons paths.
  - Ensure secure context and proper headers.
  - Check console for registration errors and fix CSP rules.

**Section sources**
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [sw.js](file://public/sw.js)
- [app.blade.php](file://resources/views/app.blade.php)

### Diagnostic Commands and Logs
- Commands:
  - php artisan down/up for maintenance mode
  - php artisan queue:restart to restart workers
  - php artisan tinker for interactive debugging
  - npm run dev/pnpm dev for hot-reload development
- Logs:
  - Laravel: storage/logs/laravel.log
  - Queues: storage/logs/queue-worker.log (if configured)
  - Web server: consult server-specific log paths

**Section sources**
- [logging.php](file://config/logging.php)
- [queue.php](file://config/queue.php)

### Error Message Interpretation
- “Invalid environment configuration”: Check .env keys and types; rebuild config cache.
- “Queue worker crashed”: Inspect worker logs and adjust memory limits.
- “CORS policy blocked”: Configure allowed origins and methods in services.php or middleware.

**Section sources**
- [app.php](file://config/app.php)
- [services.php](file://config/services.php)

### Community Resources and Support Channels
- Documentation: Refer to project docs and README for setup and usage.
- Issue tracker: Report bugs and feature requests with reproduction steps.
- Discussions: Engage in community forums for tips and shared configurations.
- Contributing: Follow contribution guidelines for code style, tests, and PR standards.

[No sources needed since this section summarizes without analyzing specific files]

## Conclusion
Use this guide to diagnose and resolve common issues in Stream XLocal. Focus on environment configuration, queue and logging setup, real-time connections, and PWA behavior. Leverage Laravel and browser developer tools for effective debugging. For complex problems, gather logs and environment details before seeking community support.

## Appendices

### Redis Setup Reference
- See redis-setup.md for Redis configuration examples and best practices.

**Section sources**
- [redis-setup.md](file://docs/redis-setup.md)

### Testing and Validation
- PHPUnit configuration in phpunit.xml defines test suites and environment setup.
- Use feature and unit tests to validate critical flows during development.

**Section sources**
- [phpunit.xml](file://phpunit.xml)