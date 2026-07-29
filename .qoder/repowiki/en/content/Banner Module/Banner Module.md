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
This document explains the Banner module advertising system, covering banner creation and management, targeting by location/time/audience segments, click tracking and analytics, front-end serving with performance optimization and caching, administrative scheduling and A/B testing support, reporting capabilities, integration examples, privacy considerations, ad blocking mitigation, and performance impact minimization. The content is derived from the repository’s Banner module implementation and related UI components.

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
- Targeting: Models and controllers apply filters (location, time windows, audience segments).
- Click tracking: Front controller records clicks into the click log model.
- Serving: Front controller returns eligible banners based on context and rules.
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
Client->>API : GET "/api/banners?context=..."
API->>Cache : Check cached eligible set
alt cache hit
Cache-->>API : Eligible banners
else cache miss
API->>Model : Query active banners with filters
Model-->>API : Eligible banners
API->>Cache : Store result with TTL
end
API-->>Client : JSON response
Client->>API : POST "/api/banners/{id}/click"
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
- Banner entity: Represents an advertisement unit with fields for creative, links, scheduling, targeting, and variants.
- Click log entity: Records user interactions for analytics.
- Migration: Defines tables and indexes to support efficient querying and filtering.

```mermaid
erDiagram
BANNERS {
int id PK
string title
text body_or_html
string link_url
datetime starts_at
datetime ends_at
json targeting_rules
enum status
float weight
string variant_id
}
BANNER_CLICK_LOGS {
int id PK
int banner_id FK
string session_id
string ip_address
string user_agent
string referrer
string page_path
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
Save --> Schedule["Set Scheduling Rules"]
Schedule --> Target["Define Targeting Rules"]
Target --> Variants["Configure A/B Variants"]
Variants --> Publish["Publish/Unpublish"]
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

### Targeting Logic
Targeting supports:
- Location-based rules: Serve banners relevant to geographic regions.
- Time-based rules: Enforce start/end windows and priority ordering.
- Audience segments: Filter by user attributes or tags.

```mermaid
flowchart TD
Entry(["Serve Request"]) --> LoadRules["Load Banner Rules"]
LoadRules --> CheckTime{"Within schedule?"}
CheckTime --> |No| Skip["Skip Banner"]
CheckTime --> |Yes| CheckLocation{"Matches location?"}
CheckLocation --> |No| Skip
CheckLocation --> |Yes| CheckSegment{"Matches audience segment?"}
CheckSegment --> |No| Skip
CheckSegment --> |Yes| Rank["Rank by weight/priority"]
Rank --> Select["Select top candidate(s)"]
Select --> Return(["Return eligible banners"])
```

**Diagram sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)

**Section sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)

### Click Tracking and Analytics
- Click events are recorded with contextual metadata for attribution.
- Analytics dashboard aggregates counts and trends.
- Campaign performance measured via impressions and clicks per banner or variant.

```mermaid
classDiagram
class Banner {
+id
+title
+link_url
+starts_at
+ends_at
+targeting_rules
+status
+weight
+variant_id
}
class BannerClickLog {
+id
+banner_id
+session_id
+ip_address
+user_agent
+referrer
+page_path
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

### A/B Testing Support
- Variants: Banners can be split into multiple variants identified by variant identifiers.
- Allocation: Weight or randomization selects which variant to serve.
- Measurement: Analytics differentiate performance by variant.

```mermaid
flowchart TD
Start(["Request"]) --> LoadVariants["Load Active Variants"]
LoadVariants --> Assign["Assign Variant by Weight"]
Assign --> Serve["Serve Selected Variant"]
Serve --> Track["Track Variant Clicks"]
Track --> Analyze["Analyze Variant Performance"]
```

**Diagram sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)

**Section sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)

### Practical Integration Examples
- Integrating into page layouts:
  - Place the banner slider component in desired layout sections.
  - Ensure locale strings are available for labels and tooltips.
- Setting up targeting rules:
  - Define location constraints and time windows in the admin interface.
  - Use audience segments to refine delivery.
- Analyzing campaign results:
  - Open the analytics page to view impressions and clicks.
  - Compare variant performance and adjust weights accordingly.

[No sources needed since this section provides general guidance]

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

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- No banners displayed:
  - Verify scheduling windows and status flags.
  - Confirm targeting rules match current context.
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
The Banner module provides a complete advertising system with robust creation, management, targeting, click tracking, and analytics. Its modular design separates concerns across controllers, models, and front-end components, enabling scalable serving and reporting. By applying caching, lightweight payloads, and careful indexing, the system maintains strong performance while supporting advanced features like A/B testing and multi-segment targeting.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Privacy Considerations
- Minimize personal data collection; prefer session identifiers over persistent IDs.
- Provide opt-out mechanisms and honor user preferences.
- Anonymize IP addresses where feasible and retain logs for limited periods.

[No sources needed since this section provides general guidance]

### Ad Blocking Mitigation
- Serve banners via first-party endpoints rather than third-party domains.
- Use inline or same-origin assets to avoid common blocklists.
- Offer graceful fallbacks when ads are blocked.

[No sources needed since this section provides general guidance]

### Testing
- Feature tests validate core flows such as listing, creating, and serving banners.
- Use test fixtures to simulate various targeting scenarios and click events.

**Section sources**
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)