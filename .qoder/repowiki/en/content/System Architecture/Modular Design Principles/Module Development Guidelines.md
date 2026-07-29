# Module Development Guidelines

<cite>
**Referenced Files in This Document**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Models/BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Core/module.json](file://modules/Core/module.json)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Radio/Http/Requests/Admin/CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [routes/admin.php](file://routes/admin.php)
- [routes/web.php](file://routes/web.php)
- [app/Http/Controllers/Controller.php](file://app/Http/Controllers/Controller.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [tests/Feature/Banner/BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
- [tests/Feature/Radio/RadioCMSTest.php](file://tests/Feature/Radio/RadioCMSTest.php)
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
This document provides step-by-step guidelines for creating new modules in Stream XLocal following established patterns and best practices. It covers directory structure setup, service provider implementation, route organization, database migrations, controller development, module configuration (module.json), naming conventions, coding standards, testing strategies, deployment considerations, and integration with existing application features such as admin interfaces, API endpoints, and database operations. The guidance is grounded in the existing Banner and Radio modules and core infrastructure.

## Project Structure
Stream XLocal uses a feature-based modular architecture under the modules directory. Each module encapsulates its own:
- Configuration files
- Database migrations and seeders
- HTTP layer (controllers, requests, resources)
- Models
- Service providers
- Routes (web, api, front, partner)
- Optional actions, jobs, events, services, contracts, DTOs, notifications

Example module directories:
- modules/Banner
- modules/Radio
- modules/Core

The root routes/admin.php and routes/web.php integrate module routes into the application. Frontend pages are organized under resources/js/pages by feature area.

```mermaid
graph TB
subgraph "Modules"
B["Banner Module"]
R["Radio Module"]
C["Core Module"]
end
subgraph "Application"
A["App Controllers"]
M["Middleware"]
RT["Root Routes<br/>admin.php / web.php"]
end
subgraph "Frontend"
FE_B["resources/js/pages/banner/*"]
FE_R["resources/js/pages/radio/*"]
end
B --> RT
R --> RT
C --> RT
RT --> A
A --> M
FE_B --> RT
FE_R --> RT
```

**Diagram sources**
- [routes/admin.php](file://routes/admin.php)
- [routes/web.php](file://routes/web.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Core/module.json](file://modules/Core/module.json)
- [routes/admin.php](file://routes/admin.php)
- [routes/web.php](file://routes/web.php)

## Core Components
Key building blocks for any module:
- module.json: metadata and optional registration hooks
- ServiceProvider: bootstraps routes, views, policies, config, and publishes assets/migrations
- Models: Eloquent models representing domain entities
- Migrations: schema definitions and updates
- Controllers: Admin and Front controllers handling HTTP requests
- Requests: Form request validation classes
- Resources: API resource transformers
- Actions/Jobs/Events: Encapsulated business logic, background tasks, and event-driven flows
- Services: Reusable domain services
- Contracts: Interfaces for pluggable providers or strategies
- DTOs: Data transfer objects for structured payloads
- Notifications: User-facing alerts
- Routes: Scoped route files (web.php, api.php, front.php, partner.php)

Naming conventions:
- Module names: PascalCase (e.g., Banner, Radio)
- Directory names: Match module name
- Classes: PascalCase, single-responsibility
- Files: snake_case for migrations, kebab-case for JS components
- Route groups: prefix by role (admin, front, partner)
- Model names: singular PascalCase; table names: plural snake_case

Coding standards:
- Use form requests for validation
- Use API resources for serialization
- Prefer actions/services for complex logic
- Emit events for side effects
- Keep controllers thin
- Follow Laravel best practices documented in the repository’s skill rules

**Section sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Models/BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Radio/Http/Requests/Admin/CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)

## Architecture Overview
The module system integrates with the application through service providers and route files. Root routes include module routes, which are then dispatched to controllers. Controllers use models, services, and resources to handle requests and return responses. Frontend pages call API endpoints and render Inertia/Vue pages.

```mermaid
sequenceDiagram
participant Client as "Browser"
participant Router as "Root Routes<br/>admin.php/web.php"
participant ModProv as "Module Provider"
participant Ctrl as "Admin Controller"
participant Action as "Action/Service"
participant DB as "Eloquent Model"
participant Res as "API Resource"
participant FE as "Vue Page"
Client->>Router : "GET /admin/banners"
Router->>ModProv : "Register module routes"
ModProv-->>Router : "Routes loaded"
Router->>Ctrl : "Dispatch to BannerController@index"
Ctrl->>Action : "Fetch banners via action/service"
Action->>DB : "Query banners"
DB-->>Action : "Collection"
Action-->>Ctrl : "Data"
Ctrl->>Res : "Transform to resource"
Res-->>Client : "JSON response"
Client->>FE : "Inertia page loads"
FE->>Router : "API calls"
Router->>Ctrl : "Handle API"
Ctrl-->>FE : "Response data"
```

**Diagram sources**
- [routes/admin.php](file://routes/admin.php)
- [routes/web.php](file://routes/web.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)

## Detailed Component Analysis

### Module Registration and Bootstrap
- Implement a ServiceProvider per module to register routes, views, config, and publishable assets/migrations.
- Use the Core module’s MenuRegistry to integrate navigation items from modules.

```mermaid
classDiagram
class BannerServiceProvider {
+register()
+boot()
}
class RadioServiceProvider {
+register()
+boot()
}
class CoreServiceProvider {
+register()
+boot()
}
class MenuRegistry {
+registerItem(name, label, route, icon)
}
BannerServiceProvider --> MenuRegistry : "optional menu registration"
RadioServiceProvider --> MenuRegistry : "optional menu registration"
CoreServiceProvider --> MenuRegistry : "provides registry"
```

**Diagram sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)

**Section sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)

### Routing Organization
- Place module routes in dedicated files: web.php, api.php, front.php, partner.php.
- Group routes by role and scope using prefixes and middleware.
- Integrate module routes via root route files.

```mermaid
flowchart TD
Start(["Route Request"]) --> CheckRole{"Path starts with /admin?"}
CheckRole --> |Yes| LoadAdmin["Load routes/admin.php"]
CheckRole --> |No| CheckFront{"Path starts with /api?"}
CheckFront --> |Yes| LoadApi["Load routes/api.php"]
CheckFront --> |No| LoadWeb["Load routes/web.php"]
LoadAdmin --> Dispatch["Dispatch to Admin Controller"]
LoadApi --> Dispatch
LoadWeb --> Dispatch
Dispatch --> End(["Response"])
```

**Diagram sources**
- [routes/admin.php](file://routes/admin.php)
- [routes/web.php](file://routes/web.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Routes/web.php](file://modules/Radio/Routes/web.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)

**Section sources**
- [routes/admin.php](file://routes/admin.php)
- [routes/web.php](file://routes/web.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Routes/web.php](file://modules/Radio/Routes/web.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)

### Database Migrations and Models
- Create migration files under Database/Migrations with descriptive timestamps and names.
- Define tables and relationships; add indexes where appropriate.
- Implement Eloquent models with casts, guards, and relationships.

```mermaid
erDiagram
BANNERS {
int id PK
string title
text description
string url
datetime published_at
timestamp created_at
timestamp updated_at
}
BANNER_CLICK_LOGS {
int id PK
int banner_id FK
string ip_address
string user_agent
timestamp clicked_at
}
RADIO_STATIONS {
int id PK
string name
string url
enum status
timestamp created_at
timestamp updated_at
}
BANNERS ||--o{ BANNER_CLICK_LOGS : "has many"
```

**Diagram sources**
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Models/BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Models/BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Controllers and Validation
- Organize controllers by audience: Admin and Front.
- Use form requests for validation and authorization checks.
- Return API resources for consistent JSON structures.

```mermaid
classDiagram
class BaseController {
+authorize()
+validate()
}
class AdminBannerController {
+index()
+store()
+update()
+destroy()
}
class FrontBannerController {
+list()
+show()
}
class CreateStationRequest {
+rules()
+messages()
}
class StationResource {
+toArray(request)
}
BaseController <|-- AdminBannerController
BaseController <|-- FrontBannerController
AdminBannerController --> CreateStationRequest : "uses"
AdminBannerController --> StationResource : "returns"
```

**Diagram sources**
- [app/Http/Controllers/Controller.php](file://app/Http/Controllers/Controller.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Radio/Http/Requests/Admin/CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

**Section sources**
- [app/Http/Controllers/Controller.php](file://app/Http/Controllers/Controller.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Radio/Http/Requests/Admin/CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

### Business Logic: Actions, Jobs, Events
- Encapsulate complex operations in Actions.
- Offload long-running tasks to Jobs.
- Emit Events to decouple side effects and notify other parts of the system.

```mermaid
sequenceDiagram
participant Ctrl as "Admin Controller"
participant Action as "CreateStationAction"
participant Job as "DiscoverStationJob"
participant Event as "StationCreated"
participant DB as "RadioStation Model"
Ctrl->>Action : "handle(createDto)"
Action->>DB : "Persist station"
Action->>Event : "Dispatch StationCreated"
Action->>Job : "Dispatch DiscoverStationJob"
Event-->>Ctrl : "Side effects handled elsewhere"
Job-->>Ctrl : "Background discovery completes"
```

**Diagram sources**
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Admin Interface Integration
- Add admin routes and controllers under Admin namespace.
- Protect admin routes with EnsureUserIsAdmin middleware.
- Register navigation entries via MenuRegistry if needed.

```mermaid
flowchart TD
A["Admin Login"] --> B["Access /admin/*"]
B --> C["EnsureUserIsAdmin Middleware"]
C --> D["Admin Controller"]
D --> E["Render Vue Page<br/>resources/js/pages/banner/Banners.vue"]
E --> F["Call API Endpoints"]
F --> G["Admin Controller -> Resource"]
```

**Diagram sources**
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [routes/admin.php](file://routes/admin.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)

**Section sources**
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [routes/admin.php](file://routes/admin.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)

### Frontend Pages and API Consumption
- Place Vue pages under resources/js/pages/<feature>.
- Use Inertia to bridge backend controllers and frontend pages.
- Call API endpoints for data fetching and mutations.

```mermaid
sequenceDiagram
participant FE as "Banners.vue"
participant Router as "Inertia Router"
participant API as "Backend API"
participant Ctrl as "Admin BannerController"
participant Res as "BannerResource"
FE->>Router : "navigate('/admin/banners')"
Router->>Ctrl : "GET /admin/banners"
Ctrl->>Res : "Transform data"
Res-->>Router : "JSON payload"
Router-->>FE : "Props for component"
FE->>API : "POST /api/banners"
API->>Ctrl : "Store handler"
Ctrl-->>FE : "Success response"
```

**Diagram sources**
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

**Section sources**
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

### Practical Example: Creating a Complete Feature Module
Step-by-step guide:
1. Create module directory: modules/YourModule
2. Add module.json with metadata and optional registration hooks
3. Implement YourModuleServiceProvider to register routes, views, config, and publishables
4. Create migrations under Database/Migrations and define schema
5. Implement Models with relationships and casts
6. Create Admin and Front controllers under Http/Controllers
7. Add form requests under Http/Requests for validation
8. Add API resources under Http/Resources for serialization
9. Define routes in Routes/web.php and Routes/api.php
10. Integrate admin UI: ensure routes are protected and registered
11. Build Vue pages under resources/js/pages/your-module
12. Write tests under tests/Feature/YourModule
13. Deploy: run migrations, clear caches, rebuild assets

Best practices:
- Keep controllers thin; delegate to Actions/Services
- Use Events for side effects and Jobs for heavy work
- Use Resources for consistent API responses
- Follow naming conventions and coding standards

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)

## Dependency Analysis
Modules depend on:
- Application routing and middleware
- Core services like MenuRegistry
- Database layer via Eloquent models
- Frontend pages via Inertia and API endpoints

```mermaid
graph TB
App["Application"]
MW["Middleware<br/>EnsureUserIsAdmin"]
MR["MenuRegistry"]
B["Banner Module"]
R["Radio Module"]
DB["Database"]
FE["Frontend Pages"]
App --> MW
App --> B
App --> R
B --> MR
R --> MR
B --> DB
R --> DB
FE --> App
```

**Diagram sources**
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)

**Section sources**
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)

## Performance Considerations
- Use eager loading for related models to avoid N+1 queries.
- Index frequently queried columns in migrations.
- Cache expensive computations and list endpoints when appropriate.
- Offload heavy tasks to queues using Jobs.
- Minimize API payload size with Resources and selective fields.
- Optimize frontend asset loading and code splitting.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Module not loading: verify ServiceProvider registration and module.json presence
- Routes not found: check route file inclusion and prefixes
- Authorization failures: ensure admin routes use EnsureUserIsAdmin middleware
- Migration errors: confirm migration filenames and timestamps; run migrate:fresh in local environments
- API serialization issues: validate Resource transformations and model attributes
- Frontend data mismatches: inspect Inertia props and API responses

Testing strategies:
- Feature tests for controllers and endpoints
- Unit tests for Actions, Services, and Jobs
- Browser tests for admin workflows
- Assertions on database state and events dispatched

**Section sources**
- [tests/Feature/Banner/BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
- [tests/Feature/Radio/RadioCMSTest.php](file://tests/Feature/Radio/RadioCMSTest.php)

## Conclusion
By following these guidelines, you can create well-structured, maintainable modules that integrate seamlessly with Stream XLocal’s architecture. Adhering to naming conventions, coding standards, and separation of concerns ensures scalability and clarity. Use Actions, Jobs, and Events to keep controllers lean, and leverage Resources and form requests for robust APIs. Comprehensive testing and careful deployment steps will help deliver reliable features.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### module.json Requirements
- Include module metadata (name, version, description)
- Optionally specify registration hooks for menus, routes, or assets
- Keep it minimal and declarative

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Core/module.json](file://modules/Core/module.json)

### Deployment Checklist
- Run migrations and seeders
- Clear application cache and compiled views
- Rebuild frontend assets
- Verify admin access and API endpoints
- Monitor logs for errors and performance bottlenecks

[No sources needed since this section provides general guidance]