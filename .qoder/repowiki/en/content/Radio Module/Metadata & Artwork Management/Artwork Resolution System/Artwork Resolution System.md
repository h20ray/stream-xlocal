# Artwork Resolution System

<cite>
**Referenced Files in This Document**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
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
This document explains the artwork resolution system used to fetch, process, and store album art for radio stations and tracks. It focuses on the strategy pattern implemented via a resolver contract and multiple concrete resolvers (iTunes, Spotify, Last.fm), coordinated by a central manager. The guide also covers the end-to-end pipeline from request to cached image, configuration of provider priorities, authentication handling, adding new providers, rate limiting, fallback strategies, error handling, and performance optimization for large-scale usage.

## Project Structure
The artwork subsystem is located under the Radio module’s Services/Artwork directory and integrates with HTTP controllers, models, and configuration:

```mermaid
graph TB
subgraph "Radio Module"
Contracts["Contracts<br/>ArtworkResolverContract"]
Manager["Services/Artwork<br/>ArtworkResolverManager"]
Resolvers["Services/Artwork<br/>ItunesArtworkResolver<br/>SpotifyArtworkResolver<br/>LastfmArtworkResolver"]
Utils["Services/Artwork<br/>TextNormalizer<br/>TrackMatcher<br/>ArtistMatcher"]
Storage["Services/Artwork<br/>ArtworkStorageService"]
Controller["Http/Controllers/Front<br/>ArtworkProxyController"]
Model["Models<br/>RadioStationImage"]
Config["Config<br/>radio.php"]
end
Controller --> Manager
Manager --> Resolvers
Manager --> Utils
Manager --> Storage
Storage --> Model
Manager -. reads .-> Config
```

**Diagram sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- Strategy Contract: Defines the interface that all artwork resolvers must implement, ensuring consistent input/output behavior across providers.
- Resolver Manager: Orchestrates the selection and execution order of resolvers based on configuration and runtime conditions.
- Concrete Resolvers: Implementations for iTunes, Spotify, and Last.fm, each encapsulating API-specific fetching logic and normalization.
- Matching Utilities: Text normalization and matching helpers to improve search accuracy across providers.
- Storage Service: Persists fetched images and manages caching metadata.
- Proxy Controller: Exposes an endpoint to serve artwork through a controlled proxy path.

Key responsibilities:
- Normalize artist and track names before searching.
- Attempt resolvers in priority order until one returns a valid result.
- Cache results locally to reduce external API calls.
- Provide fallbacks when upstream services fail or are rate-limited.

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

## Architecture Overview
The artwork resolution follows a clear pipeline:
- Request enters via the frontend controller.
- The manager normalizes inputs and iterates configured resolvers.
- Each resolver queries its provider and returns a normalized result if successful.
- The storage service persists the image and updates cache metadata.
- The controller serves the final image URL back to the client.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "ArtworkProxyController"
participant Manager as "ArtworkResolverManager"
participant Normalizer as "TextNormalizer"
participant Matcher as "TrackMatcher / ArtistMatcher"
participant Resolver as "Concrete Resolver"
participant Storage as "ArtworkStorageService"
participant DB as "RadioStationImage"
Client->>Controller : "GET /artwork/{artist}/{track}"
Controller->>Manager : "resolve(artist, track)"
Manager->>Normalizer : "normalize text"
Manager->>Matcher : "match candidates"
loop "Priority Order"
Manager->>Resolver : "fetchArtwork(normalized inputs)"
alt "Success"
Resolver-->>Manager : "image URL + metadata"
Manager->>Storage : "store(image, metadata)"
Storage->>DB : "persist record"
Manager-->>Controller : "resolved image info"
Controller-->>Client : "redirect/proxy image"
else "Failure"
Resolver-->>Manager : "error/no result"
end
end
Manager-->>Controller : "fallback or error"
Controller-->>Client : "default image or error response"
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

## Detailed Component Analysis

