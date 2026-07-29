# Deployment & Operations

<cite>
**Referenced Files in This Document**
- [config/app.php](file://config/app.php)
- [config/database.php](file://config/database.php)
- [config/cache.php](file://config/cache.php)
- [config/queue.php](file://config/queue.php)
- [config/logging.php](file://config/logging.php)
- [config/session.php](file://config/session.php)
- [config/filesystems.php](file://config/filesystems.php)
- [config/mail.php](file://config/mail.php)
- [config/services.php](file://config/services.php)
- [bootstrap/app.php](file://bootstrap/app.php)
- [routes/console.php](file://routes/console.php)
- [public/.htaccess](file://public/.htaccess)
- [public/index.php](file://public/index.php)
- [storage/logs/.gitignore](file://storage/logs/.gitignore)
- [storage/framework/sessions/.gitignore](file://storage/framework/sessions/.gitignore)
- [storage/framework/cache/data/.gitignore](file://storage/framework/cache/data/.gitignore)
- [database/migrations/0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)
- [database/migrations/0001_01_01_000001_create_cache_table.php](file://database/migrations/0001_01_01_000001_create_cache_table.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Jobs/FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [modules/Radio/Models/RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [modules/Radio/Events/StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [resources/views/install.blade.php](file://resources/views/install.blade.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Providers/AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [composer.json](file://composer.json)
- [vite.config.ts](file://vite.config.ts)
- [docs/redis-setup.md](file://docs/redis-setup.md)
</cite>

## Table of Contents
1. Introduction
2. Project Structure
3. Core Components
4. Architecture Overview
5. Detailed Component Analysis
6. Dependency Analysis
7. Performance Considerations
8. Troubleshooting Guide
9. Conclusion
10. Appendices

## Introduction
This document provides comprehensive deployment and operations guidance for Stream XLocal production environments. It covers server requirements, environment configuration, secrets management, security hardening, performance tuning (cache, queues, database), monitoring and logging, backup and disaster recovery, updates, scaling and load balancing, CDN integration, troubleshooting, and operational best practices. The content is derived from the application’s configuration files, service providers, queue jobs, migrations, middleware, and module services to ensure accuracy and alignment with the codebase.

## Project Structure
Stream XLocal follows a Laravel-based architecture with modular features under modules/, core application logic under app/, configuration under config/, runtime artifacts under storage/, and public entry points under public/. Key operational concerns are configured via PHP config files and managed through console routes and background workers.

```mermaid
graph TB
subgraph "Web Server"
Nginx["Nginx/Apache"]
HTAccess[".htaccess"]
Index["public/index.php"]
end
subgraph "Application Bootstrap"
Boot["bootstrap/app.php"]
Providers["AppServiceProvider<br/>FortifyServiceProvider"]
end
subgraph "Runtime"
Config["config/*.php"]
Cache["Cache Driver"]
Queue["Queue Worker(s)"]
DB["Database"]
Storage["Filesystem Storage"]
Logs["Logs"]
end
Nginx --> HTAccess --> Index
Index --> Boot
Boot --> Providers
Providers --> Config
Config --> Cache
Config --> DB
Config --> Storage
Config --> Logs
Queue --> DB
Queue --> Cache
Queue --> Storage
```

**Diagram sources**
- [public/index.php:1-200](file://public/index.php#L1-L200)
- [bootstrap/app.php:1-200](file://bootstrap/app.php#L1-L200)
- [config/app.php:1-200](file://config/app.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)
- [config/filesystems.php:1-200](file://config/filesystems.php#L1-L200)
- [config/logging.php:1-200](file://config/logging.php#L1-L200)
- [public/.htaccess:1-200](file://public/.htaccess#L1-L200)

**Section sources**
- [public/index.php:1-200](file://public/index.php#L1-L200)
- [bootstrap/app.php:1-200](file://bootstrap/app.php#L1-L200)
- [config/app.php:1-200](file://config/app.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)
- [config/filesystems.php:1-200](file://config/filesystems.php#L1-L200)
- [config/logging.php:1-200](file://config/logging.php#L1-L200)
- [public/.htaccess:1-200](file://public/.htaccess#L1-L200)

## Core Components
- Application bootstrap and service providers initialize framework components, including authentication and feature flags.
- Configuration files define cache, queue, database, filesystems, logging, session, mail, and services integrations.
- Console routes expose scheduled tasks and maintenance commands.
- Middleware enforces installation state and other request-level policies.
- Module Radio includes background jobs for health checks, metadata fetching, and station discovery.

Operational implications:
- Ensure all required extensions and drivers are enabled per config values.
- Configure external services (Redis, S3, SMTP) via environment-driven config.
- Run queue workers for asynchronous processing and schedule periodic tasks.

**Section sources**
- [bootstrap/app.php:1-200](file://bootstrap/app.php#L1-L200)
- [app/Providers/AppServiceProvider.php:1-200](file://app/Providers/AppServiceProvider.php#L1-L200)
- [app/Providers/FortifyServiceProvider.php:1-200](file://app/Providers/FortifyServiceProvider.php#L1-L200)
- [routes/console.php:1-200](file://routes/console.php#L1-L200)
- [app/Http/Middleware/RedirectIfNotInstalled.php:1-200](file://app/Http/Middleware/RedirectIfNotInstalled.php#L1-L200)

## Architecture Overview
The web server proxies requests to the application entry point, which bootstraps the framework and resolves routing, middleware, controllers, and services. Background workers consume queued jobs that interact with the database, cache, and filesystem. Logging and metrics are emitted to configured channels.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Web as "Web Server"
participant App as "public/index.php"
participant Boot as "bootstrap/app.php"
participant Router as "Router"
participant Controller as "Controller"
participant Service as "Service/Model"
participant DB as "Database"
participant Cache as "Cache"
participant Queue as "Queue Worker"
Client->>Web : HTTP Request
Web->>App : Dispatch
App->>Boot : Bootstrap Framework
Boot->>Router : Resolve Route
Router->>Controller : Invoke Handler
Controller->>Service : Business Logic
Service->>DB : Read/Write
Service->>Cache : Get/Set
Service-->>Controller : Result
Controller-->>Web : Response
Note over Queue,DB : Workers process jobs asynchronously
```

**Diagram sources**
- [public/index.php:1-200](file://public/index.php#L1-L200)
- [bootstrap/app.php:1-200](file://bootstrap/app.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)

## Detailed Component Analysis

### Environment Configuration and Secrets Management
- Centralized configuration resides in config/*.php and is typically driven by environment variables at runtime.
- Application key and encryption settings are defined in app configuration.
- Database credentials, cache backends, queue connections, filesystem disks, mail transport, and third-party services are configured via dedicated config files.
- Fortify-related options (e.g., two-factor, password policy) are controlled through provider and related configs.

Best practices:
- Use environment-specific overrides or secret managers to inject values into config without committing secrets.
- Validate presence of critical keys before starting workers or serving traffic.
- Rotate keys and secrets according to organizational policy.

**Section sources**
- [config/app.php:1-200](file://config/app.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/filesystems.php:1-200](file://config/filesystems.php#L1-L200)
- [config/mail.php:1-200](file://config/mail.php#L1-L200)
- [config/services.php:1-200](file://config/services.php#L1-L200)
- [app/Providers/FortifyServiceProvider.php:1-200](file://app/Providers/FortifyServiceProvider.php#L1-L200)

### Security Hardening
- Enforce HTTPS and secure cookies via session and app configurations.
- Restrict access to sensitive directories; ensure .htaccess rules deny direct access to protected paths.
- Enable strong password policies and optional two-factor authentication via Fortify.
- Keep application key unique per environment and rotate securely.
- Harden filesystem permissions so only the web user can write to storage and framework caches.

**Section sources**
- [config/session.php:1-200](file://config/session.php#L1-L200)
- [config/app.php:1-200](file://config/app.php#L1-L200)
- [public/.htaccess:1-200](file://public/.htaccess#L1-L200)
- [app/Providers/FortifyServiceProvider.php:1-200](file://app/Providers/FortifyServiceProvider.php#L1-L200)

### Installation Flow and Pre-flight Checks
- A middleware redirects users to an installation view if the application is not installed.
- The installation view guides initial setup and persists necessary state.

Operational notes:
- Disable installation flow after first run to prevent unauthorized reconfiguration.
- Ensure database migrations and seeds are executed during provisioning.

**Section sources**
- [app/Http/Middleware/RedirectIfNotInstalled.php:1-200](file://app/Http/Middleware/RedirectIfNotInstalled.php#L1-L200)
- [resources/views/install.blade.php:1-200](file://resources/views/install.blade.php#L1-L200)

### Queue Workers and Background Jobs
- Queue configuration defines connection, driver, concurrency, retry behavior, and failed job handling.
- Migrations create tables for jobs and cache usage.
- Radio module includes jobs for health checks, metadata fetching, and station discovery.

Worker setup recommendations:
- Run multiple worker processes per CPU core.
- Tune concurrency and memory limits based on workload.
- Monitor failed jobs and set up dead-letter handling.

```mermaid
flowchart TD
Start(["Queue Worker Start"]) --> LoadConfig["Load Queue Config"]
LoadConfig --> Connect["Connect to Queue Backend"]
Connect --> Poll["Poll for Jobs"]
Poll --> HasJobs{"Jobs Available?"}
HasJobs --> |No| Sleep["Sleep/Backoff"]
Sleep --> Poll
HasJobs --> |Yes| Execute["Execute Job"]
Execute --> Success{"Success?"}
Success --> |Yes| Ack["Acknowledge Job"]
Success --> |No| Fail["Handle Failure"]
Fail --> Retry{"Retryable?"}
Retry --> |Yes| Requeue["Requeue with Delay"]
Retry --> |No| DeadLetter["Send to Failed Jobs"]
Ack --> Poll
Requeue --> Poll
DeadLetter --> Poll
```

**Diagram sources**
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [database/migrations/0001_01_01_000002_create_jobs_table.php:1-200](file://database/migrations/0001_01_01_000002_create_jobs_table.php#L1-L200)
- [modules/Radio/Jobs/HealthCheckJob.php:1-200](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L200)
- [modules/Radio/Jobs/FetchMetadataJob.php:1-200](file://modules/Radio/Jobs/FetchMetadataJob.php#L1-L200)
- [modules/Radio/Jobs/DiscoverStationJob.php:1-200](file://modules/Radio/Jobs/DiscoverStationJob.php#L1-L200)

**Section sources**
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [database/migrations/0001_01_01_000002_create_jobs_table.php:1-200](file://database/migrations/0001_01_01_000002_create_jobs_table.php#L1-L200)
- [modules/Radio/Jobs/HealthCheckJob.php:1-200](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L200)
- [modules/Radio/Jobs/FetchMetadataJob.php:1-200](file://modules/Radio/Jobs/FetchMetadataJob.php#L1-L200)
- [modules/Radio/Jobs/DiscoverStationJob.php:1-200](file://modules/Radio/Jobs/DiscoverStationJob.php#L1-L200)

### Monitoring and Health Checks
- Health check jobs periodically probe stations and persist results.
- Health logs are stored in a dedicated model/table.
- Admin controller exposes monitoring endpoints for operators.
- Notifications are sent when stations go offline.

Operational guidance:
- Expose health endpoints behind admin-only routes.
- Integrate health logs with centralized logging and alerting systems.
- Alert on repeated failures or degraded latency thresholds.

```mermaid
classDiagram
class HealthCheckJob {
+handle() void
}
class HealthService {
+check(station) HealthInfo
}
class RadioStationHealthLog {
+station_id
+status
+latency_ms
+created_at
}
class StationMonitoringController {
+index() Response
+detail(id) Response
}
class StationStatusChanged {
+stationId
+newStatus
}
class StationOfflineNotification {
+toMail() Notification
}
HealthCheckJob --> HealthService : "uses"
HealthService --> RadioStationHealthLog : "writes"
StationMonitoringController --> RadioStationHealthLog : "reads"
HealthCheckJob --> StationStatusChanged : "dispatches"
StationStatusChanged --> StationOfflineNotification : "triggers"
```

**Diagram sources**
- [modules/Radio/Jobs/HealthCheckJob.php:1-200](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L200)
- [modules/Radio/Services/HealthService.php:1-200](file://modules/Radio/Services/HealthService.php#L1-L200)
- [modules/Radio/Models/RadioStationHealthLog.php:1-200](file://modules/Radio/Models/RadioStationHealthLog.php#L1-L200)
- [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php:1-200](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php#L1-L200)
- [modules/Radio/Events/StationStatusChanged.php:1-200](file://modules/Radio/Events/StationStatusChanged.php#L1-L200)
- [modules/Radio/Notifications/StationOfflineNotification.php:1-200](file://modules/Radio/Notifications/StationOfflineNotification.php#L1-L200)

**Section sources**
- [modules/Radio/Jobs/HealthCheckJob.php:1-200](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L200)
- [modules/Radio/Services/HealthService.php:1-200](file://modules/Radio/Services/HealthService.php#L1-L200)
- [modules/Radio/Models/RadioStationHealthLog.php:1-200](file://modules/Radio/Models/RadioStationHealthLog.php#L1-L200)
- [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php:1-200](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php#L1-L200)
- [modules/Radio/Events/StationStatusChanged.php:1-200](file://modules/Radio/Events/StationStatusChanged.php#L1-L200)
- [modules/Radio/Notifications/StationOfflineNotification.php:1-200](file://modules/Radio/Notifications/StationOfflineNotification.php#L1-L200)

### Logging Strategy
- Structured logging is configured via logging config, supporting multiple channels and formatters.
- Log rotation and retention should be tuned for disk capacity and compliance.
- Ensure log directories are writable and excluded from version control.

Recommendations:
- Ship logs to a centralized system (e.g., file-backed with log aggregation).
- Correlate requests using unique IDs propagated across services.
- Avoid logging sensitive data; redact secrets and PII.

**Section sources**
- [config/logging.php:1-200](file://config/logging.php#L1-L200)
- [storage/logs/.gitignore:1-200](file://storage/logs/.gitignore#L1-L200)

### Caching and Session Management
- Cache backend selection and prefixing are defined in cache config.
- Sessions can use file, cookie, or distributed stores; configure accordingly.
- Clear compiled views and caches during deployments.

Tuning tips:
- Use Redis or Memcached for high-throughput caching.
- Set appropriate TTLs and avoid cache stampedes.
- Separate cache namespaces per environment.

**Section sources**
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/session.php:1-200](file://config/session.php#L1-L200)
- [storage/framework/sessions/.gitignore:1-200](file://storage/framework/sessions/.gitignore#L1-L200)
- [storage/framework/cache/data/.gitignore:1-200](file://storage/framework/cache/data/.gitignore#L1-L200)

### Filesystems and Media
- Filesystem disks are configured for local and remote storage.
- Public assets may be served directly or proxied via CDN.
- Ensure proper permissions and ownership for uploaded media.

**Section sources**
- [config/filesystems.php:1-200](file://config/filesystems.php#L1-L200)

### Mail and External Services
- Mail transport and credentials are configured via mail config.
- Third-party service keys are managed via services config.

**Section sources**
- [config/mail.php:1-200](file://config/mail.php#L1-L200)
- [config/services.php:1-200](file://config/services.php#L1-L200)

## Dependency Analysis
External dependencies and runtime requirements are declared in composer.json. Front-end build tooling is configured via vite.config.ts.

```mermaid
graph LR
Composer["composer.json"] --> Runtime["PHP Runtime & Extensions"]
Vite["vite.config.ts"] --> Build["Frontend Assets"]
Config["config/*.php"] --> Drivers["Drivers (DB, Cache, Queue, Mail)"]
```

**Diagram sources**
- [composer.json:1-200](file://composer.json#L1-L200)
- [vite.config.ts:1-200](file://vite.config.ts#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/mail.php:1-200](file://config/mail.php#L1-L200)

**Section sources**
- [composer.json:1-200](file://composer.json#L1-L200)
- [vite.config.ts:1-200](file://vite.config.ts#L1-L200)

## Performance Considerations
- Cache: Prefer Redis/Memcached; enable opcache; precompile views in production.
- Queues: Scale workers horizontally; tune concurrency and batch sizes; monitor backlog and failure rates.
- Database: Use connection pooling; optimize queries; add indexes; consider read replicas for heavy reads.
- Sessions: Use distributed store for multi-node setups.
- Storage: Offload large assets to object storage and serve via CDN.
- Frontend: Minify and cache assets; leverage browser caching headers.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Installation stuck: Verify middleware redirect and migration status; ensure database connectivity and permissions.
- Queue jobs failing: Inspect failed jobs table; review worker logs; validate queue backend connectivity.
- Cache errors: Check cache driver availability and network reachability; clear cache directory.
- Session loss: Confirm session store configuration and shared storage between nodes.
- Mail delivery failures: Validate SMTP credentials and TLS settings; check outbound firewall rules.
- High memory usage: Reduce worker concurrency; tune PHP memory limits; profile long-running jobs.

Operational checks:
- Health endpoints and logs indicate station status and latency.
- Use structured logs to correlate incidents across services.

**Section sources**
- [app/Http/Middleware/RedirectIfNotInstalled.php:1-200](file://app/Http/Middleware/RedirectIfNotInstalled.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/session.php:1-200](file://config/session.php#L1-L200)
- [config/mail.php:1-200](file://config/mail.php#L1-L200)
- [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php:1-200](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php#L1-L200)
- [modules/Radio/Models/RadioStationHealthLog.php:1-200](file://modules/Radio/Models/RadioStationHealthLog.php#L1-L200)

## Conclusion
By aligning environment configuration, secrets management, security hardening, performance tuning, monitoring, and operational procedures with the application’s configuration and modules, Stream XLocal can be deployed reliably in production. Focus on robust queue workers, efficient caching, structured logging, and proactive monitoring to maintain high availability and performance.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Server Requirements and Web Server Configuration
- PHP extensions and versions must satisfy framework and package requirements declared in composer.json.
- Web server should route all requests to public/index.php and enforce HTTPS.
- For Apache, ensure .htaccess rewrite rules are active; for Nginx, configure fastcgi_pass to PHP-FPM and rewrite to index.php.

**Section sources**
- [composer.json:1-200](file://composer.json#L1-L200)
- [public/.htaccess:1-200](file://public/.htaccess#L1-L200)
- [public/index.php:1-200](file://public/index.php#L1-L200)

### Database Versions and Migrations
- Supported database engines and versions are determined by framework and packages; verify compatibility in composer.json and documentation.
- Ensure migrations are applied during provisioning; include jobs and cache tables.

**Section sources**
- [composer.json:1-200](file://composer.json#L1-L200)
- [database/migrations/0001_01_01_000002_create_jobs_table.php:1-200](file://database/migrations/0001_01_01_000002_create_jobs_table.php#L1-L200)
- [database/migrations/0001_01_01_000001_create_cache_table.php:1-200](file://database/migrations/0001_01_01_000001_create_cache_table.php#L1-L200)

### Redis Setup Reference
- Refer to the provided Redis setup guide for configuration details and best practices.

**Section sources**
- [docs/redis-setup.md:1-200](file://docs/redis-setup.md#L1-L200)

### Backup Procedures and Disaster Recovery
- Back up database, storage/uploads, and configuration files regularly.
- Test restore procedures and verify data integrity.
- Maintain offsite backups and encrypt sensitive data at rest.

[No sources needed since this section provides general guidance]

### Update Management Strategies
- Use zero-downtime deployments: deploy new code, run migrations, warm caches, then switch traffic.
- Rollback plan: retain previous release artifacts and database schema compatibility.
- Feature flags and gradual rollout reduce risk.

[No sources needed since this section provides general guidance]

### Scaling and Load Balancing
- Horizontal scaling: run multiple application instances behind a load balancer.
- Shared state: use distributed cache and session stores.
- Queue scaling: increase worker count per node; distribute queues across nodes.

[No sources needed since this section provides general guidance]

### CDN Integration
- Serve static assets and media via CDN; configure origin pull and cache headers.
- Ensure signed URLs for private resources if applicable.

[No sources needed since this section provides general guidance]