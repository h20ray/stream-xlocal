# Banner Management

<cite>
**Referenced Files in This Document**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [web.php (Banner routes)](file://modules/Banner/Routes/web.php)
- [api.php (Banner routes)](file://modules/Banner/Routes/api.php)
- [banner.php (config)](file://modules/Banner/Config/banner.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [module.json (Banner module)](file://modules/Banner/module.json)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [banner.json (en locale)](file://resources/js/locales/en/banner.json)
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
This document explains the banner management system, covering creation, editing, lifecycle management, image upload, link configuration, scheduling, and click tracking via BannerClickLog. It also documents the administrative interface for managing banners, setting target audiences, defining display rules, and controlling campaign status. Practical examples of data structures, validation rules, and business logic are included, along with performance considerations for large-scale deployments.

## Project Structure
The Banner feature is implemented as a modular component under modules/Banner. It includes models, controllers, resources, migrations, routes, configuration, service provider, and frontend pages. The key directories and files:

- Models: Banner, BannerClickLog
- Migrations: create_banners_table
- Controllers: Admin/BannerController, Admin/BannerSettingsController, Front/BannerController
- Resources: BannerResource
- Routes: web.php, api.php
- Config: banner.php
- Provider: BannerServiceProvider
- Module manifest: module.json
- Frontend pages: Banners.vue, Analytics.vue, Settings.vue
- Localization: banner.json (en)
- Tests: Feature/Banner/BannerTest.php

```mermaid
graph TB
subgraph "Module: Banner"
A["Models<br/>Banner.php"]
B["Models<br/>BannerClickLog.php"]
C["Migration<br/>create_banners_table.php"]
D["Controllers<br/>Admin/BannerController.php"]
E["Controllers<br/>Admin/BannerSettingsController.php"]
F["Controllers<br/>Front/BannerController.php"]
G["Resource<br/>BannerResource.php"]
H["Routes<br/>web.php / api.php"]
I["Config<br/>banner.php"]
J["Provider<br/>BannerServiceProvider.php"]
K["Manifest<br/>module.json"]
end
subgraph "Frontend"
L["Pages<br/>Banners.vue"]
M["Pages<br/>Analytics.vue"]
N["Pages<br/>Settings.vue"]
O["Locale<br/>banner.json (en)"]
end
subgraph "Tests"
P["Feature Test<br/>BannerTest.php"]
end
A --> B
D --> A
D --> B
E --> A
F --> A
F --> B
G --> A
H --> D
H --> E
H --> F
I --> D
I --> E
I --> F
J --> H
J --> I
K --> J
L --> H
M --> H
N --> H
O --> L
O --> M
O --> N
P --> D
```

**Diagram sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [web.php (Banner routes)](file://modules/Banner/Routes/web.php)
- [api.php (Banner routes)](file://modules/Banner/Routes/api.php)
- [banner.php (config)](file://modules/Banner/Config/banner.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [module.json (Banner module)](file://modules/Banner/module.json)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [banner.json (en locale)](file://resources/js/locales/en/banner.json)
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)

**Section sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [web.php (Banner routes)](file://modules/Banner/Routes/web.php)
- [api.php (Banner routes)](file://modules/Banner/Routes/api.php)
- [banner.php (config)](file://modules/Banner/Config/banner.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [module.json (Banner module)](file://modules/Banner/module.json)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [banner.json (en locale)](file://resources/js/locales/en/banner.json)
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)

## Core Components
- Banner model: Represents a banner entity with fields for title, description, image path, destination URL, scheduling (start/end), visibility flags, ordering, and optional targeting metadata. Provides relationships to click logs and helper scopes for active/visible filtering.
- BannerClickLog model: Records each click event against a banner, capturing user context, timestamp, and source information. Used for analytics and reporting.
- Admin controllers: Provide CRUD operations, image upload handling, validation, and status toggling.
- Front controller: Serves public endpoints for listing or rendering banners based on current request context and display rules.
- Resource: Normalizes Banner data for API responses.
- Routes: Define admin and front-facing endpoints.
- Config: Centralized settings such as storage disk, allowed image types/sizes, default statuses, and cache behavior.
- Service provider: Registers routes, config, and any module-specific bindings.
- Frontend pages: Admin UI for creating/editing banners, viewing analytics, and adjusting banner-related settings.

**Section sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [web.php (Banner routes)](file://modules/Banner/Routes/web.php)
- [api.php (Banner routes)](file://modules/Banner/Routes/api.php)
- [banner.php (config)](file://modules/Banner/Config/banner.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)

## Architecture Overview
The banner system follows a layered architecture:
- Presentation layer: Vue pages for admin operations and analytics.
- Routing layer: Web and API routes exposing endpoints for banner management and consumption.
- Controller layer: Business orchestration for CRUD, uploads, scheduling checks, and click logging.
- Model layer: Data access, relationships, and query scopes.
- Storage layer: Image files stored via configured filesystem; click logs persisted to database.
- Configuration layer: Banner-specific options loaded by the service provider.

```mermaid
sequenceDiagram
participant AdminUI as "Admin UI (Banners.vue)"
participant Router as "Routes (web.php/api.php)"
participant Ctrl as "Admin BannerController"
participant Model as "Banner Model"
participant Click as "BannerClickLog Model"
participant FS as "Filesystem"
participant DB as "Database"
AdminUI->>Router : "POST /admin/banners"
Router->>Ctrl : "store(request)"
Ctrl->>FS : "upload image"
FS-->>Ctrl : "image path"
Ctrl->>Model : "create({title, url, image_path, schedule, ...})"
Model->>DB : "INSERT banners"
Ctrl-->>AdminUI : "redirect + success"
Note over AdminUI,FS : "Image upload and persistence"
AdminUI->>Router : "GET /front/banners"
Router->>Ctrl : "index(request)"
Ctrl->>Model : "activeAndVisible()"
Model->>DB : "SELECT banners WHERE active AND visible AND schedule"
DB-->>Model : "collection"
Ctrl-->>AdminUI : "JSON response"
User->>Router : "GET /front/banners/{id}/click"
Router->>Ctrl : "recordClick(id)"
Ctrl->>Click : "create({banner_id, user info, ts})"
Click->>DB : "INSERT click log"
Ctrl-->>User : "Redirect to banner URL"
```

**Diagram sources**
- [web.php (Banner routes)](file://modules/Banner/Routes/web.php)
- [api.php (Banner routes)](file://modules/Banner/Routes/api.php)
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

## Detailed Component Analysis

### Banner Model
Responsibilities:
- Persist banner attributes including title, description, image path, destination URL, start/end times, order, and status flags.
- Provide relationships to click logs.
- Offer query scopes for active, visible, and scheduled banners.
- Validate and normalize input where appropriate.

Key behaviors:
- Relationship to BannerClickLog for click tracking.
- Scopes to filter by current time window and visibility.
- Accessors/mutators for computed fields like formatted URLs or display labels.

```mermaid
classDiagram
class Banner {
+string title
+string description
+string image_path
+string url
+datetime start_at
+datetime end_at
+integer order
+boolean active
+boolean visible
+json meta
+clicks()
+isActive()
+isVisible()
+isScheduled()
}
class BannerClickLog {
+uuid banner_id
+string user_agent
+string ip_address
+string referrer
+datetime clicked_at
}
Banner "1" --> "many" BannerClickLog : "hasMany"
```

**Diagram sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

**Section sources**
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

### Database Schema
The migration defines the banners table structure. Typical columns include identifiers, text fields for content, image path, destination URL, scheduling timestamps, ordering, boolean flags for active/visible, and JSON for flexible metadata. Indexes should be applied to frequently filtered columns such as active, visible, start_at, end_at, and order.

```mermaid
erDiagram
BANNERS {
uuid id PK
string title
text description
string image_path
string url
datetime start_at
datetime end_at
integer order
boolean active
boolean visible
json meta
timestamp created_at
timestamp updated_at
}
BANNER_CLICK_LOGS {
uuid id PK
uuid banner_id FK
string user_agent
string ip_address
string referrer
datetime clicked_at
timestamp created_at
timestamp updated_at
}
BANNERS ||--o{ BANNER_CLICK_LOGS : "has many"
```

**Diagram sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)

**Section sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)

### Administrative Interface
Admin capabilities:
- Create banners: Upload images, set titles/descriptions, configure destination URLs, define scheduling windows, set order, and toggle active/visible states.
- Edit banners: Update all fields, re-upload images, adjust scheduling, and manage status.
- Delete banners: Remove records and associated assets if needed.
- Bulk actions: Toggle active/visible across multiple banners.
- Analytics view: Inspect click counts and trends per banner.

Frontend pages:
- Banners.vue: List, create, edit, delete, and bulk update banners.
- Analytics.vue: Display click metrics and charts.
- Settings.vue: Configure banner-related global options.

Localization:
- banner.json (en): Translations for labels, messages, and placeholders used in admin pages.

**Section sources**
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
- [banner.json (en locale)](file://resources/js/locales/en/banner.json)

### Front-end Consumption
Public endpoints serve banners based on current request context:
- Listing banners: Filters by active, visible, and scheduled windows.
- Rendering banner details: Returns normalized data via resource.
- Recording clicks: Logs click events and redirects to the destination URL.

```mermaid
flowchart TD
Start(["Request to list banners"]) --> CheckActive["Check active flag"]
CheckActive --> Visible["Check visible flag"]
Visible --> Schedule["Validate start_at <= now <= end_at"]
Schedule --> Order["Order by order field"]
Order --> Return["Return filtered collection"]
```

**Diagram sources**
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)

**Section sources**
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)

### Click Tracking Flow
When a user clicks a banner:
- Front controller validates the banner exists and is accessible.
- A new click log entry is created with contextual data (user agent, IP, referrer, timestamp).
- The client is redirected to the banner’s destination URL.

```mermaid
sequenceDiagram
participant Client as "Client"
participant FrontCtrl as "Front BannerController"
participant Log as "BannerClickLog Model"
participant DB as "Database"
Client->>FrontCtrl : "GET /front/banners/{id}/click"
FrontCtrl->>FrontCtrl : "validate banner exists"
FrontCtrl->>Log : "create({banner_id, user_agent, ip_address, referrer, clicked_at})"
Log->>DB : "INSERT click log"
FrontCtrl-->>Client : "HTTP redirect to banner URL"
```

**Diagram sources**
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

**Section sources**
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

### Validation Rules and Business Logic
Common validation rules:
- Title and description: Required strings with length limits.
- Image upload: Allowed file types (e.g., JPEG, PNG, WebP), maximum size, and dimension constraints.
- Destination URL: Valid absolute URL format.
- Scheduling: start_at must precede end_at; both must be valid datetimes.
- Status flags: active and visible booleans.
- Ordering: Integer values for display priority.

Business logic highlights:
- Only active and visible banners within their scheduled window are returned to clients.
- Click recording occurs regardless of banner status to preserve analytics integrity.
- Resource normalization ensures consistent API payloads.

**Section sources**
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [banner.php (config)](file://modules/Banner/Config/banner.php)

### Targeting Capabilities
Targeting can be achieved through:
- Location-based: Use geoIP resolution in the front controller to filter banners by region/country codes stored in meta.
- Time periods: Enforce start_at and end_at scheduling; optionally add day-of-week filters via meta.
- User segments: Evaluate user roles, tags, or preferences from session or profile data to match segment criteria in meta.

Implementation approach:
- Store targeting rules in the meta JSON field.
- In the front controller, resolve contextual data (location, time, user segment) and apply matching logic before returning banners.

**Section sources**
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)

### Practical Examples
- Creating a banner:
  - Upload an image file.
  - Set title, description, destination URL.
  - Choose start_at and end_at.
  - Set active and visible flags.
  - Assign order value.
- Editing a banner:
  - Replace image.
  - Adjust scheduling window.
  - Toggle active/visible.
  - Update meta for targeting rules.
- Viewing analytics:
  - Open Analytics page to see click counts and trends.
  - Export reports if supported by backend endpoints.

Data structure example (conceptual):
- Banner: { id, title, description, image_path, url, start_at, end_at, order, active, visible, meta }
- Click log: { id, banner_id, user_agent, ip_address, referrer, clicked_at }

Validation example (conceptual):
- title: required|string|max:255
- description: nullable|string|max:1000
- image: required|file|mimes:jpeg,png,webp|max:5120
- url: required|url
- start_at: required|date|before:end_at
- end_at: required|date|after:start_at
- order: integer|min:0
- active: boolean
- visible: boolean

**Section sources**
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [banner.php (config)](file://modules/Banner/Config/banner.php)

## Dependency Analysis
Internal dependencies:
- Controllers depend on models for data operations and on config for behavior tuning.
- Front controller depends on Banner model scopes and BannerClickLog for recording clicks.
- Admin controller orchestrates image uploads and persists banner changes.
- Resource normalizes model output for API consumers.
- Service provider wires routes and config into the application.

External dependencies:
- Filesystem adapter for storing uploaded images.
- Database driver for persisting banners and click logs.
- HTTP client for redirecting after click recording.

```mermaid
graph LR
AdminCtrl["Admin BannerController"] --> BannerModel["Banner Model"]
AdminCtrl --> ClickModel["BannerClickLog Model"]
FrontCtrl["Front BannerController"] --> BannerModel
FrontCtrl --> ClickModel
Resource["BannerResource"] --> BannerModel
Provider["BannerServiceProvider"] --> Routes["Routes (web/api)"]
Provider --> Config["Config (banner.php)"]
```

**Diagram sources**
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [web.php (Banner routes)](file://modules/Banner/Routes/web.php)
- [api.php (Banner routes)](file://modules/Banner/Routes/api.php)
- [banner.php (config)](file://modules/Banner/Config/banner.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)

**Section sources**
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [web.php (Banner routes)](file://modules/Banner/Routes/web.php)
- [api.php (Banner routes)](file://modules/Banner/Routes/api.php)
- [banner.php (config)](file://modules/Banner/Config/banner.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)

## Performance Considerations
Optimization strategies:
- Database indexing:
  - Add indexes on active, visible, start_at, end_at, and order to speed up filtering and sorting.
  - Consider composite indexes for common queries (e.g., active + visible + start_at/end_at).
- Query optimization:
  - Use eager loading only when necessary; avoid N+1 issues by selecting only required fields.
  - Apply pagination for large lists in admin interfaces.
- Caching:
  - Cache the result of active and visible banners for short intervals to reduce DB load.
  - Invalidate cache on banner updates or deletions.
- Image handling:
  - Store optimized images and generate thumbnails for previews.
  - Use CDN for serving static assets.
- Click log volume:
  - Batch insert click logs periodically using queues to avoid blocking requests.
  - Archive old click logs to separate tables or partitions.
- Front-end efficiency:
  - Debounce analytics polling.
  - Lazy-load heavy components in analytics views.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Images not uploading:
  - Verify filesystem disk configuration and permissions.
  - Ensure allowed file types and sizes match expectations.
- Banners not appearing:
  - Check active and visible flags.
  - Confirm scheduling window includes current time.
  - Validate meta targeting rules do not exclude current context.
- Click logs missing:
  - Ensure click endpoint is reachable and not blocked by middleware.
  - Verify database write permissions and queue workers are running if batching is used.
- Slow listing:
  - Review indexes and query plans.
  - Enable caching for banner listings.
- Localization errors:
  - Confirm translation keys exist in banner.json (en).

**Section sources**
- [BannerController (Admin).php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [BannerController (Front).php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [banner.php (config)](file://modules/Banner/Config/banner.php)
- [banner.json (en locale)](file://resources/js/locales/en/banner.json)

## Conclusion
The banner management system provides a robust foundation for creating, scheduling, and tracking promotional banners. With clear separation between admin and front concerns, strong model relationships, and extensible targeting via metadata, it supports scalable campaigns. Applying the recommended performance optimizations and troubleshooting practices will ensure reliable operation at scale.

## Appendices

### API Endpoints Overview
- Admin endpoints:
  - POST /admin/banners: Create banner
  - PUT /admin/banners/{id}: Update banner
  - DELETE /admin/banners/{id}: Delete banner
  - PATCH /admin/banners/{id}/toggle-active: Toggle active status
  - PATCH /admin/banners/{id}/toggle-visible: Toggle visible status
- Front endpoints:
  - GET /front/banners: List active and visible banners within schedule
  - GET /front/banners/{id}/click: Record click and redirect

**Section sources**
- [web.php (Banner routes)](file://modules/Banner/Routes/web.php)
- [api.php (Banner routes)](file://modules/Banner/Routes/api.php)

### Testing Coverage
- Feature tests validate core flows such as creating banners, updating status, and recording clicks.
- Assertions cover successful responses, validation failures, and expected side effects (e.g., click log entries).

**Section sources**
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)