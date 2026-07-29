# Session Management

<cite>
**Referenced Files in This Document**
- [session.php](file://config/session.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [app.blade.php](file://resources/views/app.blade.php)
- [web.php](file://routes/web.php)
- [settings.php](file://routes/settings.php)
- [admin.php](file://routes/admin.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [cache.php](file://config/cache.php)
- [queue.php](file://config/queue.php)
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
This document explains how Stream XLocal manages sessions across the Laravel backend and Inertia.js frontend. It covers session configuration, storage drivers, security settings, Inertia state persistence, appearance/theme persistence via sessions and cookies, custom middleware patterns, feature flags, user preferences, lifecycle and garbage collection, performance optimization, cross-domain handling, mobile app considerations, and security best practices to prevent hijacking and ensure secure cookie configuration.

## Project Structure
Stream XLocal uses a standard Laravel stack with Inertia.js for server-driven rendering and client-side interactivity. Session-related concerns are primarily handled by:
- Laravel session configuration and middleware pipeline
- Inertia request handling and shared data
- Appearance/theme service and middleware
- Frontend composables that persist preferences

```mermaid
graph TB
Client["Browser / Mobile App"] --> Routes["Routes (web.php, admin.php, settings.php)"]
Routes --> Middleware["HTTP Middleware<br/>HandleInertiaRequests<br/>HandleAppearance"]
Middleware --> Controllers["Controllers"]
Controllers --> Services["ThemeService"]
Services --> Session["Laravel Session Store"]
Session --> Storage["Session Driver<br/>File/Redis/Database"]
Controllers --> Inertia["Inertia Response"]
Inertia --> Client
```

**Diagram sources**
- [web.php](file://routes/web.php)
- [admin.php](file://routes/admin.php)
- [settings.php](file://routes/settings.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [session.php](file://config/session.php)

**Section sources**
- [session.php](file://config/session.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [app.blade.php](file://resources/views/app.blade.php)
- [web.php](file://routes/web.php)
- [admin.php](file://routes/admin.php)
- [settings.php](file://routes/settings.php)

## Core Components
- Laravel session configuration: driver selection, cookie settings, lifetime, secure transmission, and domain scoping.
- Inertia middleware: shares persistent data and merges session state into responses.
- Appearance middleware and service: reads/writes theme and appearance preferences using sessions and/or cookies.
- Frontend composables: read/write appearance preferences and synchronize with server state.

Key responsibilities:
- Maintain per-user or per-device session state securely.
- Persist non-sensitive UI preferences efficiently (cookies or short-lived sessions).
- Expose necessary state to Inertia pages without overloading payloads.

**Section sources**
- [session.php](file://config/session.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)

## Architecture Overview
The session architecture integrates Laravel’s session store with Inertia’s response pipeline and frontend composables.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Router as "Routes"
participant MW as "Middleware Pipeline"
participant InertiaMW as "HandleInertiaRequests"
participant Ctrl as "Controller"
participant Svc as "ThemeService"
participant Store as "Session Store"
participant Resp as "Inertia Response"
Browser->>Router : HTTP Request
Router->>MW : Apply middleware
MW->>InertiaMW : Initialize Inertia context
InertiaMW->>Ctrl : Dispatch controller action
Ctrl->>Svc : Read/Write preferences
Svc->>Store : Get/Set session data
Store-->>Svc : Preference value
Svc-->>Ctrl : Result
Ctrl-->>Resp : Build Inertia response
Resp-->>Browser : HTML + Shared State
Browser->>Browser : Composables update UI
```

**Diagram sources**
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [session.php](file://config/session.php)

## Detailed Component Analysis

### Laravel Session Configuration
- Driver selection: file, redis, database, or memcached. Choose based on deployment scale and persistence needs.
- Cookie settings: name, path, domain, secure flag, SameSite policy, http-only, and max-age.
- Lifetime and garbage collection: lifetime in minutes, probability and interval for GC runs.
- Secure transmission: HTTPS-only cookies and CSRF protection integration.
- Cross-domain behavior: same-site policies and CORS configuration impact cookie sharing.

Recommendations:
- Use Redis for high-concurrency environments.
- Set secure=true and SameSite=Lax or Strict depending on cross-origin needs.
- Keep session size small; offload large preferences to cookies or cache.

**Section sources**
- [session.php](file://config/session.php)

### Inertia.js Session Handling and State Persistence
- HandleInertiaRequests middleware merges session-derived data into Inertia’s shared state.
- Avoid putting heavy objects in shared state; prefer lightweight keys and fetch details on demand.
- Use Inertia’s form submission to keep session updates consistent with page state.

Best practices:
- Share only what is needed for initial render.
- Debounce frequent updates to reduce payload size.
- Validate and sanitize all session values before exposing to the client.

**Section sources**
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

### Appearance/Theme Persistence Using Sessions and Cookies
- HandleAppearance middleware reads current theme/appearance from session or cookies and injects it into the request context.
- ThemeService centralizes preference logic, supporting both session-backed and cookie-backed storage.
- Frontend composables use localStorage for immediate UI changes and sync with server via API calls when needed.

Flow overview:
- On each request, middleware determines theme from session/cookie.
- Controller or service writes new preferences to session/cookie.
- Inertia response includes updated shared state if required.
- Frontend composable persists choice locally and reflects changes instantly.

```mermaid
flowchart TD
Start(["Request Received"]) --> CheckCookie["Check Cookie for Theme"]
CheckCookie --> CookieFound{"Cookie Found?"}
CookieFound --> |Yes| LoadFromCookie["Load Theme from Cookie"]
CookieFound --> |No| CheckSession["Check Session for Theme"]
CheckSession --> SessionFound{"Session Found?"}
SessionFound --> |Yes| LoadFromSession["Load Theme from Session"]
SessionFound --> |No| DefaultTheme["Use Default Theme"]
LoadFromCookie --> ApplyTheme["Apply Theme to Context"]
LoadFromSession --> ApplyTheme
DefaultTheme --> ApplyTheme
ApplyTheme --> End(["Response Built"])
```

**Diagram sources**
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)

**Section sources**
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)

### Custom Session Middleware Example Pattern
A typical custom middleware pattern:
- Bootstraps session for the request.
- Reads/writes feature flags or user preferences.
- Injects flags into request scope or Inertia shared state.
- Ensures idempotent operations and avoids blocking I/O.

Guidelines:
- Keep middleware fast; avoid heavy computations.
- Cache frequently accessed flags in memory where appropriate.
- Log critical decisions for auditability.

**Section sources**
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

### Session-Based Feature Flags
- Store feature flags in session keyed by user or device.
- Provide a service layer to evaluate flags consistently across controllers and views.
- Combine with Inertia shared state to pre-render feature-dependent UI.

Considerations:
- Flag expiration aligned with session lifetime.
- A/B testing requires stable assignment within session.
- Rollouts can be toggled centrally and propagated via session refresh endpoints.

**Section sources**
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

### User Preference Storage Strategy
- Non-sensitive preferences (theme, language, layout) can be stored in cookies for quick access and reduced server load.
- Sensitive or complex preferences should be stored in session or database.
- Prefer small payloads; split large preference sets into multiple keys.

Synchronization:
- Frontend caches preferences in localStorage for instant UI updates.
- Backend persists authoritative state in session/cookie/database.
- Resolve conflicts deterministically (e.g., server wins on first load, then local until explicit save).

**Section sources**
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)

### Session Lifecycle and Garbage Collection
- Session creation occurs on first write or authentication.
- Lifetime controls expiry; inactive sessions are eligible for garbage collection.
- GC probability and interval determine cleanup frequency; tune based on traffic patterns.
- For Redis, leverage TTL-based expiration and background eviction policies.

Optimization tips:
- Minimize session writes; batch updates where possible.
- Use immutable preference snapshots to reduce churn.
- Monitor session store metrics (size, latency, hit rate).

**Section sources**
- [session.php](file://config/session.php)
- [cache.php](file://config/cache.php)
- [queue.php](file://config/queue.php)

### Cross-Domain Session Handling
- SameSite cookie policy affects cross-origin requests; Lax allows top-level navigations, Strict blocks most cross-site requests.
- For APIs consumed by different domains, consider bearer tokens instead of cookies.
- Configure CORS carefully to allow credentials only when necessary.

Mobile apps:
- Prefer token-based auth for native/mobile clients.
- If using cookies, ensure proper domain/path and secure flags.
- Handle offline scenarios gracefully; do not rely solely on session availability.

**Section sources**
- [session.php](file://config/session.php)

### Security Considerations
- Hijacking prevention:
  - Regenerate session ID after login and privilege escalation.
  - Bind sessions to user agent fingerprinting where feasible.
  - Enforce HTTPS-only cookies and strong SameSite policies.
- Secure cookie configuration:
  - Set secure, httpOnly, and appropriate SameSite values.
  - Limit cookie size and sensitive data exposure.
- CSRF protection:
  - Ensure CSRF tokens are validated for state-changing requests.
  - Integrate with Inertia’s request handling to maintain token validity.

**Section sources**
- [session.php](file://config/session.php)

## Dependency Analysis
The session subsystem depends on configuration, middleware, services, and frontend composables.

```mermaid
graph LR
Config["session.php"] --> MW_Inertia["HandleInertiaRequests.php"]
Config --> MW_Appearance["HandleAppearance.php"]
MW_Appearance --> Service_Theme["ThemeService.php"]
MW_Inertia --> Controllers["Controllers"]
Service_Theme --> SessionStore["Session Store"]
Controllers --> InertiaResp["Inertia Response"]
InertiaResp --> Frontend["Composables<br/>useAppearance.ts<br/>useTheme.ts"]
```

**Diagram sources**
- [session.php](file://config/session.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)

**Section sources**
- [session.php](file://config/session.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)

## Performance Considerations
- Choose an efficient session driver (Redis recommended for high throughput).
- Reduce session payload size; avoid storing large objects.
- Cache frequently accessed preferences at the edge or in-memory.
- Batch writes and debounce client-side updates.
- Monitor session store latency and error rates; set alerts for anomalies.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Sessions not persisting across requests:
  - Verify session driver configuration and storage permissions.
  - Check cookie domain/path and SameSite settings.
- Inertia state not updating:
  - Ensure middleware merges session data into shared state.
  - Confirm client-side composables trigger updates correctly.
- Appearance not applied:
  - Inspect middleware order and precedence.
  - Validate cookie vs session fallback logic.
- High memory usage:
  - Audit session size and GC intervals.
  - Offload large data to cache or database.

**Section sources**
- [session.php](file://config/session.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)

## Conclusion
Stream XLocal’s session management combines Laravel’s robust session store with Inertia’s seamless state synchronization. By configuring secure cookies, optimizing storage drivers, and structuring middleware and services thoughtfully, you can deliver responsive, secure, and scalable user experiences. Follow the guidelines for cross-domain handling, mobile apps, and security best practices to protect sessions and maintain performance under load.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Appendix A: Key Files Reference
- Session configuration: [session.php](file://config/session.php)
- Inertia middleware: [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- Appearance middleware: [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- Theme service: [ThemeService.php](file://app/Services/ThemeService.php)
- Frontend composables: [useAppearance.ts](file://resources/js/composables/useAppearance.ts), [useTheme.ts](file://resources/js/composables/useTheme.ts)
- Settings page: [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- Blade entry: [app.blade.php](file://resources/views/app.blade.php)
- Routes: [web.php](file://routes/web.php), [admin.php](file://routes/admin.php), [settings.php](file://routes/settings.php)
- Service provider: [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- Cache and queue configs: [cache.php](file://config/cache.php), [queue.php](file://config/queue.php)

**Section sources**
- [session.php](file://config/session.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [app.blade.php](file://resources/views/app.blade.php)
- [web.php](file://routes/web.php)
- [admin.php](file://routes/admin.php)
- [settings.php](file://routes/settings.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [cache.php](file://config/cache.php)
- [queue.php](file://config/queue.php)