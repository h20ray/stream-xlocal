# Artwork Providers

<cite>
**Referenced Files in This Document**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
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
10. [Appendices](#appendices)

## Introduction
This document explains the artwork provider system used to fetch and serve album or artist artwork for radio stations. It covers the contract that all providers must implement, the built-in providers (Apple Music via iTunes, Spotify, Last.fm), how they are orchestrated by a resolver manager, and how images are normalized, selected, stored, and proxied. It also includes guidance on authentication, rate limiting, image quality selection, metadata extraction, configuration, testing, and troubleshooting.

## Project Structure
The artwork subsystem is implemented under the Radio module:
- Contracts define the interface providers must implement.
- Services/Artwork contains concrete resolvers, matching utilities, storage, and orchestration.
- Http/Controllers/Front exposes an endpoint to proxy artwork.
- Config provides module-level settings.

```mermaid
graph TB
subgraph "Radio Module"
C["Contracts<br/>ArtworkResolverContract"]
S1["Services/Artwork<br/>ItunesArtworkResolver"]
S2["Services/Artwork<br/>SpotifyArtworkResolver"]
S3["Services/Artwork<br/>LastfmArtworkResolver"]
M["Services/Artwork<br/>ArtworkResolverManager"]
B["Services/Artwork<br/>ArtworkSearchStrategyBuilder"]
AM["Services/Artwork<br/>ArtistMatcher"]
TM["Services/Artwork<br/>TrackMatcher"]
TN["Services/Artwork<br/>TextNormalizer"]
ST["Services/Artwork<br/>ArtworkStorageService"]
HC["Http/Controllers/Front<br/>ArtworkProxyController"]
IR["Http/Resources<br/>ImageResource"]
CFG["Config<br/>radio.php"]
end
C --> S1
C --> S2
C --> S3
M --> S1
M --> S2
M --> S3
B --> M
AM --> B
TM --> B
TN --> B
ST --> M
HC --> M
HC --> ST
IR --> HC
CFG --> M
```

**Diagram sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- ArtworkResolverContract: The interface all artwork providers must implement. It defines the method signature(s) for resolving artwork given search inputs such as artist and track names. Implementations return structured results including image URLs and optional metadata.
- Concrete Providers:
  - ItunesArtworkResolver: Uses Apple Music/iTunes catalog endpoints to find artwork.
  - SpotifyArtworkResolver: Queries Spotify’s catalog APIs to retrieve cover art.
  - LastfmArtworkResolver: Searches Last.fm’s database for artist/track artwork.
- Orchestration:
  - ArtworkResolverManager: Selects and coordinates providers based on configuration and strategy.
  - ArtworkSearchStrategyBuilder: Builds search strategies using ArtistMatcher, TrackMatcher, and TextNormalizer to improve match accuracy across providers.
- Storage and Proxy:
  - ArtworkStorageService: Persists downloaded images and manages local paths/URLs.
  - ArtworkProxyController: Serves cached/proxied artwork through a stable internal URL.
  - ImageResource: Normalizes response payloads for consistent consumption.

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)

## Architecture Overview
The system follows a strategy pattern with a central manager delegating to multiple provider implementations. Search queries are normalized and matched before being sent to providers. Results are optionally cached and served via a proxy controller.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "ArtworkProxyController"
participant Manager as "ArtworkResolverManager"
participant Strategy as "ArtworkSearchStrategyBuilder"
participant Provider as "Concrete Provider"
participant Storage as "ArtworkStorageService"
Client->>Controller : "GET /artwork?artist=...&track=..."
Controller->>Manager : "resolve(artist, track)"
Manager->>Strategy : "buildSearchStrategy(artist, track)"
Strategy-->>Manager : "normalized query + ranking"
Manager->>Provider : "search(normalized query)"
Provider-->>Manager : "ArtworkResult {url, meta}"
Manager->>Storage : "storeIfMissing(url)"
Storage-->>Manager : "localPath/url"
Manager-->>Controller : "final image url"
Controller-->>Client : "image stream or redirect"
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

