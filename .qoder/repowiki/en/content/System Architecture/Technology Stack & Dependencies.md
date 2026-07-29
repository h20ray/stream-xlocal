# Technology Stack & Dependencies

<cite>
**Referenced Files in This Document**
- [composer.json](file://composer.json)
- [package.json](file://package.json)
- [vite.config.ts](file://vite.config.ts)
- [tsconfig.json](file://tsconfig.json)
- [components.json](file://components.json)
- [bootstrap/app.php](file://bootstrap/app.php)
- [bootstrap/providers.php](file://bootstrap/providers.php)
- [config/fortify.php](file://config/fortify.php)
- [config/inertia.php](file://config/inertia.php)
- [config/cache.php](file://config/cache.php)
- [config/queue.php](file://config/queue.php)
- [config/database.php](file://config/database.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [resources/js/app.ts](file://resources/js/app.ts)
- [resources/js/types/index.ts](file://resources/js/types/index.ts)
- [resources/js/composables/useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [resources/js/components/ui/button/Button.vue](file://resources/js/components/ui/button/Button.vue)
- [resources/js/components/ui/input/Input.vue](file://resources/js/components/ui/input/Input.vue)
- [resources/js/components/ui/dialog/Dialog.vue](file://resources/js/components/ui/dialog/Dialog.vue)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [routes/web.php](file://routes/web.php)
- [database/migrations/0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Core Components](#core-components)
4. [Architecture Overview](#architecture-overview)
5. [Detailed Component Analysis](#detailed-component-analysis)
6. [Dependency Analysis](#dependency-analysis)
7. [Performance Considerations](#performance-considerations)
8. [Security Considerations](#security-considerations)
9. [Troubleshooting Guide](#troubleshooting-guide)
10. [Conclusion](#conclusion)

## Introduction
This document explains Stream XLocal’s technology stack and dependencies, focusing on how Laravel 11 (PHP), Fortify authentication, Vue.js 3 frontend, TypeScript, Tailwind CSS, and Vite integrate to deliver a modern, type-safe, and performant application. It also documents PHP ecosystem components such as Eloquent ORM, queue processing, caching strategies, and external API integrations, alongside JavaScript dependencies including the Vue Composition API, Inertia.js bridge, and UI component libraries. Version compatibility requirements, security considerations, and performance implications are included for each major choice.

## Project Structure
Stream XLocal follows a modular Laravel architecture with a Vue 3 + TypeScript frontend built via Vite and bridged through Inertia.js. The backend uses Fortify for authentication flows, Eloquent for data access, queues for background jobs, and cache drivers for performance. The frontend is organized into reusable UI components, composables, pages, layouts, and shared utilities.

```mermaid
graph TB
subgraph "Frontend"
A["Vue 3 + TypeScript"]
B["Vite Build Tool"]
C["Tailwind CSS"]
D["Inertia.js Bridge"]
end
subgraph "Backend"
E["Laravel 11 (PHP)"]
F["Fortify Authentication"]
G["Eloquent ORM"]
H["Queue Workers"]
I["Cache Layer"]
end
A --> D
B --> A
C --> A
D --> E
E --> F
E --> G
E --> H
E --> I
```

**Diagram sources**
- [composer.json:1-200](file://composer.json#L1-L200)
- [package.json:1-200](file://package.json#L1-L200)
- [vite.config.ts:1-200](file://vite.config.ts#L1-L200)
- [config/inertia.php:1-200](file://config/inertia.php#L1-L200)
- [config/fortify.php:1-200](file://config/fortify.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)

**Section sources**
- [composer.json:1-200](file://composer.json#L1-L200)
- [package.json:1-200](file://package.json#L1-L200)
- [vite.config.ts:1-200](file://vite.config.ts#L1-L200)
- [config/inertia.php:1-200](file://config/inertia.php#L1-L200)
- [config/fortify.php:1-200](file://config/fortify.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)

## Core Components
- Backend framework: Laravel 11 provides routing, middleware, service container, and configuration management.
- Authentication: Fortify implements login, registration, password reset, email verification, and two-factor authentication.
- Frontend: Vue 3 with Composition API and TypeScript for strong typing; Vite for fast builds; Tailwind CSS for utility-first styling.
- Integration: Inertia.js bridges server-side controllers and views with client-side Vue components without building an API layer.
- Data access: Eloquent ORM models and migrations define schema and relationships.
- Background processing: Queue system processes long-running tasks like health checks and metadata fetching.
- Caching: Cache driver configured for session and general caching to improve performance.

Key integration points:
- Bootstrap registers providers and services.
- Fortify actions customize user creation and password resets.
- Inertia configures request handling and response serialization.
- Vite compiles assets and integrates with Laravel’s asset pipeline.

**Section sources**
- [bootstrap/app.php:1-200](file://bootstrap/app.php#L1-L200)
- [bootstrap/providers.php:1-200](file://bootstrap/providers.php#L1-L200)
- [config/fortify.php:1-200](file://config/fortify.php#L1-L200)
- [config/inertia.php:1-200](file://config/inertia.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)
- [app/Providers/FortifyServiceProvider.php:1-200](file://app/Providers/FortifyServiceProvider.php#L1-L200)
- [app/Actions/Fortify/CreateNewUser.php:1-200](file://app/Actions/Fortify/CreateNewUser.php#L1-L200)
- [app/Actions/Fortify/ResetUserPassword.php:1-200](file://app/Actions/Fortify/ResetUserPassword.php#L1-L200)
- [resources/js/app.ts:1-200](file://resources/js/app.ts#L1-L200)
- [vite.config.ts:1-200](file://vite.config.ts#L1-L200)

## Architecture Overview
The application uses a hybrid SPA approach:
- Client requests are handled by Laravel routes and controllers.
- Controllers return Inertia responses that render Vue components.
- Authentication flows are managed by Fortify, which integrates with Laravel’s auth system.
- Background jobs run asynchronously via queues.
- External APIs (e.g., lyrics and artwork providers) are accessed from services and cached where appropriate.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Vite as "Vite Dev Server"
participant Inertia as "Inertia.js"
participant Laravel as "Laravel Router"
participant Controller as "Controller"
participant Fortify as "Fortify Actions"
participant DB as "Database (Eloquent)"
participant Queue as "Queue Worker"
participant Cache as "Cache Driver"
Browser->>Vite : Load app assets
Vite-->>Browser : Compiled JS/CSS
Browser->>Inertia : Navigate to page
Inertia->>Laravel : HTTP request
Laravel->>Controller : Route handler
Controller->>DB : Query models
DB-->>Controller : Results
Controller->>Cache : Read/write cache
Cache-->>Controller : Cached data
Controller->>Inertia : Render Vue component
Inertia-->>Browser : HTML + props
Note over Browser,Inertia : Authenticated via Fortify
Browser->>Laravel : Submit form (login/register)
Laravel->>Fortify : Authenticate/create/reset
Fortify-->>Laravel : Result
Laravel-->>Browser : Redirect or error
Controller->>Queue : Dispatch job (background)
Queue-->>Controller : Acknowledged
```

**Diagram sources**
- [routes/web.php:1-200](file://routes/web.php#L1-L200)
- [config/inertia.php:1-200](file://config/inertia.php#L1-L200)
- [config/fortify.php:1-200](file://config/fortify.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)
- [resources/js/app.ts:1-200](file://resources/js/app.ts#L1-L200)
- [vite.config.ts:1-200](file://vite.config.ts#L1-L200)

## Detailed Component Analysis

### PHP Framework and Runtime
- Laravel 11: Provides MVC structure, service container, routing, middleware, and configuration.
- Bootstrap files register core services and providers.
- Configuration files centralize database, cache, queue, and session settings.

Rationale:
- Laravel offers robust conventions, testing tools, and ecosystem packages.
- Strong typing and IDE support improve developer productivity.

Version compatibility:
- Ensure PHP version meets Laravel 11 requirements.
- Align extensions (e.g., OpenSSL, PDO, Mbstring, Tokenizer, XML, Ctype, JSON) with framework needs.

Security considerations:
- Use HTTPS, secure cookies, CSRF protection, and input validation.
- Keep dependencies updated via Composer.

Performance implications:
- Enable OPcache.
- Use eager loading and query optimization with Eloquent.
- Configure cache and queue appropriately for production.

**Section sources**
- [bootstrap/app.php:1-200](file://bootstrap/app.php#L1-L200)
- [bootstrap/providers.php:1-200](file://bootstrap/providers.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)

### Authentication with Fortify
- Fortify handles login, registration, password reset, email verification, and two-factor authentication.
- Custom actions allow extending user creation and password reset behavior.
- Two-factor setup and challenge flows are integrated into the frontend via composables.

Rationale:
- Fortify integrates seamlessly with Laravel’s auth system and supports modern features like passkeys and 2FA.

Version compatibility:
- Match Fortify version with Laravel 11.
- Ensure migration files for users and related tables exist.

Security considerations:
- Enforce strong passwords and rate limiting.
- Securely store secrets and use environment variables.
- Implement proper session and cookie policies.

Performance implications:
- Avoid heavy operations during authentication.
- Cache frequently accessed user attributes when safe.

**Section sources**
- [config/fortify.php:1-200](file://config/fortify.php#L1-L200)
- [app/Providers/FortifyServiceProvider.php:1-200](file://app/Providers/FortifyServiceProvider.php#L1-L200)
- [app/Actions/Fortify/CreateNewUser.php:1-200](file://app/Actions/Fortify/CreateNewUser.php#L1-L200)
- [app/Actions/Fortify/ResetUserPassword.php:1-200](file://app/Actions/Fortify/ResetUserPassword.php#L1-L200)
- [database/migrations/0001_01_01_000000_create_users_table.php:1-200](file://database/migrations/0001_01_01_000000_create_users_table.php#L1-L200)
- [resources/js/composables/useTwoFactorAuth.ts:1-200](file://resources/js/composables/useTwoFactorAuth.ts#L1-L200)

### Database and Eloquent ORM
- Migrations define schema for users, settings, and other entities.
- Eloquent models provide object-relational mapping and relationship definitions.

Rationale:
- Eloquent simplifies database interactions with expressive syntax and powerful querying.

Version compatibility:
- Ensure database driver matches configuration (MySQL, PostgreSQL, SQLite).
- Keep migrations aligned with model changes.

Security considerations:
- Use parameterized queries (default in Eloquent).
- Validate and sanitize inputs before persistence.

Performance implications:
- Use indexes strategically.
- Prefer eager loading to avoid N+1 queries.
- Utilize cache for read-heavy endpoints.

**Section sources**
- [database/migrations/0001_01_01_000000_create_users_table.php:1-200](file://database/migrations/0001_01_01_000000_create_users_table.php#L1-L200)
- [database/migrations/2026_07_15_033557_create_settings_table.php:1-200](file://database/migrations/2026_07_15_033557_create_settings_table.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)

### Queue Processing
- Jobs handle background tasks such as health checks and metadata fetching.
- Queue configuration defines connection, retry policies, and concurrency.

Rationale:
- Queues decouple time-consuming operations from request/response cycles.

Version compatibility:
- Choose a queue driver (database, Redis, SQS) compatible with deployment environment.

Security considerations:
- Validate job payloads.
- Limit job visibility and permissions.

Performance implications:
- Tune worker concurrency and batch sizes.
- Monitor queue latency and failures.

**Section sources**
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [modules/Radio/Jobs/HealthCheckJob.php:1-200](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L200)

### Caching Strategies
- Cache configuration selects driver (file, Redis, Memcached) and sets default TTLs.
- Services can cache expensive computations and external API responses.

Rationale:
- Caching reduces database load and improves response times.

Version compatibility:
- Ensure cache driver is available and properly configured.

Security considerations:
- Avoid caching sensitive data.
- Invalidate caches when underlying data changes.

Performance implications:
- Use cache tags or keys effectively.
- Monitor hit rates and memory usage.

**Section sources**
- [config/cache.php:1-200](file://config/cache.php#L1-L200)

### External API Integrations
- Services orchestrate calls to third-party APIs (e.g., lyrics providers, artwork resolvers).
- Managers coordinate multiple provider implementations and fallback strategies.

Rationale:
- Modular providers enable pluggable integrations and easier maintenance.

Version compatibility:
- Pin library versions to avoid breaking changes.
- Handle API versioning and deprecations.

Security considerations:
- Store API keys securely.
- Implement retries, timeouts, and circuit breakers.

Performance implications:
- Cache API responses where permissible.
- Use asynchronous jobs for non-critical fetches.

**Section sources**
- [modules/Radio/Services/MetadataService.php:1-200](file://modules/Radio/Services/MetadataService.php#L1-L200)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php:1-200](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php#L1-L200)

### Frontend: Vue.js 3, TypeScript, and Vite
- Vue 3 with Composition API organizes logic into reusable composables.
- TypeScript enforces types across components and pages.
- Vite accelerates development and production builds.

Rationale:
- Modern toolchain delivers fast feedback loops and strong typing.

Version compatibility:
- Align Vue, TypeScript, and Vite versions for compatibility.
- Ensure Node.js version meets Vite requirements.

Security considerations:
- Sanitize user-generated content before rendering.
- Avoid inline scripts and enforce CSP.

Performance implications:
- Leverage code splitting and lazy loading.
- Minimize bundle size and tree-shake unused code.

**Section sources**
- [resources/js/app.ts:1-200](file://resources/js/app.ts#L1-L200)
- [resources/js/types/index.ts:1-200](file://resources/js/types/index.ts#L1-L200)
- [vite.config.ts:1-200](file://vite.config.ts#L1-L200)
- [tsconfig.json:1-200](file://tsconfig.json#L1-L200)

### Inertia.js Bridge
- Inertia connects Laravel controllers to Vue components without building a separate API.
- Config file defines request handling, response serialization, and global props.

Rationale:
- Simplifies full-stack development while retaining SPA-like UX.

Version compatibility:
- Match Inertia server and client versions.
- Ensure Laravel middleware is registered.

Security considerations:
- Validate all incoming data in controllers.
- Protect routes with middleware.

Performance implications:
- Keep payload sizes small.
- Use partial reloads sparingly.

**Section sources**
- [config/inertia.php:1-200](file://config/inertia.php#L1-L200)
- [routes/web.php:1-200](file://routes/web.php#L1-L200)

### UI Component Library and Styling
- Tailwind CSS provides utility classes for rapid UI development.
- Reusable UI components encapsulate common patterns (buttons, inputs, dialogs).
- Component registry defines aliases and plugin options.

Rationale:
- Consistent design system and reduced boilerplate.

Version compatibility:
- Align Tailwind and component library versions.
- Ensure build tooling recognizes new components.

Security considerations:
- Avoid injecting untrusted styles.
- Sanitize dynamic class names.

Performance implications:
- Purge unused styles in production builds.
- Compress assets.

**Section sources**
- [components.json:1-200](file://components.json#L1-L200)
- [resources/js/components/ui/button/Button.vue:1-200](file://resources/js/components/ui/button/Button.vue#L1-L200)
- [resources/js/components/ui/input/Input.vue:1-200](file://resources/js/components/ui/input/Input.vue#L1-L200)
- [resources/js/components/ui/dialog/Dialog.vue:1-200](file://resources/js/components/ui/dialog/Dialog.vue#L1-L200)

### Authentication Flow Example (Login)
```mermaid
sequenceDiagram
participant User as "User"
participant Login as "Login Page (Vue)"
participant Inertia as "Inertia.js"
participant Fortify as "Fortify Controller"
participant Auth as "Laravel Auth"
participant Session as "Session Store"
User->>Login : Enter credentials
Login->>Inertia : POST /login
Inertia->>Fortify : Handle login
Fortify->>Auth : Attempt authentication
Auth-->>Fortify : Success/Failure
Fortify->>Session : Create session
Fortify-->>Inertia : Redirect to dashboard
Inertia-->>Login : Render Dashboard component
```

**Diagram sources**
- [resources/js/pages/auth/Login.vue:1-200](file://resources/js/pages/auth/Login.vue#L1-L200)
- [config/fortify.php:1-200](file://config/fortify.php#L1-L200)
- [config/inertia.php:1-200](file://config/inertia.php#L1-L200)

## Dependency Analysis
This section maps key dependencies and their roles across the stack.

```mermaid
graph LR
subgraph "PHP Dependencies"
L["Laravel 11"]
F["Fortify"]
E["Eloquent ORM"]
Q["Queue System"]
C["Cache Layer"]
end
subgraph "JS Dependencies"
V["Vue 3"]
T["TypeScript"]
VT["Vite"]
IN["Inertia.js"]
TW["Tailwind CSS"]
end
L --> F
L --> E
L --> Q
L --> C
V --> IN
VT --> V
TW --> V
T --> V
IN --> L
```

**Diagram sources**
- [composer.json:1-200](file://composer.json#L1-L200)
- [package.json:1-200](file://package.json#L1-L200)
- [config/inertia.php:1-200](file://config/inertia.php#L1-L200)
- [config/fortify.php:1-200](file://config/fortify.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/database.php:1-200](file://config/database.php#L1-L200)

**Section sources**
- [composer.json:1-200](file://composer.json#L1-L200)
- [package.json:1-200](file://package.json#L1-L200)

## Performance Considerations
- Backend:
  - Use eager loading and select only needed columns.
  - Enable query logging in development; disable in production.
  - Configure cache TTLs and invalidation strategies.
  - Tune queue workers and concurrency based on workload.
- Frontend:
  - Code-split routes and lazy-load heavy components.
  - Optimize images and assets; leverage browser caching.
  - Minimize re-renders using computed properties and watchers judiciously.
- Infrastructure:
  - Use CDN for static assets.
  - Enable HTTP/2 and gzip/brotli compression.
  - Monitor application metrics and logs.

[No sources needed since this section provides general guidance]

## Security Considerations
- Authentication:
  - Enforce strong password policies and rate limiting.
  - Enable two-factor authentication and secure recovery codes.
  - Use secure cookies and CSRF tokens.
- Data Protection:
  - Validate and sanitize all inputs.
  - Encrypt sensitive data at rest and in transit.
- Secrets Management:
  - Store API keys and credentials in environment variables.
  - Rotate secrets regularly.
- Frontend Hardening:
  - Apply Content Security Policy headers.
  - Avoid XSS by sanitizing outputs.
- Dependency Hygiene:
  - Regularly update packages and monitor advisories.
  - Use lockfiles and CI checks to prevent drift.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
- Authentication issues:
  - Verify Fortify configuration and migrations.
  - Check session and cookie settings.
  - Inspect Fortify action logs for errors.
- Queue problems:
  - Confirm queue driver connectivity and permissions.
  - Review failed jobs and retry policies.
  - Monitor worker logs for exceptions.
- Cache misbehavior:
  - Validate cache driver availability and storage paths.
  - Clear stale cache entries after updates.
- Frontend build errors:
  - Ensure Node.js and package versions match requirements.
  - Check Vite configuration and asset paths.
  - Validate TypeScript compilation and imports.

**Section sources**
- [config/fortify.php:1-200](file://config/fortify.php#L1-L200)
- [config/queue.php:1-200](file://config/queue.php#L1-L200)
- [config/cache.php:1-200](file://config/cache.php#L1-L200)
- [vite.config.ts:1-200](file://vite.config.ts#L1-L200)
- [tsconfig.json:1-200](file://tsconfig.json#L1-L200)

## Conclusion
Stream XLocal leverages a cohesive technology stack centered on Laravel 11, Fortify, Vue 3, TypeScript, Tailwind CSS, and Vite. This combination enables rapid development, strong typing, and high performance. Proper configuration of queues, caching, and external integrations ensures scalability and reliability. Adhering to security best practices and maintaining dependency hygiene will keep the application robust and future-proof.

[No sources needed since this section summarizes without analyzing specific files]