### Strategy Pattern: ArtworkResolverContract
The contract defines the method signature for resolving artwork given normalized artist and track information. All concrete resolvers implement this interface to ensure uniform integration with the manager.

```mermaid
classDiagram
class ArtworkResolverContract {
+ "resolve(artist, track) Result"
}
class ItunesArtworkResolver
class SpotifyArtworkResolver
class LastfmArtworkResolver
ItunesArtworkResolver ..|> ArtworkResolverContract
SpotifyArtworkResolver ..|> ArtworkResolverContract
LastfmArtworkResolver ..|> ArtworkResolverContract
```

**Diagram sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)

### Central Coordinator: ArtworkResolverManager
Responsibilities:
- Load resolver list and their priorities from configuration.
- Normalize inputs using TextNormalizer and apply TrackMatcher/ArtistMatcher to improve search quality.
- Iterate resolvers in priority order, handling errors and timeouts.
- Persist successful results via ArtworkStorageService.
- Provide fallback behavior when all resolvers fail.

```mermaid
flowchart TD
Start(["Start resolve"]) --> Normalize["Normalize artist and track"]
Normalize --> BuildCandidates["Build candidate pairs"]
BuildCandidates --> LoopResolvers{"Iterate resolvers by priority"}
LoopResolvers --> TryResolver["Call resolver.resolve()"]
TryResolver --> Success{"Result valid?"}
Success --> |Yes| Store["Store image via ArtworkStorageService"]
Store --> Return["Return resolved image info"]
Success --> |No| NextResolver["Try next resolver"]
NextResolver --> LoopResolvers
LoopResolvers --> Exhausted["All resolvers exhausted"]
Exhausted --> Fallback["Apply fallback/default image"]
Fallback --> End(["End"])
Return --> End
```

**Diagram sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)

### Concrete Resolvers
- ItunesArtworkResolver: Queries iTunes search endpoints and extracts cover URLs.
- SpotifyArtworkResolver: Uses Spotify Web API to find album art; may require OAuth tokens.
- LastfmArtworkResolver: Calls Last.fm API for track metadata and associated images.

Each resolver implements the contract and encapsulates provider-specific authentication, request formatting, parsing, and error handling.

```mermaid
classDiagram
class ItunesArtworkResolver {
+ "resolve(artist, track) Result"
- "configureAuth()"
- "parseResponse(data)"
}
class SpotifyArtworkResolver {
+ "resolve(artist, track) Result"
- "getAccessToken()"
- "searchAlbum(artist, track)"
}
class LastfmArtworkResolver {
+ "resolve(artist, track) Result"
- "buildSignature(params)"
- "fetchTrackInfo(artist, track)"
}
```

**Diagram sources**
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

**Section sources**
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

### Matching and Normalization Utilities
- TextNormalizer: Cleans and standardizes strings (lowercasing, punctuation removal, common abbreviations).
- TrackMatcher: Computes similarity between candidate track names and requested track.
- ArtistMatcher: Computes similarity between candidate artists and requested artist.

These utilities increase match accuracy and reduce unnecessary API calls by narrowing candidate sets.

```mermaid
classDiagram
class TextNormalizer {
+ "normalize(text) string"
}
class TrackMatcher {
+ "score(requested, candidate) float"
}
class ArtistMatcher {
+ "score(requested, candidate) float"
}
```

**Diagram sources**
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)

**Section sources**
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)

### Storage and Caching: ArtworkStorageService and RadioStationImage
- ArtworkStorageService: Downloads images, computes checksums, writes files to disk, and records metadata.
- RadioStationImage: Model representing stored artwork entries, including identifiers, file paths, and timestamps.

```mermaid
classDiagram
class ArtworkStorageService {
+ "store(imageUrl, metadata) StoredImage"
- "download(url) bytes"
- "computeChecksum(bytes) string"
- "writeFile(path, bytes) void"
}
class RadioStationImage {
+ "id"
+ "checksum"
+ "path"
+ "metadata"
+ "created_at"
}
ArtworkStorageService --> RadioStationImage : "persists"
```

**Diagram sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