## Detailed Component Analysis

### Contract: ArtworkResolverContract
All providers must implement this contract. It standardizes:
- Method signatures for searching artwork by artist and track.
- Expected input parameters (e.g., artist name, track name).
- Return value format (e.g., image URL, optional metadata like dimensions or source).

Implementations should handle provider-specific errors and return consistent structures so the manager can unify results.

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)

### Provider: ItunesArtworkResolver (Apple Music/iTunes)
- Authentication: Typically no API key required; uses public iTunes search endpoints.
- Rate Limiting: Respects HTTP 429 responses and server-side throttling; implements backoff/retry where applicable.
- Image Quality Selection: Chooses higher-resolution images when available from iTunes results.
- Metadata Extraction: Extracts title, artist, album, and image URL from iTunes JSON responses.
- Error Handling: Maps network and parsing errors to standardized exceptions.

**Section sources**
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)

### Provider: SpotifyArtworkResolver (Spotify Catalog)
- Authentication: Requires OAuth access token configured via environment variables.
- Rate Limiting: Honors X-RateLimit-* headers and Retry-After; applies exponential backoff on 429.
- Image Quality Selection: Picks largest available image from Spotify’s album object.
- Metadata Extraction: Retrieves album name, artists, and cover image URLs from Spotify endpoints.
- Error Handling: Distinguishes between not found, unauthorized, and rate-limited states.

**Section sources**
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

### Provider: LastfmArtworkResolver (Last.fm Database)
- Authentication: Requires API key configured via environment variables.
- Rate Limiting: Enforces per-key request limits; backs off on 429 or error codes.
- Image Quality Selection: Selects highest resolution image from Last.fm’s size variants.
- Metadata Extraction: Parses artist info and track details to refine search results.
- Error Handling: Handles missing data gracefully and falls back to lower-quality images if needed.

**Section sources**
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

### Orchestration: ArtworkResolverManager
- Responsibilities:
  - Registers and selects providers based on configuration.
  - Coordinates search strategy building and result aggregation.
  - Delegates storage and caching decisions to ArtworkStorageService.
- Configuration:
  - Reads enabled providers and fallback order from config.
  - Applies global timeouts and retry policies.

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtwordResolverManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Search Strategy: ArtworkSearchStrategyBuilder, ArtistMatcher, TrackMatcher, TextNormalizer
- TextNormalizer: Cleans and canonicalizes artist/track names (lowercasing, punctuation removal, common stop words).
- ArtistMatcher: Matches ambiguous artist names against known entities and disambiguates using context.
- TrackMatcher: Aligns track names with release versions and feat. variants.
- ArtworkSearchStrategyBuilder: Composes these utilities into a ranked search plan used by providers.

```mermaid
flowchart TD
Start(["Input: artist, track"]) --> Normalize["TextNormalizer.normalize()"]
Normalize --> MatchArtist["ArtistMatcher.match()"]
MatchArtist --> MatchTrack["TrackMatcher.match()"]
MatchTrack --> BuildPlan["ArtworkSearchStrategyBuilder.build()"]
BuildPlan --> End(["Normalized Query + Ranking"])
```

**Diagram sources**
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)

**Section sources**
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)

### Storage and Proxy: ArtworkStorageService, ArtworkProxyController, ImageResource
- ArtworkStorageService:
  - Downloads images once and stores them locally.
  - Returns a stable path/URL for subsequent requests.
  - Manages cache keys based on normalized search inputs.
- ArtworkProxyController:
  - Accepts client requests with artist/track parameters.
  - Delegates to the resolver manager and serves the final image.
  - Adds caching headers and supports conditional requests.
- ImageResource:
  - Normalizes image metadata and URLs for consistent consumption.

```mermaid
classDiagram
class ArtworkStorageService {
+store(imageUrl) string
+getLocalUrl(key) string
+exists(key) bool
}
class ArtworkProxyController {
+handle(request) Response
}
class ImageResource {
+toResponse(data) array
}
ArtworkProxyController --> ArtworkStorageService : "uses"
ArtworkProxyController --> ImageResource : "formats"
```

