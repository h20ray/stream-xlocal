# System Architecture

<cite>
**Referenced Files in This Document**
- [composer.json](file://composer.json)
- [package.json](file://package.json)
- [vite.config.ts](file://vite.config.ts)
- [bootstrap/app.php](file://bootstrap/app.php)
- [bootstrap/providers.php](file://bootstrap/providers.php)
- [config/fortify.php](file://config/fortify.php)
- [config/inertia.php](file://config/inertia.php)
- [config/queue.php](file://config/queue.php)
- [config/cache.php](file://config/cache.php)
- [routes/web.php](file://routes/web.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [resources/js/app.ts](file://resources/js/app.ts)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/Lyrics/LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Events/TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [modules/Radio/Jobs/FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/Providers/AzuraCast/AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [modules/Radio/Providers/Icecast/IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [modules/Radio/Providers/Shoutcast/ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [modules/Radio/Providers/Manual/ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/UrlNormalizationService.php](file://modules/Radio/Services/UrlNormalizationService.php)
- [modules/Radio/Services/StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php](file://modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php)
- [modules/Radio/Config/radio.php](file://modules/Radio/Config/radio.php)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Banner/Config/banner.php](file://modules/Banner/Config/banner.php)
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Core/module.json](file://modules/Core/module.json)
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [resources/js/components/StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)
- [resources/js/pages/front/Home.vue](file://resources/js/pages/front/Home.vue)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)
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
This document describes the system architecture for Stream XLocal, a modular radio platform combining a Laravel 11 backend with a Vue.js 3 frontend via Inertia.js. The application is organized into feature modules (Radio, Banner, Core), each encapsulating its own domain logic, routes, controllers, models, services, and assets. The stack includes Fortify for authentication, TypeScript, Tailwind CSS, and Vite for build-time optimization. Cross-cutting concerns such as security, caching, queues, and real-time updates via Server-Sent Events are addressed throughout the design.

## Project Structure
The repository follows a layered and modular structure:
- Application bootstrap and providers under bootstrap/
- Global configuration under config/
- Shared HTTP layer (controllers, middleware, requests) under app/
- Feature modules under modules/, including Radio, Banner, and Core
- Frontend assets under resources/js/ and resources/views/
- Routes split by area under routes/
- Database migrations, seeders, and factories under database/

```mermaid
graph TB
Client["Browser<br/>Vue.js + TypeScript"] --> Inertia["Inertia.js Bridge"]
Inertia --> Router["Laravel Router<br/>web.php, admin.php, settings.php"]
Router --> Controllers["Controllers<br/>Admin / Front / Partner"]
Controllers --> Services["Services<br/>Domain Logic"]
Services --> Models["Eloquent Models"]
Services --> Providers["External Provider Contracts"]
Services --> Jobs["Queue Jobs"]
Services --> Cache["Cache Layer"]
Models --> DB[(Database)]
Services --> Events["Events"]
Events --> Listeners["Listeners"]
Services --> SSE["Server-Sent Events"]
SSE --> Client
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [config/inertia.php](file://config/inertia.php)
- [config/queue.php](file://config/queue.php)
- [config/cache.php](file://config/cache.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Jobs/FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [bootstrap/app.php](file://bootstrap/app.php)
- [bootstrap/providers.php](file://bootstrap/providers.php)
- [config/inertia.php](file://config/inertia.php)
- [routes/web.php](file://routes/web.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

## Core Components
- Authentication and Security: Fortify provides login, registration, password reset, two-factor, and passkeys. Middleware enforces admin roles and installation state.
- Modular Feature Architecture:
  - Radio module: station management, discovery, metadata fetching, health checks, lyrics, artwork resolution, provider integrations, events, jobs, and public/partner APIs.
  - Banner module: banner CRUD, analytics, and front-end display.
  - Core module: shared services like menu registry and cross-module bootstrapping.
- Service-Oriented Patterns: Domain services orchestrate business logic; contracts define provider interfaces; managers coordinate strategies (e.g., ArtworkResolverManager, LyricsProviderManager).
- Event-Driven Communication: Domain events (e.g., station lifecycle, track changes) decouple side effects and notifications.
- Repository-like Access: Eloquent models represent entities; services abstract data access and external calls.

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/Lyrics/LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Events/TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [modules/Radio/Jobs/FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)

## Architecture Overview
Stream XLocal uses an Inertia-based SPA pattern where Vue components render server-side data without full page reloads. The backend exposes RESTful endpoints for API consumers and serves Inertia pages for authenticated flows. Real-time updates use Server-Sent Events to push live metadata and status to the client.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Vue as "Vue Page"
participant Inertia as "Inertia Bridge"
participant Route as "Laravel Route"
participant Controller as "Controller"
participant Service as "Service"
participant Model as "Model"
participant Queue as "Queue Worker"
participant SSE as "SSE Endpoint"
Browser->>Vue : Navigate to page
Vue->>Inertia : Request page data
Inertia->>Route : GET /radio/stations
Route->>Controller : Admin/RadioController@index
Controller->>Service : StationService : : list()
Service->>Model : Query stations
Model-->>Service : Stations collection
Service-->>Controller : DTO/Resource
Controller-->>Inertia : View data
Inertia-->>Vue : Render component
Note over Controller,Queue : Background tasks
Controller->>Queue : Dispatch FetchMetadataJob
Queue->>Service : MetadataService : : fetch()
Service->>Model : Persist metadata
Service->>SSE : Emit TrackChanged event
SSE-->>Browser : SSE stream update
Browser->>Vue : Update UI
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Jobs/FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [modules/Radio/Events/TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Detailed Component Analysis

### Module: Radio
Encapsulates all radio-related domains: station lifecycle, discovery, metadata, health monitoring, lyrics, artwork, provider integrations, and public/partner APIs.

```mermaid
classDiagram
class StationService {
+create(data)
+update(id, data)
+delete(id)
+discover(query)
+healthCheck(stationId)
}
class DiscoveryService {
+search(query)
+validate(url)
}
class HealthService {
+check(stationId)
+aggregate()
}
class LyricsService {
+resolve(artist, title)
+cache(key, content)
}
class ArtworkResolverManager {
+resolve(artist, title)
+strategy(name)
}
class ProviderManager {
+getProvider(type)
+register(contract, impl)
}
class ProviderContract
class AzuraCastProvider
class IcecastProvider
class ShoutcastProvider
class ManualProvider
class StationResource
class RadioStation
class FetchMetadataJob
class HealthCheckJob
class StationCreated
class TrackChanged
StationService --> DiscoveryService : "uses"
StationService --> HealthService : "uses"
StationService --> LyricsService : "uses"
StationService --> ArtworkResolverManager : "uses"
StationService --> ProviderManager : "uses"
ProviderManager ..|> ProviderContract : "implements"
AzuraCastProvider ..|> ProviderContract
IcecastProvider ..|> ProviderContract
ShoutcastProvider ..|> ProviderContract
ManualProvider ..|> ProviderContract
StationService --> StationResource : "returns"
StationService --> RadioStation : "persists"
StationService --> FetchMetadataJob : "dispatches"
HealthService --> HealthCheckJob : "dispatches"
StationService --> StationCreated : "emits"
LyricsService --> TrackChanged : "emits"
```

**Diagram sources**
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/Lyrics/LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/Providers/AzuraCast/AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [modules/Radio/Providers/Icecast/IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [modules/Radio/Providers/Shoutcast/ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [modules/Radio/Providers/Manual/ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Jobs/FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Events/TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)

Key interactions:
- Controllers delegate to services for validation, persistence, and orchestration.
- Jobs handle long-running tasks (metadata fetch, health checks).
- Events trigger notifications and SSE updates.
- Resources serialize model data for API responses.

**Section sources**
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/Lyrics/LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Jobs/FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Events/TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php](file://modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php)
- [modules/Radio/Config/radio.php](file://modules/Radio/Config/radio.php)
- [modules/Radio/module.json](file://modules/Radio/module.json)

#### Public and Partner APIs
Public endpoints serve metadata, lyrics, artwork proxying, and station info. Partner dashboard controller exposes analytics and branding endpoints.

```mermaid
sequenceDiagram
participant Client as "Client"
participant PublicAPI as "PublicApiController"
participant FrontMeta as "Front/MetadataController"
participant FrontLyrics as "Front/LyricsController"
participant FrontArtwork as "Front/ArtworkProxyController"
participant FrontStation as "Front/StationController"
participant Partner as "PartnerDashboardController"
Client->>PublicAPI : GET /api/metadata?station=...
PublicAPI->>FrontMeta : Delegate to service
FrontMeta-->>PublicAPI : JSON response
PublicAPI-->>Client : Response
Client->>FrontLyrics : GET /lyrics?artist=&title=
FrontLyrics-->>Client : Lyrics JSON
Client->>FrontArtwork : GET /artwork-proxy?url=...
FrontArtwork-->>Client : Image bytes
Client->>FrontStation : GET /stations/ : id
FrontStation-->>Client : Station details
Client->>Partner : GET /partner/dashboard
Partner-->>Client : Analytics summary
```

**Diagram sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)

### Module: Banner
Handles banner creation, management, analytics, and front-end rendering.

```mermaid
flowchart TD
Start(["Admin Action"]) --> Create["BannerController@store"]
Create --> Validate["Validate request"]
Validate --> Persist["Persist Banner model"]
Persist --> Resource["Return BannerResource"]
Resource --> End(["Response"])
subgraph "Front Display"
FrontGet["Front/BannerController@index"] --> Data["Query banners"]
Data --> Render["Render slider component"]
end
```

**Diagram sources**
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Banner/Config/banner.php](file://modules/Banner/Config/banner.php)
- [modules/Banner/module.json](file://modules/Banner/module.json)

**Section sources**
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Banner/Config/banner.php](file://modules/Banner/Config/banner.php)
- [modules/Banner/module.json](file://modules/Banner/module.json)

### Module: Core
Provides foundational services and cross-module utilities such as menu registry and shared provider registrations.

```mermaid
classDiagram
class MenuRegistry {
+register(menu)
+getMenus()
+clear()
}
class CoreServiceProvider {
+register()
+boot()
}
CoreServiceProvider --> MenuRegistry : "binds"
```

**Diagram sources**
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/module.json](file://modules/Core/module.json)

**Section sources**
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/module.json](file://modules/Core/module.json)

### Frontend Integration (Inertia + Vue + TypeScript)
- Inertia bridge configures SSR-less SPA behavior and shared data injection.
- Composables manage SSE streams and player state.
- Pages and components consume API responses and render dynamic UI.

```mermaid
sequenceDiagram
participant VuePage as "Home.vue"
participant Composable as "useRadioSSE.ts"
participant SSE as "SSE Endpoint"
participant Backend as "Backend Service"
VuePage->>Composable : Initialize SSE
Composable->>SSE : Connect stream
SSE-->>Composable : Event : TrackChanged
Composable->>VuePage : Update reactive state
VuePage->>Backend : Poll or request latest metadata
Backend-->>VuePage : JSON payload
VuePage->>VuePage : Render Now Playing
```

**Diagram sources**
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [resources/js/pages/front/Home.vue](file://resources/js/pages/front/Home.vue)
- [resources/js/components/StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)
- [config/inertia.php](file://config/inertia.php)
- [resources/js/app.ts](file://resources/js/app.ts)

**Section sources**
- [config/inertia.php](file://config/inertia.php)
- [resources/js/app.ts](file://resources/js/app.ts)
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [resources/js/pages/front/Home.vue](file://resources/js/pages/front/Home.vue)
- [resources/js/components/StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)

## Dependency Analysis
Technology stack and build tooling:
- Backend: Laravel 11 with Fortify, Inertia, queue workers, cache drivers.
- Frontend: Vue.js 3, TypeScript, Tailwind CSS, Vite.
- Modules: Each module declares dependencies and registers providers/routes.

```mermaid
graph TB
Composer["composer.json"]
NPM["package.json"]
Vite["vite.config.ts"]
Bootstrap["bootstrap/app.php"]
Providers["bootstrap/providers.php"]
Fortify["config/fortify.php"]
InertiaCfg["config/inertia.php"]
QueueCfg["config/queue.php"]
CacheCfg["config/cache.php"]
Composer --> Fortify
Composer --> InertiaCfg
Composer --> QueueCfg
Composer --> CacheCfg
NPM --> Vite
Bootstrap --> Providers
Providers --> Fortify
Providers --> InertiaCfg
```

**Diagram sources**
- [composer.json](file://composer.json)
- [package.json](file://package.json)
- [vite.config.ts](file://vite.config.ts)
- [bootstrap/app.php](file://bootstrap/app.php)
- [bootstrap/providers.php](file://bootstrap/providers.php)
- [config/fortify.php](file://config/fortify.php)
- [config/inertia.php](file://config/inertia.php)
- [config/queue.php](file://config/queue.php)
- [config/cache.php](file://config/cache.php)

**Section sources**
- [composer.json](file://composer.json)
- [package.json](file://package.json)
- [vite.config.ts](file://vite.config.ts)
- [bootstrap/app.php](file://bootstrap/app.php)
- [bootstrap/providers.php](file://bootstrap/providers.php)
- [config/fortify.php](file://config/fortify.php)
- [config/inertia.php](file://config/inertia.php)
- [config/queue.php](file://config/queue.php)
- [config/cache.php](file://config/cache.php)

## Performance Considerations
- Caching: Use appropriate cache driver (Redis recommended) for metadata, lyrics, and artwork lookups. Configure cache TTLs per resource type.
- Queues: Offload metadata fetching and health checks to background workers. Monitor job throughput and retry policies.
- Real-time: Prefer efficient SSE payloads; debounce frequent updates on the client.
- Database: Index frequently queried fields (station URLs, categories, timestamps). Use eager loading to avoid N+1 queries.
- Build: Leverage Vite’s code splitting and asset optimization; enable production builds for minification and tree-shaking.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common areas to inspect:
- Authentication issues: Verify Fortify configuration and middleware stacks.
- Queue failures: Check worker logs, job retries, and dependency availability (external APIs).
- SSE connectivity: Ensure persistent connections and correct event names; validate CORS if using separate origins.
- Module registration: Confirm module service providers are loaded and routes are registered.

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [config/queue.php](file://config/queue.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)

## Conclusion
Stream XLocal’s architecture leverages Laravel’s robust ecosystem with a modular, service-oriented design. The Radio module encapsulates complex domain logic through contracts, managers, and jobs, while the Banner and Core modules provide focused functionality. Inertia bridges Vue.js and Laravel for seamless UX, and Server-Sent Events deliver real-time updates. With proper caching, queuing, and indexing, the system scales effectively across administrative, partner, and public-facing workloads.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Infrastructure Requirements
- PHP 8.2+, Laravel 11
- Database: MySQL/PostgreSQL with connection pooling
- Cache: Redis recommended
- Queue: Redis/SQS with multiple workers
- Web Server: Nginx/Apache with HTTPS
- Node.js for frontend build (Vite)

[No sources needed since this section provides general guidance]

### Deployment Topology
- Single or multi-instance web servers behind a load balancer
- Dedicated queue workers scaled horizontally
- Centralized Redis for cache and queue
- CDN for static assets and artwork proxies
- Monitoring and logging aggregation

[No sources needed since this section provides general guidance]