### Frontend Integration: ArtworkProxyController
Exposes a controlled endpoint to serve artwork. Responsibilities include:
- Validating incoming parameters.
- Delegating resolution to the manager.
- Returning a redirect or proxied image stream.
- Applying default fallback images when resolution fails.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "ArtworkProxyController"
participant Manager as "ArtworkResolverManager"
participant Storage as "ArtworkStorageService"
Client->>Controller : "GET /artwork/{artist}/{track}"
Controller->>Manager : "resolve(artist, track)"
Manager-->>Controller : "image URL or null"
alt "Resolved"
Controller->>Storage : "ensure cached"
Controller-->>Client : "redirect to cached image"
else "Not Resolved"
Controller-->>Client : "serve default image"
end
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

**Section sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

## Dependency Analysis
The following diagram shows how components depend on each other and where configuration influences behavior:

```mermaid
graph LR
Config["radio.php"] --> Manager["ArtworkResolverManager"]
Manager --> Contract["ArtworkResolverContract"]
Manager --> Utils["TextNormalizer / TrackMatcher / ArtistMatcher"]
Manager --> ResA["ItunesArtworkResolver"]
Manager --> ResB["SpotifyArtworkResolver"]
Manager --> ResC["LastfmArtworkResolver"]
Manager --> Storage["ArtworkStorageService"]
Storage --> Model["RadioStationImage"]
Controller["ArtworkProxyController"] --> Manager
```

**Diagram sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)

## Performance Considerations
- Prioritize fast providers first: Configure higher-priority resolvers that respond quickly and have generous quotas.
- Normalize early: Use TextNormalizer and matcher utilities to reduce failed searches and downstream calls.
- Cache aggressively: Ensure ArtworkStorageService stores images and metadata to avoid repeated downloads.
- Timeouts and retries: Set reasonable timeouts per resolver and implement exponential backoff for transient failures.
- Rate limiting: Respect provider limits; consider local throttling and queuing for high-throughput scenarios.
- Image processing: Resize or compress images at write time to minimize bandwidth and storage costs.
- Parallelism: If safe, attempt multiple resolvers concurrently with short timeouts and pick the fastest success.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and remedies:
- Authentication failures: Verify provider credentials and token refresh flows in resolvers.
- Rate limit errors: Back off and retry; adjust priorities and enable caching.
- Network timeouts: Increase timeout thresholds and add circuit breakers around external calls.
- Mismatched results: Improve normalization rules and matcher scoring thresholds.
- Disk/storage errors: Check filesystem permissions and available space; validate checksums after download.

Operational checks:
- Inspect logs around resolver attempts and storage operations.
- Validate configuration keys for provider priorities and feature flags.
- Confirm that the proxy controller routes requests correctly and serves fallback images.

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

## Conclusion
The artwork resolution system leverages a clean strategy pattern with a central manager coordinating multiple providers. By normalizing inputs, prioritizing resolvers, caching results, and providing robust fallbacks, it delivers reliable artwork retrieval at scale. Extensibility is straightforward: implement the contract, register the resolver, and configure priorities.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Adding a New Artwork Provider
Steps:
- Implement the resolver contract with your provider-specific logic.
- Register the resolver with the manager and set its priority in configuration.
- Add any required authentication settings to configuration.
- Test end-to-end via the proxy controller.

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Configuring Provider Priorities
- Adjust the ordered list of resolvers in configuration to reflect reliability and speed.
- Use environment variables to switch priorities per environment.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)

### Handling API Authentication
- For providers requiring tokens (e.g., Spotify), implement secure token acquisition and refresh within the resolver.
- Store secrets in environment variables and access them via configuration.

**Section sources**
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Managing Image Caching
- Ensure ArtworkStorageService writes images deterministically using checksums.
- Serve cached images via the proxy controller to reduce load times.

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

### Rate Limiting and Fallback Strategies
- Implement per-resolver rate limiting and global throttling.
- Define fallback chains: primary resolvers -> secondary resolvers -> default image.

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)