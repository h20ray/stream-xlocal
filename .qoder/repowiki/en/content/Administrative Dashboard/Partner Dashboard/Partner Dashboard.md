# Partner Dashboard

<cite>
**Referenced Files in This Document**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [partner.php](file://modules/Radio/Routes/partner.php)
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [PartnerLayout.vue](file://resources/js/layouts/PartnerLayout.vue)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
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
This document describes the Partner Dashboard system designed for station operators and content managers. It covers:
- Overview dashboard with key performance indicators, recent activity feeds, and quick access to tools
- Branding management for logos, color schemes, and promotional materials
- Media library for artwork, promotional images, and multimedia assets
- Analytics for listener demographics, peak listening times, and engagement metrics
- Team management for inviting collaborators and assigning permissions
- Practical examples for customization, third-party analytics integration, and automated reporting
- Data privacy considerations, access controls, and export capabilities

The partner area is implemented as a module within the Radio feature, using Inertia.js to render Vue pages from Laravel controllers.

## Project Structure
The partner dashboard consists of:
- Backend controller and routes under modules/Radio
- Frontend pages under resources/js/pages/partner
- Shared layout under resources/js/layouts
- Domain models and services under modules/Radio/Models and Services

```mermaid
graph TB
subgraph "Frontend (Vue + Inertia)"
PLayout["PartnerLayout.vue"]
POV["Overview.vue"]
PBrand["Branding.vue"]
PMedia["Media.vue"]
PAnalytic["Analytics.vue"]
PTeam["Team.vue"]
end
subgraph "Backend (Laravel)"
PCtrl["PartnerDashboardController.php"]
PRoutes["partner.php"]
UModel["User.php"]
MdlStation["RadioStation.php"]
MdlAnalytics["RadioStationAnalytics.php"]
MdlImage["RadioStationImage.php"]
MdlPromo["RadioStationPromotion.php"]
SvcStation["StationService.php"]
SvcArtwork["ArtworkStorageService.php"]
SvcArtworkMgr["ArtworkResolverManager.php"]
SvcLyrics["LyricsService.php"]
SvcHealth["HealthService.php"]
SvcDiscovery["DiscoveryService.php"]
SvcMeta["MetadataService.php"]
SvcProv["ProviderManager.php"]
Setting["Setting.php"]
ThemeSvc["ThemeService.php"]
end
PRoutes --> PCtrl
PLayout --> POV
PLayout --> PBrand
PLayout --> PMedia
PLayout --> PAnalytic
PLayout --> PTeam
PCtrl --> MdlStation
PCtrl --> MdlAnalytics
PCtrl --> MdlImage
PCtrl --> MdlPromo
PCtrl --> SvcStation
PCtrl --> SvcArtwork
PCtrl --> SvcArtworkMgr
PCtrl --> SvcLyrics
PCtrl --> SvcHealth
PCtrl --> SvcDiscovery
PCtrl --> SvcMeta
PCtrl --> SvcProv
PCtrl --> Setting
PCtrl --> ThemeSvc
PCtrl --> UModel
```

**Diagram sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [PartnerLayout.vue](file://resources/js/layouts/PartnerLayout.vue)
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerLayout.vue](file://resources/js/layouts/PartnerLayout.vue)
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [Team.vue](file://resources/js/pages/partner/Team.vue)

## Core Components
- PartnerDashboardController: Central backend entry point for partner pages; aggregates data from models and services and returns responses consumed by Inertia pages.
- Partner Layout and Pages: The shared layout renders navigation and shell; individual pages implement overview, branding, media, analytics, and team features.
- Domain Models: Station, analytics, image, and promotion entities represent core business data.
- Services: Artwork resolution/storage, lyrics, health monitoring, discovery, metadata, provider orchestration, and station operations.
- Settings and Theming: Global settings and theme service support branding configuration.

Key responsibilities:
- Aggregation and formatting of KPIs and recent activity for the overview page
- Branding updates including logo upload, color scheme, and promotional material configuration
- Media library CRUD for station artwork and promotional assets
- Analytics endpoints for listener demographics, peak times, and engagement
- Team collaboration invitations and permission assignment

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [PartnerLayout.vue](file://resources/js/layouts/PartnerLayout.vue)
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)

## Architecture Overview
The partner dashboard follows an MVC-like architecture with Inertia bridging server-side controllers to client-side Vue components. Controllers coordinate domain models and services to assemble view data.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Inertia as "Inertia Router"
participant Controller as "PartnerDashboardController"
participant Models as "Domain Models"
participant Services as "Business Services"
participant Storage as "Filesystem / CDN"
Browser->>Inertia : GET /partner/overview
Inertia->>Controller : route("partner.overview")
Controller->>Models : Load station, analytics, images, promotions
Controller->>Services : Health, Metadata, Discovery, Lyrics
Services-->>Controller : Aggregated metrics and status
Controller-->>Inertia : ViewData payload
Inertia-->>Browser : Render Overview.vue
Browser->>Inertia : POST /partner/branding/logo
Inertia->>Controller : route("partner.branding.updateLogo")
Controller->>Services : ArtworkStorageService : : store()
Services->>Storage : Persist file
Services-->>Controller : Asset URL
Controller-->>Inertia : Success response
Inertia-->>Browser : Re-render Branding.vue
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [partner.php](file://modules/Radio/Routes/partner.php)
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

## Detailed Component Analysis

### Overview Dashboard
Purpose:
- Present KPIs such as current listeners, total plays, uptime, and recent events
- Provide quick links to common tasks like editing station info, managing media, and viewing analytics

Implementation highlights:
- Controller aggregates metrics via station and analytics models and relevant services
- Page consumes aggregated data to render cards and activity feed
- Quick actions navigate to other partner sections

```mermaid
flowchart TD
Start(["Load Overview"]) --> FetchStation["Fetch station profile"]
FetchStation --> FetchAnalytics["Fetch analytics summary"]
FetchAnalytics --> FetchHealth["Check health status"]
FetchHealth --> FetchRecent["Get recent activity/events"]
FetchRecent --> Assemble["Assemble KPIs and feed"]
Assemble --> Render["Render Overview.vue"]
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### Branding Management
Purpose:
- Upload and manage station logo
- Configure color scheme and promotional materials
- Persist branding settings and asset URLs

Implementation highlights:
- Logo upload handled through artwork storage service
- Color scheme persisted via settings or theme service
- Promotional materials managed via promotion model and related services

```mermaid
classDiagram
class PartnerDashboardController {
+updateLogo(request)
+updateColors(request)
+managePromotions(request)
}
class ArtworkStorageService {
+store(file) string
+delete(path) bool
}
class ArtworkResolverManager {
+resolve(track) string
}
class Setting {
+get(key) mixed
+set(key, value) void
}
class ThemeService {
+applyPalette(colors) void
}
class RadioStationPromotion {
+create(data) self
+update(id, data) self
+delete(id) bool
}
PartnerDashboardController --> ArtworkStorageService : "uses"
PartnerDashboardController --> ArtworkResolverManager : "uses"
PartnerDashboardController --> Setting : "reads/writes"
PartnerDashboardController --> ThemeService : "applies palette"
PartnerDashboardController --> RadioStationPromotion : "manages"
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)

### Media Library
Purpose:
- Manage station artwork, promotional images, and multimedia assets
- Provide upload, preview, replace, and delete operations

Implementation highlights:
- Uses artwork storage service for persistence
- References artwork resolver manager for external lookups when needed
- Integrates with station image model for association

```mermaid
sequenceDiagram
participant UI as "Media.vue"
participant Ctrl as "PartnerDashboardController"
participant Store as "ArtworkStorageService"
participant Model as "RadioStationImage"
UI->>Ctrl : Upload image
Ctrl->>Store : store(file)
Store-->>Ctrl : assetUrl
Ctrl->>Model : associate(assetUrl)
Model-->>Ctrl : persisted record
Ctrl-->>UI : success + list
```

**Diagram sources**
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

**Section sources**
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

### Analytics
Purpose:
- Display listener demographics, peak listening times, and engagement metrics
- Provide time-range filtering and export options

Implementation highlights:
- Controller queries analytics model and services for summaries and trends
- Page renders charts and tables based on returned datasets
- Optional integrations can be added via services layer

```mermaid
flowchart TD
A["Select Time Range"] --> B["Request analytics summary"]
B --> C["Query RadioStationAnalytics"]
C --> D["Aggregate by hour/day/demographic"]
D --> E["Return chart-ready dataset"]
E --> F["Render Analytics.vue"]
```

**Diagram sources**
- [Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

**Section sources**
- [Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

### Team Management
Purpose:
- Invite collaborators and assign specific permissions
- Manage roles and access levels for partner teams

Implementation highlights:
- Controller coordinates user invitation and role assignment
- Leverages User model and middleware-based authorization
- Provides UI for listing members and updating permissions

```mermaid
sequenceDiagram
participant UI as "Team.vue"
participant Ctrl as "PartnerDashboardController"
participant User as "User.php"
participant Auth as "Middleware"
UI->>Auth : Check partner access
Auth-->>UI : Allow/Deny
UI->>Ctrl : Invite collaborator
Ctrl->>User : Create/Update user with role
User-->>Ctrl : confirmation
Ctrl-->>UI : updated member list
```

**Diagram sources**
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)

**Section sources**
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)

### Conceptual Overview
The partner dashboard provides a cohesive experience across overview, branding, media, analytics, and team management. Each section integrates with shared services for consistent behavior and extensibility.

```mermaid
graph LR
OV["Overview"] --> BR["Branding"]
OV --> MD["Media"]
OV --> AN["Analytics"]
OV --> TM["Team"]
BR --> MD
AN --> TM
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Dependency Analysis
The partner dashboard depends on several internal services and models. The following diagram illustrates key relationships and potential coupling points.

```mermaid
graph TB
Ctrl["PartnerDashboardController"] --> MStation["RadioStation"]
Ctrl --> MAnalytics["RadioStationAnalytics"]
Ctrl --> MImage["RadioStationImage"]
Ctrl --> MPromo["RadioStationPromotion"]
Ctrl --> SStation["StationService"]
Ctrl --> SArtwork["ArtworkStorageService"]
Ctrl --> SArtworkMgr["ArtworkResolverManager"]
Ctrl --> SLyrics["LyricsService"]
Ctrl --> SHealth["HealthService"]
Ctrl --> SDiscovery["DiscoveryService"]
Ctrl --> SMeta["MetadataService"]
Ctrl --> SProv["ProviderManager"]
Ctrl --> Setting["Setting"]
Ctrl --> ThemeSvc["ThemeService"]
Ctrl --> User["User"]
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [User.php](file://app/Models/User.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)

## Performance Considerations
- Cache frequently accessed KPIs and analytics summaries where appropriate to reduce database load.
- Use pagination and selective field retrieval for large lists in media and analytics views.
- Offload heavy operations (e.g., artwork processing, metadata fetching) to background jobs if applicable.
- Prefer efficient queries and indexes on analytics tables for time-series aggregations.
- Minimize redundant service calls by batching requests at the controller level.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Authentication and authorization failures: Ensure users have appropriate roles and that middleware checks are correctly applied for partner routes.
- File upload errors: Verify filesystem disk configuration and permissions for artwork storage paths.
- Missing branding assets: Confirm that logo and promotional files are stored and referenced correctly in settings/theme.
- Analytics gaps: Validate that analytics records are being written and that time range filters align with available data.
- Service timeouts: Monitor health and metadata services; consider retries and fallbacks for external providers.

Operational references:
- Authorization middleware for staff/admin roles
- Inertia request handling for consistent error responses
- Settings and theme service for configuration-related issues

**Section sources**
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)

## Conclusion
The Partner Dashboard offers a comprehensive interface for station operators and content managers, integrating branding, media, analytics, and team management into a unified experience. Its modular design enables customization, extensibility, and robust operational insights while maintaining clear separation between frontend pages and backend services.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Examples

- Customizing partner dashboards
  - Adjust overview KPIs by extending the controller’s aggregation logic and adding new metrics from existing services.
  - Customize branding defaults by modifying settings and applying palettes via the theme service.
  - Extend media library with additional asset types by updating storage and validation rules.

- Integrating third-party analytics services
  - Add a new analytics provider via the services layer and expose endpoints in the controller.
  - Map external metrics to internal models for consistent presentation in the analytics page.

- Automating report generation
  - Implement scheduled jobs to aggregate daily/weekly metrics and persist summaries.
  - Provide export endpoints to download CSV/JSON reports for external analysis.

### Data Privacy and Access Controls
- Enforce role-based access using middleware to restrict partner areas to authorized users.
- Limit data exposure by returning only necessary fields in API responses.
- Secure file uploads with validation and sanitization; store sensitive assets appropriately.
- Maintain audit trails for critical changes in branding and team membership.

### Export Capabilities
- Offer CSV/JSON exports for analytics datasets and media inventories.
- Support date range selection and filtering for targeted exports.
- Ensure exported data excludes sensitive information unless explicitly permitted.

[No sources needed since this section provides general guidance]