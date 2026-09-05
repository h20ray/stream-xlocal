# Module Development

<cite>
**Referenced Files in This Document**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Events/TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [modules/Radio/Events/MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [modules/Radio/Events/ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [app/Providers/AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [bootstrap/providers.php](file://bootstrap/providers.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [tests/Feature/Banner/BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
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
This document explains how to develop custom modules for Stream XLocal using the established modular architecture. It covers module structure, service provider registration, route organization, dependency injection, extension points (provider system and events), middleware development, packaging and distribution, and testing strategies for isolated and integration scenarios. The goal is to enable you to create new feature modules that integrate cleanly with the core application and other modules.

## Project Structure
Stream XLocal organizes features as modules under a shared directory. Each module encapsulates its own configuration, routes, controllers, models, migrations, services, and assets. A minimal module includes:
- A manifest file describing metadata
- A service provider to register routes, views, config, and bindings
- Route files grouped by area (web, api, admin, front, partner)
- Controllers organized by area
- Models and database migrations
- Optional services, actions, contracts, DTOs, jobs, notifications, and resources

```mermaid
graph TB
subgraph "Application"
App["AppServiceProvider"]
Boot["bootstrap/providers.php"]
RoutesWeb["routes/web.php"]
RoutesAdmin["routes/admin.php"]
end
subgraph "Modules"
CoreMod["Core Module<br/>CoreServiceProvider"]
BannerMod["Banner Module<br/>BannerServiceProvider"]
RadioMod["Radio Module<br/>RadioServiceProvider"]
end
Boot --> App
App --> CoreMod
App --> BannerMod
App --> RadioMod
RoutesWeb --> BannerMod
RoutesAdmin --> BannerMod
```

**Diagram sources**
- [app/Providers/AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [bootstrap/providers.php](file://bootstrap/providers.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [bootstrap/providers.php](file://bootstrap/providers.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)

## Core Components
- Module manifest: Declares module metadata and optional dependencies.
- Service providers: Bootstrap module functionality, register routes, views, config, and container bindings.
- Routing: Organized per area; each module can define web, api, admin, front, and partner routes.
- Dependency injection: Use constructor injection and container bindings via providers.
- Extension points: Contracts and managers for pluggable components; event system for decoupled communication.
- Middleware: Reusable request processing logic applied at controller or route level.

Key patterns observed across modules:
- Providers register routes and bind interfaces to implementations.
- Controllers are grouped by audience (Admin, Front, Partner).
- Actions encapsulate complex business operations.
- Events model domain changes and are dispatched from services/actions.
- Resources standardize API responses.

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)

## Architecture Overview
The module system follows a provider-driven bootstrap pattern. The application’s main provider orchestrates module discovery and registration. Each module exposes a provider that wires up routes, views, config, and container bindings. Pluggable subsystems use contracts and manager classes to allow multiple implementations. Events provide asynchronous decoupling between components.

```mermaid
classDiagram
class AppServiceProvider {
+register()
+boot()
}
class CoreServiceProvider {
+register()
+boot()
}
class BannerServiceProvider {
+register()
+boot()
}
class RadioServiceProvider {
+register()
+boot()
}
class ProviderContract {
<<interface>>
}
class ProviderManager {
+resolve(name)
+register(implementation)
}
class StationCreated {
+__construct(stationId)
}
CoreServiceProvider --> BannerServiceProvider : "auto-discovers"
CoreServiceProvider --> RadioServiceProvider : "auto-discovers"
CoreServiceProvider --> RewardServiceProvider : "auto-discovers"
CoreServiceProvider --> ProfileServiceProvider : "auto-discovers"
CoreServiceProvider --> PtcgServiceProvider : "auto-discovers"
CoreServiceProvider --> XPetServiceProvider : "auto-discovers"
RadioServiceProvider --> ProviderContract : "binds"
RadioServiceProvider --> ProviderManager : "registers"
RadioServiceProvider --> StationCreated : "dispatches"
```

**Diagram sources**
- [app/Providers/AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)

## Detailed Component Analysis

### Module Manifest and Metadata
- Purpose: Define module identity, version, description, and dependencies.
- Typical keys: name, version, description, depends (optional).
- Usage: Consumed by tooling and the core loader to manage lifecycle and ordering.

Practical guidance:
- Keep versions aligned with semantic versioning.
- Declare runtime dependencies on other modules when needed.
- Avoid hardcoding paths; rely on provider bootstrapping.

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Radio/module.json](file://modules/Radio/module.json)

### Service Provider Registration System
- Role: Central place to register routes, views, config, and container bindings.
- Patterns:
  - Register routes within area-specific files (web, api, admin, front, partner).
  - Bind interfaces to concrete implementations for extensibility.
  - Publish config and assets if needed.
- Ordering: Ensure dependent modules are loaded before consumers.

Examples in codebase:
- Core provider initializes shared services and registries.
- Feature providers wire their routes and bindings.

**Section sources**
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [bootstrap/providers.php](file://bootstrap/providers.php)

### Route Organization Within Modules
- Area-based routing:
  - Web routes for general access.
  - Admin routes for management UI.
  - Front routes for public-facing pages.
  - API routes for JSON endpoints.
  - Partner routes for partner dashboards.
- Controller grouping mirrors route areas for clarity.

Observed examples:
- Banner module defines web and api routes.
- Radio module defines web, api, front, and partner routes.

**Section sources**
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

### Dependency Injection Patterns
- Constructor injection in controllers, services, and actions.
- Container bindings in providers to resolve interfaces to implementations.
- Manager classes centralize resolution and strategy selection.

Observed patterns:
- Contract-based design for pluggable providers.
- Manager class resolves specific provider by name or strategy.

**Section sources**
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)

### Extension Points: Provider System
- Contracts define stable interfaces for external implementations.
- Managers coordinate multiple implementations and select appropriate ones.
- Providers implement contracts to extend behavior without modifying core.

Sequence of resolution:
- Request triggers action/service.
- Action/service delegates to manager.
- Manager resolves implementation via contract binding.
- Implementation performs work and returns result.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "PublicApiController"
participant Action as "CreateStationAction"
participant Manager as "ProviderManager"
participant Impl as "ProviderContract impl"
Client->>Controller : "POST /api/station"
Controller->>Action : "handle(request)"
Action->>Manager : "resolve('default')"
Manager-->>Action : "ProviderContract instance"
Action->>Impl : "create(data)"
Impl-->>Action : "result"
Action-->>Controller : "result"
Controller-->>Client : "JSON response"
```

**Diagram sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

**Section sources**
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)

### Extension Points: Event System
- Domain events represent significant state changes.
- Services/actions dispatch events after successful operations.
- Listeners react asynchronously to update caches, send notifications, or trigger side effects.

Flow example:
- Create station action persists data.
- Dispatches a “station created” event.
- Listeners handle notification, indexing, or analytics.

```mermaid
flowchart TD
Start(["Action Entry"]) --> Persist["Persist entity"]
Persist --> Success{"Persist success?"}
Success --> |No| ThrowErr["Throw validation/error"]
Success --> |Yes| Dispatch["Dispatch event"]
Dispatch --> End(["Return result"])
ThrowErr --> End
```

**Diagram sources**
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)

**Section sources**
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)

### Middleware Development for Request Processing
- Apply middleware at route or controller group level.
- Common responsibilities: authentication, authorization, request normalization, logging.
- For Inertia-based apps, consider handling requests and passing shared data to frontend.

Best practices:
- Keep middleware focused and composable.
- Return early on failures with appropriate status codes.
- Use request objects and validated input.

**Section sources**
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [routes/admin.php](file://routes/admin.php)

### Creating a New Module From Scratch
Step-by-step approach:
1. Create module directory and manifest with metadata.
2. Implement a service provider to register routes, views, config, and bindings.
3. Add route files for your target areas (web, api, admin, front, partner).
4. Implement controllers grouped by area.
5. Define models and migrations for persistence needs.
6. Integrate with existing services via DI and contracts where applicable.
7. Wire frontend pages/resources if needed.

Reference examples:
- Minimal module manifest and provider wiring.
- Route organization and controller placement.
- Model and migration conventions.

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)

### Registering Routes and Views
- Register routes in area-specific files and load them from the provider.
- Group routes by role or audience (admin, front, partner).
- For Inertia pages, ensure controllers return proper view payloads.

Example references:
- Web and API route definitions.
- Admin route groups and controller usage.

**Section sources**
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [routes/admin.php](file://routes/admin.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)

### Integrating With Existing Services
- Use contracts and managers to plug into existing systems.
- Bind your implementation to an interface in your provider.
- Resolve via manager or direct DI in controllers/services.

References:
- Contract definition and manager resolution.
- Example controller invoking action that uses manager.

**Section sources**
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)

### Module Packaging, Versioning, and Distribution
- Versioning: Follow semantic versioning in the manifest.
- Dependencies: Declare required modules and core compatibility.
- Distribution: Package as a standalone module repository or include in monorepo; ensure autoload and provider discovery are configured.
- Upgrades: Provide migration scripts and deprecation notices for breaking changes.

### Testing Approaches
- Unit tests: Test actions, services, and managers in isolation.
- Feature tests: Assert HTTP endpoints, route registration, and controller behavior.
- Integration tests: Validate interactions with database, events, and external providers.
- Isolation: Use test doubles for contracts and third-party integrations.

Reference example:
- Feature test exercising module endpoints and responses.

**Section sources**
- [tests/Feature/Banner/BannerTest.php](file://tests/Feature/Banner/BannerTest.php)

## Dependency Analysis
Module-level dependencies and coupling:
- Core module provides foundational services and registries used by others.
- Feature modules depend on core and optionally on each other via declared dependencies.
- Contracts and managers reduce coupling between consumers and implementations.

```mermaid
graph LR
Core["CoreServiceProvider"] --> MenuReg["MenuRegistry"]
Banner["BannerServiceProvider"] --> Core
Radio["RadioServiceProvider"] --> Core
Radio --> ProviderMgr["ProviderManager"]
Radio --> ProviderContract["ProviderContract"]
```

**Diagram sources**
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

**Section sources**
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

## Performance Considerations
- Lazy-load heavy services and only resolve when needed.
- Cache expensive computations and avoid N+1 queries in controllers.
- Prefer bulk operations and efficient Eloquent queries.
- Use queues for long-running tasks like discovery or metadata fetching.
- Minimize middleware overhead; keep checks fast and early-exit on failures.

## Troubleshooting Guide
Common issues and resolutions:
- Routes not found: Verify route files are registered in the module provider and correct area groups.
- Missing bindings: Ensure interfaces are bound to implementations in the provider.
- Migration conflicts: Check timestamps and names; run migrations in order.
- Event listeners not firing: Confirm listeners are registered and events are dispatched after successful operations.
- Inertia payload errors: Validate controller returns expected shape for frontend consumption.

**Section sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

## Conclusion
By following the provider-driven module architecture, organizing routes by area, leveraging contracts and managers for extensibility, and using events for decoupled communication, you can build robust, maintainable modules for Stream XLocal. Adhering to these patterns ensures clean separation of concerns, predictable dependency resolution, and scalable growth of features.

## Appendices

### Quick Checklist for New Modules
- Create manifest with metadata and dependencies.
- Implement provider to register routes, views, config, and bindings.
- Add area-specific route files and controllers.
- Define models and migrations as needed.
- Integrate via contracts/managers for pluggability.
- Write unit and feature tests.
- Document configuration options and upgrade steps.
