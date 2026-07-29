# Public API Endpoints

<cite>
**Referenced Files in This Document**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Http/Resources/ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Models/RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [modules/Radio/Models/RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [modules/Radio/Actions/DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [modules/Radio/DTO/DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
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
This document describes the public-facing API endpoints for Stream XLocal’s Radio module. It covers station discovery, metadata retrieval, artwork access, and category browsing. For each endpoint, it specifies HTTP methods, URL patterns, query parameters, response schemas, status codes, error handling, pagination, filtering, data transformation, caching strategies, rate limiting policies, CORS configuration, and integration examples for building radio player interfaces and station directories.

## Project Structure
The public API is implemented within the Radio module under modules/Radio. The key areas include:
- Controllers that expose REST endpoints for discovery, metadata, artwork, and stations
- Resources that normalize responses into consistent JSON structures
- Services and Actions that implement business logic (discovery, metadata fetching, artwork resolution)
- DTOs that define structured payloads for internal processing
- Models that represent persistent entities such as stations, images, and metadata caches

```mermaid
graph TB
Client["Client App"] --> Router["API Router<br/>modules/Radio/Routes/api.php"]
Router --> PubCtrl["PublicApiController"]
Router --> MetaCtrl["Front\\MetadataController"]
Router --> ArtCtrl["Front\\ArtworkProxyController"]
Router --> StatCtrl["Front\\StationController"]
PubCtrl --> DiscSvc["DiscoveryService"]
PubCtrl --> DiscAct["DiscoverStationAction"]
MetaCtrl --> MetaSvc["MetadataService"]
MetaCtrl --> MetaCache["RadioMetadataCache"]
ArtCtrl --> ArtMgr["ArtworkResolverManager"]
StatCtrl --> StationRes["StationResource"]
StatCtrl --> ImageRes["ImageResource"]
StatCtrl --> StationModel["RadioStation"]
StatCtrl --> ImageModel["RadioStationImage"]
```

**Diagram sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Http/Resources/ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Models/RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [modules/Radio/Models/RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

**Section sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Http/Resources/ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Models/RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [modules/Radio/Models/RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

## Core Components
- PublicApiController: Exposes high-level discovery endpoints used by clients to find and refresh stations.
- Front\MetadataController: Provides current track metadata and now-playing information for a station.
- Front\ArtworkProxyController: Proxies and serves artwork with optional resizing and caching headers.
- Front\StationController: Returns station listings, details, categories, and related resources.
- DiscoveryService and DiscoverStationAction: Implement discovery workflows, including remote checks and normalization.
- MetadataService: Fetches and normalizes metadata from upstream providers or caches.
- ArtworkResolverManager: Coordinates multiple artwork resolvers and returns normalized image URLs.
- Resources (StationResource, ImageResource): Transform models into stable JSON schemas for clients.
- DTOs (DiscoveryResult, MetadataInfo): Define typed payloads for internal operations.

**Section sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Http/Resources/ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [modules/Radio/DTO/DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)

## Architecture Overview
The public API follows a layered architecture:
- Routing layer maps HTTP requests to controllers
- Controllers orchestrate services and actions
- Services encapsulate domain logic and external integrations
- Resources standardize response shapes
- Models persist data and relationships

```mermaid
sequenceDiagram
participant C as "Client"
participant R as "Router"
participant A as "PublicApiController"
participant S as "DiscoveryService"
participant D as "DiscoverStationAction"
participant M as "MetadataService"
participant I as "ArtworkResolverManager"
C->>R : GET /api/radio/discover?query=...
R->>A : handleDiscover()
A->>S : discover(query, filters)
S->>D : execute()
D-->>S : DiscoveryResult[]
S-->>A : Normalized results
A-->>C : 200 OK + JSON array
C->>R : GET /api/radio/stations/{id}/metadata
R->>M : getNowPlaying(id)
M-->>R : MetadataInfo
R-->>C : 200 OK + JSON object
C->>R : GET /api/radio/artwork/{stationId}?size=large
R->>I : resolve(stationId, size)
I-->>R : imageUrl
R-->>C : 200 OK + image bytes
```

**Diagram sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Actions/DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)

## Detailed Component Analysis

### Endpoint: Discover Stations
- Method: GET
- Path: /api/radio/discover
- Query Parameters:
  - query: string, optional; search term
  - category_id: integer|string, optional; filter by category
  - country: string, optional; ISO code filter
  - language: string, optional; language filter
  - tags: string, optional; comma-separated tags
  - sort: string, optional; e.g., relevance, popularity, name
  - page: integer, optional; page number
  - per_page: integer, optional; items per page
- Response Schema:
  - data: array of station objects
    - id: integer
    - name: string
    - url: string
    - logo_url: string|null
    - favicon_url: string|null
    - bitrate: integer|null
    - genre: string|null
    - tags: string[]|null
    - listeners: integer|null
    - country: string|null
    - language: string|null
    - status: enum("online","offline","unknown")
  - meta:
    - total: integer
    - per_page: integer
    - current_page: integer
    - last_page: integer
- Status Codes:
  - 200 OK on success
  - 400 Bad Request if invalid parameters
  - 429 Too Many Requests when rate limited
  - 500 Internal Server Error on unexpected failures
- Error Handling:
  - Validation errors return a JSON object with field messages
  - Rate limit errors include retry-after header
- Pagination:
  - Supported via page and per_page
  - Links may be included in meta.links
- Filtering:
  - Category, country, language, tags supported
  - Sorting by relevance, popularity, name
- Data Transformation:
  - Results are normalized through DiscoveryService and mapped to StationResource fields
- Caching:
  - Responses may be cached at the application cache layer based on query fingerprint
- Rate Limiting:
  - Default API rate limits apply; discover endpoint may have stricter limits
- CORS:
  - Cross-origin requests allowed for configured domains
- Example Request:
  - GET /api/radio/discover?query=jazz&category_id=1&page=1&per_page=20
- Example Response:
  - {
      "data": [
        {
          "id": 1,
          "name": "Jazz FM",
          "url": "https://stream.example.com/jazz",
          "logo_url": "https://cdn.example.com/logos/jazz.png",
          "favicon_url": "https://cdn.example.com/favicons/jazz.ico",
          "bitrate": 128,
          "genre": "Jazz",
          "tags": ["smooth","classic"],
          "listeners": 120,
          "country": "US",
          "language": "en",
          "status": "online"
        }
      ],
      "meta": {
        "total": 150,
        "per_page": 20,
        "current_page": 1,
        "last_page": 8
      }
    }

**Section sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Actions/DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)

### Endpoint: Get Now Playing Metadata
- Method: GET
- Path: /api/radio/stations/{id}/metadata
- Path Parameters:
  - id: integer; station identifier
- Query Parameters:
  - force_refresh: boolean, optional; bypass cache and fetch live metadata
- Response Schema:
  - data:
    - station_id: integer
    - title: string|null
    - artist: string|null
    - album: string|null
    - cover_url: string|null
    - stream_url: string|null
    - listeners: integer|null
    - updated_at: string (ISO 8601)
- Status Codes:
  - 200 OK on success
  - 404 Not Found if station does not exist
  - 429 Too Many Requests when rate limited
  - 500 Internal Server Error on unexpected failures
- Error Handling:
  - Missing station returns 404 with message
  - Upstream provider errors return 502 Bad Gateway with details
- Caching:
  - Metadata is cached in RadioMetadataCache with TTL; force_refresh bypasses cache
- Rate Limiting:
  - Standard API rate limits apply
- CORS:
  - Cross-origin requests allowed for configured domains
- Example Request:
  - GET /api/radio/stations/1/metadata?force_refresh=true
- Example Response:
  - {
      "data": {
        "station_id": 1,
        "title": "Song Title",
        "artist": "Artist Name",
        "album": "Album Name",
        "cover_url": "https://cdn.example.com/covers/123.jpg",
        "stream_url": "https://stream.example.com/live",
        "listeners": 340,
        "updated_at": "2026-07-21T12:34:56Z"
      }
    }

**Section sources**
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Models/RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

### Endpoint: Artwork Proxy
- Method: GET
- Path: /api/radio/artwork/{stationId}
- Path Parameters:
  - stationId: integer; station identifier
- Query Parameters:
  - size: enum("small","medium","large"), optional; default medium
  - format: enum("jpg","png","webp"), optional; default jpg
  - quality: integer, optional; 1–100, default 80
  - cache_bust: string, optional; unique value to bypass client cache
- Response:
  - Binary image data with appropriate Content-Type
  - Cache-Control headers set for long-term caching
- Status Codes:
  - 200 OK on success
  - 404 Not Found if no artwork available
  - 429 Too Many Requests when rate limited
  - 500 Internal Server Error on unexpected failures
- Error Handling:
  - Missing artwork returns 404
  - Invalid size/format returns 400
- Caching:
  - Strong caching via ETag and max-age headers
- Rate Limiting:
  - Strict limits to protect CDN-like behavior
- CORS:
  - Cross-origin requests allowed for configured domains
- Example Request:
  - GET /api/radio/artwork/1?size=large&format=webp&quality=90
- Example Response:
  - Binary image bytes (Content-Type: image/webp)

**Section sources**
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Http/Resources/ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [modules/Radio/Models/RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

### Endpoint: List Stations
- Method: GET
- Path: /api/radio/stations
- Query Parameters:
  - category_id: integer|string, optional
  - country: string, optional
  - language: string, optional
  - tags: string, optional; comma-separated
  - status: enum("online","offline","unknown"), optional
  - sort: string, optional; e.g., name, listeners, created_at
  - page: integer, optional
  - per_page: integer, optional
- Response Schema:
  - data: array of station objects (same schema as discover)
  - meta: pagination metadata
- Status Codes:
  - 200 OK on success
  - 400 Bad Request for invalid parameters
  - 429 Too Many Requests when rate limited
  - 500 Internal Server Error on unexpected failures
- Pagination:
  - Supported via page and per_page
- Filtering:
  - Category, country, language, tags, status
- Sorting:
  - By name, listeners, created_at
- Caching:
  - Responses cached based on query fingerprint
- Rate Limiting:
  - Standard API rate limits apply
- CORS:
  - Cross-origin requests allowed for configured domains
- Example Request:
  - GET /api/radio/stations?category_id=rock&status=online&page=1&per_page=20
- Example Response:
  - {
      "data": [
        {
          "id": 2,
          "name": "Rock Radio",
          "url": "https://stream.example.com/rock",
          "logo_url": "https://cdn.example.com/logos/rock.png",
          "favicon_url": "https://cdn.example.com/favicons/rock.ico",
          "bitrate": 192,
          "genre": "Rock",
          "tags": ["alternative","indie"],
          "listeners": 500,
          "country": "GB",
          "language": "en",
          "status": "online"
        }
      ],
      "meta": {
        "total": 300,
        "per_page": 20,
        "current_page": 1,
        "last_page": 15
      }
    }

**Section sources**
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)

### Endpoint: Station Details
- Method: GET
- Path: /api/radio/stations/{id}
- Path Parameters:
  - id: integer; station identifier
- Response Schema:
  - data: single station object (same schema as list)
- Status Codes:
  - 200 OK on success
  - 404 Not Found if station does not exist
  - 429 Too Many Requests when rate limited
  - 500 Internal Server Error on unexpected failures
- Caching:
  - Cached with short TTL to reflect changes promptly
- Rate Limiting:
  - Standard API rate limits apply
- CORS:
  - Cross-origin requests allowed for configured domains
- Example Request:
  - GET /api/radio/stations/1
- Example Response:
  - {
      "data": {
        "id": 1,
        "name": "Jazz FM",
        "url": "https://stream.example.com/jazz",
        "logo_url": "https://cdn.example.com/logos/jazz.png",
        "favicon_url": "https://cdn.example.com/favicons/jazz.ico",
        "bitrate": 128,
        "genre": "Jazz",
        "tags": ["smooth","classic"],
        "listeners": 120,
        "country": "US",
        "language": "en",
        "status": "online"
      }
    }

**Section sources**
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)

### Endpoint: Categories
- Method: GET
- Path: /api/radio/categories
- Query Parameters:
  - include_count: boolean, optional; include station count per category
- Response Schema:
  - data: array of category objects
    - id: integer
    - name: string
    - slug: string
    - station_count: integer|null
- Status Codes:
  - 200 OK on success
  - 429 Too Many Requests when rate limited
  - 500 Internal Server Error on unexpected failures
- Caching:
  - Long-lived cache due to infrequent changes
- Rate Limiting:
  - Standard API rate limits apply
- CORS:
  - Cross-origin requests allowed for configured domains
- Example Request:
  - GET /api/radio/categories?include_count=true
- Example Response:
  - {
      "data": [
        {
          "id": 1,
          "name": "Rock",
          "slug": "rock",
          "station_count": 120
        },
        {
          "id": 2,
          "name": "Jazz",
          "slug": "jazz",
          "station_count": 85
        }
      ]
    }

**Section sources**
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)

## Dependency Analysis
The following diagram shows how controllers depend on services, resources, and models:

```mermaid
classDiagram
class PublicApiController {
+discover(request) Response
}
class MetadataController {
+nowPlaying(stationId, forceRefresh) Response
}
class ArtworkProxyController {
+getArtwork(stationId, size, format, quality) Response
}
class StationController {
+list(request) Response
+show(stationId) Response
+categories(request) Response
}
class DiscoveryService {
+discover(query, filters) DiscoveryResult[]
}
class MetadataService {
+fetch(stationId, forceRefresh) MetadataInfo
}
class ArtworkResolverManager {
+resolve(stationId, options) string
}
class StationResource {
+toArray(model) array
}
class ImageResource {
+toArray(model) array
}
class RadioStation
class RadioMetadataCache
class RadioStationImage
PublicApiController --> DiscoveryService : "uses"
MetadataController --> MetadataService : "uses"
ArtworkProxyController --> ArtworkResolverManager : "uses"
StationController --> StationResource : "formats"
StationController --> ImageResource : "formats"
StationController --> RadioStation : "reads"
StationController --> RadioStationImage : "reads"
MetadataController --> RadioMetadataCache : "caches"
```

**Diagram sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Http/Resources/ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Models/RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [modules/Radio/Models/RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

**Section sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/Http/Resources/ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Models/RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [modules/Radio/Models/RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

## Performance Considerations
- Use pagination and reasonable per_page values to reduce payload sizes
- Leverage server-side caching for discover and list endpoints
- Prefer artwork proxy with size/format parameters to minimize bandwidth
- Avoid frequent metadata polling; use SSE or websockets where available
- Apply client-side caching with ETag and Cache-Control headers
- Batch requests when possible to reduce network overhead

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- 400 Bad Request: Validate query parameters; ensure required fields are present and correctly formatted
- 404 Not Found: Verify station IDs and resource existence
- 429 Too Many Requests: Implement exponential backoff and respect retry-after headers
- 500 Internal Server Error: Check server logs for stack traces; inspect upstream provider availability
- Metadata staleness: Use force_refresh parameter sparingly; rely on cache TTL for performance
- Artwork missing: Confirm artwork exists for the station; fallback to default placeholder

**Section sources**
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)

## Conclusion
Stream XLocal’s public API provides robust endpoints for discovering stations, retrieving metadata, accessing artwork, and browsing categories. With standardized response schemas, pagination, filtering, caching, rate limiting, and CORS support, developers can build reliable radio player interfaces and station directories efficiently.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Integration Examples

#### Building a Radio Player Interface
- Discover stations using GET /api/radio/discover with query and filters
- Display station list with pagination and sorting
- On selection, fetch metadata via GET /api/radio/stations/{id}/metadata
- Load artwork via GET /api/radio/artwork/{stationId} with desired size and format
- Poll metadata periodically or subscribe to real-time updates if available

#### Building a Station Directory
- List stations via GET /api/radio/stations with category and status filters
- Show category counts via GET /api/radio/categories?include_count=true
- Provide search functionality using GET /api/radio/discover with query parameter
- Cache responses locally to improve UX and reduce load

[No sources needed since this section doesn't analyze specific source files]