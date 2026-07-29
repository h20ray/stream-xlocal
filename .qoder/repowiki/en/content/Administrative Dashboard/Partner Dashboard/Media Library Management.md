# Media Library Management

<cite>
**Referenced Files in This Document**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [station.php](file://resources/js/pages/radio/edit/tabs/station.vue)
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [filesystems.php](file://config/filesystems.php)
- [web.php](file://routes/web.php)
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
This document explains the media library management system that enables partners to organize and manage station artwork, promotional images, and multimedia assets. It covers file upload capabilities for images, audio clips, and video files; folder organization and tagging; search and retrieval workflows; image optimization (resizing, format conversion, compression); bulk operations; metadata editing; integration into station profiles; storage quotas; backup procedures; and CDN distribution for optimal performance.

## Project Structure
The media library spans backend services, models, controllers, routes, and frontend pages:
- Backend services handle artwork resolution, storage, and proxying.
- Models represent station images and promotions.
- Frontend pages provide partner-facing media management UI.
- Configuration defines storage backends and routing exposes endpoints.

```mermaid
graph TB
subgraph "Frontend"
PartnerMedia["Partner Media Page"]
StationEdit["Station Edit Tab"]
end
subgraph "Backend"
ArtworkProxy["Artwork Proxy Controller"]
StorageSvc["Artwork Storage Service"]
ResolverMgr["Artwork Resolver Manager"]
Resolvers["ITunes / Last.fm / Spotify Resolvers"]
Models["Station Image / Promotion Models"]
end
subgraph "Storage"
LocalFS["Local Filesystem"]
CloudFS["Cloud Storage (S3-compatible)"]
CDN["CDN"]
end
PartnerMedia --> ArtworkProxy
StationEdit --> ArtworkProxy
ArtworkProxy --> StorageSvc
StorageSvc --> ResolverMgr
ResolverMgr --> Resolvers
StorageSvc --> Models
StorageSvc --> LocalFS
LocalFS --> CloudFS
CloudFS --> CDN
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [filesystems.php](file://config/filesystems.php)

**Section sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [filesystems.php](file://config/filesystems.php)

## Core Components
- Artwork Storage Service: Orchestrates saving, resizing, converting, and caching media assets.
- Artwork Resolver Manager: Coordinates multiple external resolvers (iTunes, Last.fm, Spotify) to fetch artwork.
- Artwork Proxy Controller: Serves optimized assets through a single endpoint with optional transformations.
- Models: RadioStationImage and RadioStationPromotion persist asset metadata and relationships.
- Frontend Pages: Partner Media page and Station edit tab enable uploads, organization, and usage.

Key responsibilities:
- Validate and sanitize uploaded files.
- Normalize formats and sizes.
- Organize assets into structured folders.
- Tag and index assets for search.
- Provide efficient retrieval via proxy and CDN.

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)

## Architecture Overview
The system follows a layered architecture:
- Presentation layer: Partner Media and Station edit pages.
- API layer: Artwork proxy controller handles requests for assets and transformations.
- Service layer: Storage service manages lifecycle and optimization; resolver manager coordinates external sources.
- Data layer: Eloquent models store metadata; filesystem abstraction stores binary content.
- Distribution layer: Optional cloud storage and CDN accelerate delivery.

```mermaid
sequenceDiagram
participant UI as "Partner UI"
participant API as "ArtworkProxyController"
participant SVC as "ArtworkStorageService"
participant RES as "ArtworkResolverManager"
participant EXT as "External Resolvers"
participant FS as "Filesystem"
participant CDN as "CDN"
UI->>API : Request asset URL or transformation
API->>SVC : Resolve path and options
alt Asset exists locally
SVC-->>API : Local path
else Asset not found
SVC->>RES : Find artwork
RES->>EXT : Query providers
EXT-->>RES : Binary data
RES-->>SVC : Save normalized asset
end
SVC-->>API : Optimized path
API-->>UI : Redirect or stream
UI->>CDN : Fetch final asset
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [filesystems.php](file://config/filesystems.php)

## Detailed Component Analysis

### Artwork Storage Service
Responsibilities:
- Accepts incoming files and URLs.
- Validates MIME types and size limits.
- Normalizes filenames and organizes by entity type and date-based folders.
- Generates thumbnails and optimized variants.
- Persists metadata via models.
- Caches results and invalidates on updates.

Optimization features:
- Automatic resizing to target dimensions.
- Format conversion to web-friendly formats.
- Compression tuned for visual quality vs. size trade-offs.
- Fallback handling when upstream assets are unavailable.

```mermaid
flowchart TD
Start(["Upload or Resolve"]) --> Validate["Validate file type and size"]
Validate --> Valid{"Valid?"}
Valid --> |No| Error["Reject with error"]
Valid --> |Yes| Normalize["Normalize filename and path"]
Normalize --> Store["Store original asset"]
Store --> Optimize["Generate optimized variants"]
Optimize --> Meta["Persist metadata"]
Meta --> Cache["Cache lookup keys"]
Cache --> Done(["Ready for serving"])
Error --> End(["Exit"])
Done --> End
```

**Diagram sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

### Artwork Resolver Manager and Providers
Responsibilities:
- Centralizes discovery across multiple providers.
- Delegates search queries to specific resolvers.
- Aggregates and ranks results.
- Returns best-match artwork for fallback scenarios.

Providers:
- iTunes resolver
- Last.fm resolver
- Spotify resolver

```mermaid
classDiagram
class ArtworkResolverManager {
+resolve(query) string
+fallbackStrategy() string
}
class ItunesArtworkResolver {
+search(query) array
+fetch(url) binary
}
class LastfmArtworkResolver {
+search(query) array
+fetch(url) binary
}
class SpotifyArtworkResolver {
+search(query) array
+fetch(url) binary
}
ArtworkResolverManager --> ItunesArtworkResolver : "uses"
ArtworkResolverManager --> LastfmArtworkResolver : "uses"
ArtworkResolverManager --> SpotifyArtworkResolver : "uses"
```

**Diagram sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

### Artwork Proxy Controller
Responsibilities:
- Exposes a unified endpoint for asset retrieval.
- Supports query parameters for resizing, cropping, and format hints.
- Enforces access controls and rate limiting.
- Streams or redirects to CDN when available.

Typical flow:
- Client requests an asset URL with transformation options.
- Controller resolves the underlying path or triggers optimization.
- Response is served directly or proxied from storage/CDN.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Proxy as "ArtworkProxyController"
participant Storage as "ArtworkStorageService"
participant CDN as "CDN"
Client->>Proxy : GET /artwork/{id}?w=400&h=400&format=webp
Proxy->>Storage : Resolve and optimize
alt CDN configured
Storage-->>Proxy : CDN URL
Proxy-->>Client : 302 Redirect
else Direct serve
Storage-->>Proxy : Stream bytes
Proxy-->>Client : 200 OK
end
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [filesystems.php](file://config/filesystems.php)

**Section sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

### Models: Station Images and Promotions
- RadioStationImage: Represents artwork associated with stations, including paths, variants, and metadata.
- RadioStationPromotion: Stores promotional assets and campaign-related metadata.

Relationships:
- One-to-many between stations and images/promotions.
- Indexes for fast lookups by station ID and tags.

```mermaid
erDiagram
RADIO_STATION ||--o{ RADIO_STATION_IMAGE : "has many"
RADIO_STATION ||--o{ RADIO_STATION_PROMOTION : "has many"
RADIO_STATION_IMAGE {
int id PK
int station_id FK
string path
string variant
json metadata
timestamp created_at
timestamp updated_at
}
RADIO_STATION_PROMOTION {
int id PK
int station_id FK
string path
json metadata
timestamp starts_at
timestamp ends_at
timestamp created_at
timestamp updated_at
}
```

**Diagram sources**
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)

**Section sources**
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)

### Integration into Station Profiles
- BuildStationProfileAction constructs profile data including artwork references.
- Station edit tab allows selecting and updating artwork for display.

Workflow:
- User selects or uploads artwork in the station edit interface.
- System persists metadata and generates optimized variants.
- Profile builder includes the chosen artwork in the published profile.

```mermaid
sequenceDiagram
participant UI as "Station Edit UI"
participant Action as "BuildStationProfileAction"
participant Storage as "ArtworkStorageService"
participant Model as "RadioStationImage"
UI->>Storage : Upload/select artwork
Storage-->>Model : Persist metadata
UI->>Action : Trigger profile build
Action->>Model : Read selected artwork
Action-->>UI : Return profile with artwork URL
```

**Diagram sources**
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

**Section sources**
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [station.php](file://resources/js/pages/radio/edit/tabs/station.vue)

### Partner Media Page
- Provides a centralized interface for partners to upload, organize, tag, and manage assets.
- Supports bulk upload operations and batch metadata editing.
- Integrates with the artwork proxy for previews and downloads.

```mermaid
flowchart TD
Open["Open Partner Media Page"] --> Upload["Select files for upload"]
Upload --> Validate["Validate formats and sizes"]
Validate --> Success{"All valid?"}
Success --> |No| ShowErrors["Show validation errors"]
Success --> |Yes| Process["Process and optimize"]
Process --> Tag["Apply tags and categories"]
Tag --> Save["Save metadata and variants"]
Save --> Preview["Preview in gallery"]
Preview --> Edit["Batch edit metadata"]
Edit --> Use["Use in station profiles"]
```

**Diagram sources**
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

**Section sources**
- [Media.vue](file://resources/js/pages/partner/Media.vue)

## Dependency Analysis
- Controllers depend on services for business logic.
- Services depend on models for persistence and filesystem abstraction for storage.
- Resolvers depend on external APIs and network I/O.
- Frontend depends on backend endpoints for upload, preview, and metadata operations.

```mermaid
graph LR
PartnerMedia["Partner Media Page"] --> WebRoutes["Web Routes"]
WebRoutes --> ArtworkProxy["ArtworkProxyController"]
ArtworkProxy --> StorageSvc["ArtworkStorageService"]
StorageSvc --> Models["Station Image / Promotion Models"]
StorageSvc --> Filesystem["Filesystem Config"]
StorageSvc --> ResolverMgr["ArtworkResolverManager"]
ResolverMgr --> Resolvers["iTunes / Last.fm / Spotify"]
```

**Diagram sources**
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [web.php](file://routes/web.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [filesystems.php](file://config/filesystems.php)

**Section sources**
- [web.php](file://routes/web.php)
- [filesystems.php](file://config/filesystems.php)

## Performance Considerations
- Use CDN-backed storage to reduce latency and offload origin traffic.
- Generate and cache multiple optimized variants to avoid runtime recomputation.
- Implement lazy loading and thumbnail generation for large galleries.
- Configure appropriate cache headers and immutable URLs for assets.
- Monitor storage quotas and set alerts to prevent overflow.
- Prefer streaming responses for large files to minimize memory usage.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Upload failures due to unsupported formats or oversized files: validate MIME types and enforce size limits at both client and server.
- Missing artwork fallback: ensure resolvers are configured and network connectivity is available.
- Slow asset delivery: verify CDN configuration and cache policies; check proxy controller response times.
- Metadata inconsistencies: re-index assets after bulk edits and rebuild station profiles.
- Storage quota exceeded: implement cleanup jobs and archive old assets.

Operational checks:
- Verify filesystem disk space and permissions.
- Confirm queue workers process optimization jobs.
- Review logs for resolver timeouts and HTTP errors.

**Section sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [filesystems.php](file://config/filesystems.php)

## Conclusion
The media library management system provides a robust foundation for partners to manage station artwork and promotional assets. With automated optimization, flexible organization, and efficient retrieval through a proxy and CDN, it ensures high performance and usability. Proper configuration of storage, resolvers, and distribution layers yields reliable operation at scale.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Examples

- Bulk uploading operations:
  - Select multiple files in the Partner Media page.
  - Apply default tags and categories before upload.
  - Monitor progress and review failed items for retry.

- Batch editing metadata:
  - Select multiple assets in the gallery.
  - Update common fields such as title, description, and tags.
  - Rebuild indexes to reflect changes immediately.

- Integrating media assets into station profiles:
  - Choose an artwork from the gallery in the station edit tab.
  - Save and trigger profile build to publish the selection.
  - Verify the artwork appears in the live profile.

[No sources needed since this section provides general guidance]