# Metadata & Artwork Tables

<cite>
**Referenced Files in This Document**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [radio.php](file://modules/Radio/Config/radio.php)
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

## Introduction
This document describes the data model and caching strategies for Stream XLocal’s radio metadata and artwork subsystem. It focuses on:
- The radio_metadata_cache table used to store song information, artist details, album art URLs, and track metadata with efficient lookup patterns.
- The radio_station_images table used to manage station logos, banners, and promotional images with multiple resolution variants.
- Caching strategies including TTL-based expiration, cache invalidation policies, and fallback mechanisms when external artwork providers fail.
- Field definitions for metadata sources (Spotify, iTunes, Last.fm), image formats, compression settings, and CDN integration fields.
- Composite indexes on station_id, track_title, and artist_name for fast metadata retrieval.
- Storage optimization techniques for large-scale deployments with millions of tracks.

## Project Structure
The relevant implementation is located under the Radio module:
- Database migrations define the schema for metadata and artwork tables.
- Eloquent models represent the persisted entities.
- Services implement artwork resolution, storage, and strategy orchestration.
- Jobs and actions drive background refresh and discovery workflows.
- A front-end controller proxies artwork requests through a local cache layer.

```mermaid
graph TB
subgraph "Radio Module"
M["Migrations<br/>create_radio_tables"]
MM["Model: RadioMetadataCache"]
MI["Model: RadioStationImage"]
ARM["ArtworkResolverManager"]
ARS["ArtworkSearchStrategyBuilder"]
ASS["ArtworkStorageService"]
SP["SpotifyArtworkResolver"]
IT["ItunesArtworkResolver"]
LF["LastfmArtworkResolver"]
APC["ArtworkProxyController"]
FMJ["FetchMetadataJob"]
FSMJ["FetchStationMetadataJob"]
RMA["RefreshMetadataAction"]
CFG["Config: radio.php"]
end
M --> MM
M --> MI
ARM --> SP
ARM --> IT
ARM --> LF
ARS --> ARM
ASS --> MI
APC --> ASS
FMJ --> ARM
FSMJ --> ARM
RMA --> FMJ
CFG --> ARM
CFG --> ASS
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- radio_metadata_cache: Stores normalized track metadata and artwork references per station, optimized for lookups by station and track identity. Includes source attribution, timestamps, and TTL-related fields.
- radio_station_images: Stores station branding assets (logos, banners, promotions) with multiple resolution variants, format metadata, and CDN paths.

Key responsibilities:
- Efficient retrieval by station and track identifiers.
- Source-of-truth tracking for metadata provenance.
- Image variant management and CDN-friendly storage.
- Integration with artwork resolvers and storage services.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

## Architecture Overview
The artwork and metadata pipeline integrates resolvers, storage, and caching layers:
- Resolvers fetch metadata/artwork from Spotify, iTunes, and Last.fm.
- Strategy builder selects resolver order based on configuration and availability.
- Storage service persists images and updates CDN references.
- Proxy controller serves cached artwork efficiently.
- Background jobs trigger periodic refresh and discovery.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "ArtworkProxyController"
participant Storage as "ArtworkStorageService"
participant Manager as "ArtworkResolverManager"
participant Strategy as "ArtworkSearchStrategyBuilder"
participant Spotify as "SpotifyArtworkResolver"
participant iTunes as "ItunesArtworkResolver"
participant Lastfm as "LastfmArtworkResolver"
participant DB as "DB (radio_metadata_cache / radio_station_images)"
Client->>Controller : GET /artwork/{stationId}/{track}
Controller->>Storage : resolveOrFetch(stationId, track)
Storage->>DB : read cache (TTL check)
alt Cache miss or expired
Storage->>Strategy : buildResolverOrder()
Strategy-->>Storage : ordered resolvers
loop Try resolvers in order
Storage->>Manager : getResolver(provider)
alt Provider available
Storage->>Spotify : search(track, artist)
Spotify-->>Storage : {url, size, format}
break
else Provider unavailable
Storage->>iTunes : search(...)
iTunes-->>Storage : {url, size, format}
break
else Provider unavailable
Storage->>Lastfm : search(...)
Lastfm-->>Storage : {url, size, format}
break
end
end
Storage->>DB : write/update cache + CDN path
end
Storage-->>Controller : final URL
Controller-->>Client : redirect or serve via CDN
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

## Detailed Component Analysis

### Data Model: radio_metadata_cache
Purpose:
- Store normalized track metadata and artwork references per station.
- Provide fast lookups by station and track identity.
- Track provenance and freshness via source and timestamp fields.

Primary keys and constraints:
- Primary key: id (auto-increment).
- Unique composite index: (station_id, track_title, artist_name) to support fast metadata retrieval by station and track identity.

Indexes:
- Composite index on (station_id, track_title, artist_name) for efficient queries.
- Additional indexes recommended for TTL-based cleanup and provider-specific lookups.

Fields (representative):
- id: integer primary key.
- station_id: integer foreign key referencing stations.
- track_title: string; normalized title for matching.
- artist_name: string; normalized artist name for matching.
- album_art_url: string; canonical artwork URL (CDN or origin).
- album_art_local_path: string; local path if proxied/stored locally.
- source_provider: enum/string; one of spotify, itunes, lastfm.
- source_external_id: string; provider-specific identifier.
- metadata_json: text/json; additional track metadata (album, duration, etc.).
- ttl_seconds: integer; time-to-live in seconds for cache entries.
- created_at: timestamp; record creation time.
- updated_at: timestamp; last update time.
- expires_at: timestamp; computed expiry for TTL checks.

Lookup patterns:
- By station and track: SELECT ... WHERE station_id = ? AND track_title = ? AND artist_name = ?.
- Expiry scan: SELECT ... WHERE expires_at <= NOW().

Notes:
- Normalization of track_title and artist_name improves match accuracy across providers.
- TTL-based expiration enables automatic invalidation without manual intervention.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

### Data Model: radio_station_images
Purpose:
- Manage station logos, banners, and promotional images.
- Support multiple resolution variants and formats.
- Store CDN paths and compression metadata.

Primary keys and constraints:
- Primary key: id (auto-increment).
- Foreign key: station_id referencing stations.

Indexes:
- Index on station_id for fast retrieval of all images for a station.
- Optional index on variant_type for filtering by logo/banner/promo.

Fields (representative):
- id: integer primary key.
- station_id: integer foreign key referencing stations.
- variant_type: enum/string; logo, banner, promo.
- width: integer; original width in pixels.
- height: integer; original height in pixels.
- format: enum/string; jpeg, png, webp, avif.
- quality: integer; compression quality setting.
- original_path: string; path to original asset.
- cdn_url: string; CDN-hosted URL for delivery.
- variants_json: text/json; map of variant descriptors (e.g., small, medium, large) to paths/URLs.
- created_at: timestamp; record creation time.
- updated_at: timestamp; last update time.

Usage:
- Front-end requests are served via CDN URLs stored here.
- Multiple variants enable responsive delivery and bandwidth savings.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

### Artwork Resolution and Fallback Strategy
Resolvers:
- SpotifyArtworkResolver: searches Spotify catalog and returns best-match artwork.
- ItunesArtworkResolver: falls back to iTunes metadata and artwork.
- LastfmArtworkResolver: tertiary fallback using Last.fm metadata and images.

Resolver manager and strategy:
- ArtworkResolverManager orchestrates provider selection and health checks.
- ArtworkSearchStrategyBuilder constructs an ordered list of resolvers based on configuration and availability.

Fallback behavior:
- If the primary provider fails or returns no results, the next provider in the order is attempted.
- On success, the chosen artwork URL and metadata are persisted to radio_metadata_cache with TTL.

```mermaid
flowchart TD
Start(["Start Resolve"]) --> BuildOrder["Build Resolver Order"]
BuildOrder --> TryProvider{"Provider Available?"}
TryProvider --> |No| NextProvider["Try Next Provider"]
TryProvider --> |Yes| Search["Search Artwork"]
Search --> Found{"Artwork Found?"}
Found --> |Yes| Persist["Persist to Cache + CDN Path"]
Found --> |No| NextProvider
NextProvider --> TryProvider
Persist --> End(["Return URL"])
```

**Diagram sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

### Caching Strategies: TTL, Invalidation, and Fallback
- TTL-based expiration: Each cache entry includes ttl_seconds and expires_at. Entries are considered stale after expires_at.
- Cache invalidation:
  - Time-based: Expired entries are purged by scheduled tasks or lazy deletion on access.
  - Event-driven: Refresh actions invalidate specific station/track entries before re-fetching.
- Fallback mechanisms:
  - Multi-provider search order ensures resilience against provider outages.
  - Local storage and CDN paths reduce dependency on external services.

Operational flows:
- FetchMetadataJob and FetchStationMetadataJob periodically refresh metadata and artwork.
- RefreshMetadataAction triggers targeted refreshes for specific stations or tracks.

```mermaid
sequenceDiagram
participant Scheduler as "Scheduler"
participant Job as "FetchMetadataJob"
participant Service as "ArtworkStorageService"
participant DB as "DB"
participant CDN as "CDN"
Scheduler->>Job : dispatch(refresh task)
Job->>Service : refresh(station_id, track)
Service->>DB : delete/expired entries (TTL)
Service->>Service : resolve artwork (resolvers)
Service->>DB : insert/update cache
Service->>CDN : upload/transform variants
Service-->>Job : success
Job-->>Scheduler : complete
```

**Diagram sources**
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

**Section sources**
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

### Artwork Delivery and Proxy
- ArtworkProxyController serves artwork requests, resolving to cached CDN URLs or triggering on-demand fetch and cache population.
- Responses leverage CDN URLs for performance and scalability.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Proxy as "ArtworkProxyController"
participant Storage as "ArtworkStorageService"
participant DB as "DB"
participant CDN as "CDN"
Browser->>Proxy : GET /artwork/{id}
Proxy->>Storage : get(url_or_path)
alt Cached
Storage->>DB : read cache
DB-->>Storage : cdn_url
Storage-->>Proxy : cdn_url
Proxy-->>Browser : 302 Redirect to CDN
else Miss
Storage->>Storage : resolve artwork
Storage->>DB : write cache
Storage-->>Proxy : cdn_url
Proxy-->>Browser : 302 Redirect to CDN
end
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

**Section sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

### Configuration and Settings
- radio.php contains configuration for artwork resolvers, TTL defaults, storage options, and CDN settings.
- Typical keys include provider priorities, timeout values, default TTL, and storage disk selection.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)

## Dependency Analysis
The following diagram shows core dependencies among models, services, and controllers involved in metadata and artwork handling.

```mermaid
classDiagram
class RadioMetadataCache
class RadioStationImage
class ArtworkResolverManager
class ArtworkSearchStrategyBuilder
class ArtworkStorageService
class SpotifyArtworkResolver
class ItunesArtworkResolver
class LastfmArtworkResolver
class ArtworkProxyController
class FetchMetadataJob
class FetchStationMetadataJob
class RefreshMetadataAction
ArtworkResolverManager --> SpotifyArtworkResolver : "uses"
ArtworkResolverManager --> ItunesArtworkResolver : "uses"
ArtworkResolverManager --> LastfmArtworkResolver : "uses"
ArtworkSearchStrategyBuilder --> ArtworkResolverManager : "builds order"
ArtworkStorageService --> ArtworkResolverManager : "orchestrates"
ArtworkStorageService --> RadioMetadataCache : "reads/writes"
ArtworkStorageService --> RadioStationImage : "reads/writes"
ArtworkProxyController --> ArtworkStorageService : "delegates"
FetchMetadataJob --> ArtworkStorageService : "invokes"
FetchStationMetadataJob --> ArtworkStorageService : "invokes"
RefreshMetadataAction --> FetchMetadataJob : "dispatches"
```

**Diagram sources**
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)

**Section sources**
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)

## Performance Considerations
- Indexing:
  - Use composite index on (station_id, track_title, artist_name) for fast metadata retrieval.
  - Add indexes on expires_at for TTL cleanup scans.
  - Index station_id on radio_station_images for rapid station asset listing.
- TTL tuning:
  - Adjust ttl_seconds per provider reliability and content volatility.
  - Shorter TTLs improve freshness but increase resolver load.
- Storage optimization:
  - Normalize and deduplicate artwork URLs to avoid redundant downloads.
  - Generate multiple variants once and store compact representations in variants_json.
  - Prefer modern formats (webp, avif) with appropriate quality settings to reduce bandwidth.
- CDN integration:
  - Store cdn_url directly in cache records to minimize redirects and backend hits.
  - Leverage cache-busting query parameters only when necessary.
- Concurrency:
  - Use database-level locking or optimistic concurrency to prevent thundering herds during cache misses.
  - Back off retries for failing providers to avoid cascading failures.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Missing artwork:
  - Verify resolver order and provider credentials in configuration.
  - Check TTL and ensure entries are not prematurely expired.
  - Inspect cache records for source_provider and source_external_id consistency.
- Slow artwork delivery:
  - Confirm CDN URLs are present and reachable.
  - Validate that variants are generated and stored correctly.
- Stale metadata:
  - Trigger RefreshMetadataAction for affected stations/tracks.
  - Review scheduled job execution logs for FetchMetadataJob and FetchStationMetadataJob.

Operational checks:
- Monitor resolver health and failure rates.
- Ensure background workers are processing jobs.
- Validate database indexes exist and are utilized by queries.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

## Conclusion
Stream XLocal’s metadata and artwork subsystem combines robust data modeling with resilient caching and multi-provider fallback strategies. The radio_metadata_cache and radio_station_images tables provide efficient storage and retrieval for high-volume radio operations. TTL-based expiration, event-driven invalidation, and CDN-backed delivery ensure both freshness and performance at scale. Proper indexing, normalization, and variant generation further optimize storage and network usage for deployments managing millions of tracks.

[No sources needed since this section summarizes without analyzing specific files]