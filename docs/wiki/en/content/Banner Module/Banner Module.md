# Banner Module

<cite>
**Referenced Files in This Document**
- [module.json](file://modules/Banner/module.json)
- [banner.php](file://modules/Banner/Config/banner.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [BannerSlider.vue](file://resources/js/components/BannerSlider.vue)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [banner.json](file://resources/js/locales/en/banner.json)
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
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
This document explains the Banner module advertising system, covering banner creation and management, page-placement targeting with scheduling windows, click tracking and analytics, front-end serving with caching, and reporting capabilities. The content is derived from the repository’s Banner module implementation and related UI components.

## Project Structure
The Banner module is organized as a feature module with configuration, database migrations, HTTP controllers, models, resources, routes, and a service provider. Front-end pages and components provide the admin interface and client-side rendering.

```mermaid
graph TB
subgraph "Module"
Cfg["Config<br/>banner.php"]
Mig["Migration<br/>create_banners_table.php"]
Prov["Provider<br/>BannerServiceProvider.php"]
RWeb["Routes Web<br/>web.php"]
RApi["Routes API<br/>api.php"]
MAdmin["Admin Controller<br/>BannerController.php"]
MSettings["Admin Settings Controller<br/>BannerSettingsController.php"]
MFront["Front Controller<br/>BannerController.php"]
Res["Resource<br/>BannerResource.php"]
ModelB["Model<br/>Banner.php"]
ModelC["Model<br/>BannerClickLog.php"]
end
subgraph "Frontend"
PAdmin["Admin Pages<br/>Banners.vue / Analytics.vue / Settings.vue"]
CompSlider["Component<br/>BannerSlider.vue"]
CompOffline["Component<br/>OfflineBanner.vue"]
Locales["Locales<br/>banner.json"]
end
Cfg --> Prov
Mig --> Prov
RWeb --> MAdmin
RWeb --> MSettings
RApi --> MFront
MFront --> Res
MFront --> ModelB
MFront --> ModelC
MAdmin --> ModelB
MSettings --> ModelB
PAdmin --> RApi
CompSlider --> RApi
CompOffline --> RApi
Locales --> PAdmin
```

**Diagram sources**
- [module.json](file://modules/Banner/module.json)
- [banner.php](file://modules/Banner/Config/banner.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [BannerSlider.vue](file://resources/js/components/BannerSlider.vue)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [banner.json](file://resources/js/locales/en/banner.json)

**Section sources**
- [module.json](file://modules/Banner/module.json)
- [banner.php](file://modules/Banner/Config/banner.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [BannerSlider.vue](file://resources/js/components/BannerSlider.vue)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [banner.json](file://resources/js/locales/en/banner.json)

## Core Components
- Configuration: Module-level settings for banners are defined in the config file.
- Data model: Banners and click logs are represented by Eloquent models and persisted via migration.
- Controllers: Admin controllers manage CRUD and settings; front controller serves banners to clients.
- Resource: API responses are normalized through a resource class.
- Routes: Web routes expose admin endpoints; API routes serve front-facing banner data.
- Service Provider: Registers module routes, config, and any bindings.
- Front-end: Vue pages implement admin UI; components render banners on the site.

Key responsibilities:
- Creation and management: Admin controllers orchestrate validation, persistence, and listing.
- Placement and scheduling: Banners are assigned to page placements (`home`, `discover`) with optional `starts_at`/`ends_at` windows and a sort order.
- Click tracking: Front controller records clicks into the click log model.
- Serving: Front controller returns active banners for a placement from a short-lived cache.
- Reporting: Admin pages consume API to display analytics and campaign metrics.

**Section sources**
- [banner.php](file://modules/Banner/Config/banner.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [BannerSlider.vue](file://resources/js/components/BannerSlider.vue)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [banner.json](file://resources/js/locales/en/banner.json)

## Architecture Overview
The Banner module follows a layered architecture:
- Presentation layer: Vue admin pages and front-end components.
- Routing layer: Web routes for admin operations; API routes for client serving.
- Application layer: Controllers handle requests, orchestrate business logic, and enforce rules.
- Domain layer: Models encapsulate entities and relationships.
- Infrastructure layer: Database schema via migrations; storage for assets if needed.

```mermaid
sequenceDiagram
participant Client as "Client Browser"
participant API as "Front BannerController"
participant Model as "Banner Model"
participant Log as "BannerClickLog Model"
participant Cache as "Cache Layer"
Client->>API : GET "/api/v1/banners?page=home|discover"
API->>Cache : Check cache key banners.{page}
alt cache hit
Cache-->>API : Cached banner list
else cache miss
API->>Model : Query active banners for page (sort_order)
Model-->>API : Active banners
API->>Cache : Store result for banner.cache_ttl seconds
end
API-->>Client : JSON response
Client->>API : POST "/api/v1/banners/{id}/click"
API->>Log : Record click event
Log-->>API : Persisted
API-->>Client : Acknowledgement
```

**Diagram sources**
- [api.php](file://modules/Banner/Routes/api.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

## Detailed Component Analysis

### Data Model and Schema
- Banner entity: Represents an advertisement unit with creative image, link, page placement, sort order, activation flag, and an optional schedule.
- Click log entity: Records banner clicks with request context for analytics.
- Migration: Defines both tables and indexes for the serving and reporting queries.

```mermaid
erDiagram
BANNERS {
int id PK
string title
string image_url
string alt_text
string link_url
string link_target
json placement
int sort_order
boolean is_active
datetime starts_at
datetime ends_at
bigint click_count
}
BANNER_CLICK_LOGS {
int id PK
int banner_id FK
string page
string ip
string user_agent
string referer
timestamp clicked_at
}
BANNERS ||--o{ BANNER_CLICK_LOGS : "has many"
```

**Diagram sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

**Section sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

### Administrative Interface
- Banners management: Create, edit, list, and delete banners.
- Settings: Configure global banner behavior and defaults.
- Analytics: View impressions and clicks over time, filter by campaign or segment.

```mermaid
flowchart TD
Start(["Open Admin"]) --> List["List Banners"]
List --> Create["Create/Edit Banner"]
Create --> Save["Persist Changes"]
Save --> Schedule["Set Scheduling Window"]
Schedule --> Placement["Select Page Placements"]
Placement --> Publish["Activate/Deactivate"]
Publish --> Report["View Analytics"]
```

**Diagram sources**
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)

**Section sources**
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)

### Front-end Banner Serving
- Rendering component: Displays banners within page layouts.
- Offline fallback: Renders a minimal offline banner when network is unavailable.
- Integration points: Consumes API endpoints to fetch eligible banners and report clicks.

```mermaid
sequenceDiagram
participant Page as "Page Layout"
participant Slider as "BannerSlider.vue"
participant API as "Front BannerController"
participant Log as "BannerClickLog Model"
Page->>Slider : Mount component
Slider->>API : Fetch eligible banners
API-->>Slider : Return banners
Slider-->>Page : Render banners
Page->>Slider : User clicks banner
Slider->>API : POST click event
API->>Log : Record click
Log-->>API : Success
API-->>Slider : Acknowledge
```

**Diagram sources**
- [BannerSlider.vue](file://resources/js/components/BannerSlider.vue)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [api.php](file://modules/Banner/Routes/api.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

**Section sources**
- [BannerSlider.vue](file://resources/js/components/BannerSlider.vue)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [api.php](file://modules/Banner/Routes/api.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

### Placement and Scheduling Logic
Serving is driven by the `placement` JSON column, the `is_active` flag, and the schedule window:
- Placement matching: A banner appears only on pages included in its `placement` array (`home`, `discover`).
- Time windows: `starts_at`/`ends_at` bound when the banner is eligible (both nullable = always active).
- Ordering: Eligible banners are returned by `sort_order`, then `id`.

```mermaid
flowchart TD
Entry(["Serve Request"]) --> ValidatePage{"Page is home or discover?"}
ValidatePage --> |No| Empty["Return empty list"]
ValidatePage --> |Yes| Cache{"Cache hit for banners.{page}?"}
Cache --> |No| Query["Query active() + forPage(page) ordered by sort_order"]
Query --> Store["Cache result for banner.cache_ttl seconds"]
Cache --> |Yes| Return["Return banner list"]
Store --> Return
```

**Diagram sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)

**Section sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)

### Click Tracking and Analytics
- Click events are recorded with page, IP, user agent, and referer for attribution.
- The banner's `click_count` counter is incremented alongside the log row.
- Analytics dashboard aggregates counts and trends; a PDF report can be generated from the analytics page.

```mermaid
classDiagram
class Banner {
+id
+title
+image_url
+alt_text
+link_url
+link_target
+placement
+sort_order
+is_active
+starts_at
+ends_at
+click_count
}
class BannerClickLog {
+id
+banner_id
+page
+ip
+user_agent
+referer
+clicked_at
}
Banner "1" --> "many" BannerClickLog : "records clicks"
```

**Diagram sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

**Section sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)

### Configuration

Module behavior is configured in `modules/Banner/Config/banner.php` (key `banner`):

| Key                    | Default | Purpose                                                          |
| ---------------------- | ------- | ---------------------------------------------------------------- |
| `max_banners`          | 10      | Cap on stored/served banners; admin UI disables adding beyond it |
| `autoplay_interval_ms` | 5000    | Delay between automatic `BannerSlider.vue` transitions           |
| `transition`           | `fade`  | Slide transition style (`fade` or `slide`)                       |
| `cache_ttl`            | 60      | Seconds the public banner list is cached per placement           |

### Practical Integration Examples
- Integrating into page layouts:
  - Place the banner slider component in desired layout sections.
  - Ensure locale strings are available for labels and tooltips.
- Setting up placement and schedule:
  - Select page placements and optional start/end windows in the admin interface.
  - Order banners with `sort_order` and toggle `is_active` to control visibility.
- Analyzing campaign results:
  - Open the analytics page to view clicks and trends.
  - Export the report as PDF when needed.

## Dependency Analysis
The module depends on Laravel routing, Eloquent ORM, and Vue.js front-end components. The service provider wires routes and configuration.

```mermaid
graph TB
Provider["BannerServiceProvider"] --> RoutesWeb["web.php"]
Provider --> RoutesApi["api.php"]
Provider --> Config["banner.php"]
RoutesWeb --> AdminCtrl["Admin BannerController"]
RoutesWeb --> SettingsCtrl["BannerSettingsController"]
RoutesApi --> FrontCtrl["Front BannerController"]
FrontCtrl --> Resource["BannerResource"]
FrontCtrl --> ModelB["Banner"]
FrontCtrl --> ModelC["BannerClickLog"]
AdminCtrl --> ModelB
SettingsCtrl --> ModelB
VuePages["Banners.vue / Analytics.vue / Settings.vue"] --> RoutesApi
VueComp["BannerSlider.vue / OfflineBanner.vue"] --> RoutesApi
```

**Diagram sources**
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [BannerSlider.vue](file://resources/js/components/BannerSlider.vue)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)

**Section sources**
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [BannerSlider.vue](file://resources/js/components/BannerSlider.vue)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)

## Performance Considerations
- Caching: Cache eligible banner sets keyed by context parameters to reduce DB load.
- Lightweight payloads: Use the resource layer to return only necessary fields.
- Debounced clicks: Avoid excessive logging by batching or throttling click events.
- Lazy loading: Defer banner fetching until visible in viewport.
- Asset optimization: Serve optimized images and minified scripts for banner creatives.
- Indexing: Ensure database indexes on scheduled fields and status columns.

## Troubleshooting Guide
Common issues and resolutions:
- No banners displayed:
  - Verify scheduling windows (`starts_at`/`ends_at`) and the `is_active` flag.
  - Confirm the banner's `placement` array includes the requested page (`home` or `discover`).
- Clicks not recorded:
  - Check API endpoint availability and CORS settings.
  - Validate click payload structure and required fields.
- Slow page loads:
  - Enable caching for banner queries.
  - Reduce payload size via resource filtering.
- Admin errors:
  - Inspect request validation errors returned by controllers.
  - Review logs for database constraint violations.

**Section sources**
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

## Conclusion
The Banner module provides a complete advertising system with robust creation, management, placement-based serving, click tracking, and analytics. Its modular design separates concerns across controllers, models, and front-end components. Caching, lightweight payloads, and targeted indexes keep serving fast; the module deliberately stays simple — no variants, weights, or audience segmentation exist in the schema.

## Appendices

### Privacy Considerations
- Click logs store IP, user agent, and referer for attribution — keep this in mind when defining retention or anonymization policy.
- No user identifiers or sessions are recorded in `banner_click_logs`.

### Testing
- Feature tests validate core flows such as listing, creating, and serving banners.
- Use test fixtures to simulate various targeting scenarios and click events.

**Section sources**
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)