**Diagram sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)

## Dependency Analysis
Providers depend on:
- External APIs (iTunes, Spotify, Last.fm).
- Local storage for caching images.
- Shared utilities for text normalization and matching.
- Configuration for credentials and behavior.

```mermaid
graph LR
A["ArtworkResolverContract"] --> B["ItunesArtworkResolver"]
A --> C["SpotifyArtworkResolver"]
A --> D["LastfmArtworkResolver"]
E["ArtworkResolverManager"] --> B
E --> C
E --> D
F["ArtworkSearchStrategyBuilder"] --> E
G["ArtistMatcher"] --> F
H["TrackMatcher"] --> F
I["TextNormalizer"] --> F
J["ArtworkStorageService"] --> E
K["ArtworkProxyController"] --> E
L["ImageResource"] --> K
M["Config radio.php"] --> E
```

**Diagram sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Performance Considerations
- Prefer cached images via ArtworkStorageService to minimize external calls.
- Use normalized search keys to maximize cache hits.
- Respect provider rate limits with exponential backoff and jitter.
- Choose appropriate image sizes to balance quality and bandwidth.
- Enable HTTP caching headers at the proxy layer to reduce repeated downloads.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Missing credentials: Ensure Spotify client ID/secret and Last.fm API key are set in environment variables and loaded by configuration.
- Rate limit errors: Observe Retry-After headers and backoff logic; consider reducing concurrent requests or enabling queue-based fetching.
- No results found: Verify normalized artist/track strings; check provider availability and region restrictions.
- Large images: Adjust quality selection to prefer smaller sizes for faster delivery.
- Storage permissions: Confirm write access to the storage directory used by ArtworkStorageService.

**Section sources**
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Conclusion
The artwork provider system offers a flexible, extensible architecture for retrieving high-quality images from multiple music services. By implementing the ArtworkResolverContract and leveraging shared matching and storage utilities, you can integrate new providers seamlessly while maintaining consistent performance and reliability.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Implementing a Custom Artwork Provider
Steps:
- Create a new class implementing ArtworkResolverContract.
- Implement search methods using your chosen service’s API.
- Handle authentication, rate limiting, and error mapping consistently.
- Return standardized results compatible with the manager and storage service.
- Register the provider in configuration or service container as needed.

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Provider-Specific Authentication
- Spotify: Configure OAuth client credentials via environment variables; obtain access tokens before querying catalog endpoints.
- Last.fm: Set API key in environment variables; include it in API requests.
- iTunes: Public endpoints typically do not require authentication.

**Section sources**
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)

### Rate Limiting Strategies
- Monitor HTTP status codes (especially 429) and Retry-After headers.
- Implement exponential backoff with jitter.
- Queue heavy background jobs to avoid bursts.
- Cache aggressively to reduce external calls.

**Section sources**
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

### Image Quality Selection Algorithms
- Prefer larger dimensions when available (e.g., Spotify album images, Last.fm size variants).
- Fall back to next-best size if primary fails.
- Normalize URLs and validate content types before storing.

**Section sources**
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)

### Metadata Extraction Processes
- Parse provider responses to extract artist, album, track, and image URLs.
- Normalize extracted fields using TextNormalizer and matchers.
- Store minimal metadata alongside images for future reference.

**Section sources**
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)

### Optimizing Image Downloads
- Use ArtworkStorageService to cache images locally.
- Leverage HTTP caching headers at the proxy layer.
- Batch background jobs for initial seeding of popular tracks/artists.

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

### Testing Provider Functionality
- Unit tests: Mock HTTP clients to simulate provider responses and edge cases.
- Integration tests: Use test credentials and sandbox environments where available.
- Assertions: Validate returned image URLs, metadata structure, and error handling paths.

**Section sources**
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

### Configuration and Environment Variables
- Configure provider enablement, fallback order, timeouts, and retry policies in radio.php.
- Set environment variables for credentials (Spotify, Last.fm).
- Ensure storage disk permissions allow writing images.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)