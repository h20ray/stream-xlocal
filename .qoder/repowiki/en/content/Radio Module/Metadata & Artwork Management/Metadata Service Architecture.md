# Metadata Service Architecture

<cite>
**Referenced Files in This Document**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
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
This document explains the MetadataService architecture for fetching and enriching metadata from streaming protocols and external sources. It covers how the service orchestrates providers, manages caching via RadioMetadataCache, and coordinates background jobs (FetchMetadataJob and FetchStationMetadataJob) to keep track and station information up to date. It also provides guidance on configuring metadata sources, implementing custom providers, handling rate limiting and timeouts, optimizing cache performance, and monitoring fetch operations.

## Project Structure
The metadata subsystem is implemented within the Radio module:
- Services orchestrate provider selection, artwork resolution, lyrics retrieval, and caching.
- Contracts define interfaces for providers and resolvers.
- Jobs perform asynchronous updates.
- Actions encapsulate higher-level workflows such as refresh and discovery.
- Controllers expose endpoints that trigger metadata operations.
- Configuration centralizes provider and resolver settings.

```mermaid
graph TB
subgraph "Radio Module"
MS["MetadataService"]
PM["ProviderManager"]
ARM["ArtworkResolverManager"]
LPM["LyricsProviderManager"]
RMC["RadioMetadataCache (Model)"]
FMJ["FetchMetadataJob"]
FSMJ["FetchStationMetadataJob"]
RMAct["RefreshMetadataAction"]
DSAct["DiscoverStationAction"]
MC["Front/MetadataController"]
CFG["Config/radio.php"]
end
MC --> RMAct
MC --> FSMJ
RMAct --> MS
FSAct --> MS
MS --> PM
MS --> ARM
MS --> LPM
MS --> RMC
FMJ --> MS
FSMJ --> MS
MS --> CFG
```

**Diagram sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- MetadataService: Central orchestrator for fetching and enriching metadata across providers, artwork resolvers, and lyrics providers; integrates with caching and background jobs.
- ProviderManager: Resolves and delegates to protocol-specific providers (e.g., Icecast, Shoutcast, AzuraCast).
- ArtworkResolverManager: Coordinates multiple artwork resolvers (e.g., Spotify, Last.fm, iTunes) and fallback strategies.
- LyricsProviderManager: Manages lyrics providers and fallbacks.
- RadioMetadataCache: Model representing cached metadata entries for tracks, artists, and albums.
- Background Jobs:
  - FetchMetadataJob: Asynchronously fetches and updates metadata for a specific track or stream.
  - FetchStationMetadataJob: Periodically or on-demand refreshes station-level metadata.
- Actions:
  - RefreshMetadataAction: High-level workflow to refresh metadata for a station or track.
  - DiscoverStationAction: Discovers and validates stations, optionally triggering metadata enrichment.
- Frontend Controller:
  - MetadataController: Exposes endpoints to trigger metadata operations and return results.

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)

## Architecture Overview
The MetadataService composes multiple providers and resolvers to build rich metadata for radio streams. It uses contracts to decouple implementations, enabling pluggable providers and resolvers. Caching is centralized through RadioMetadataCache to reduce redundant network calls. Background jobs ensure non-blocking updates and resilience under load.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "MetadataController"
participant Action as "RefreshMetadataAction"
participant Job as "FetchMetadataJob"
participant Service as "MetadataService"
participant Providers as "ProviderManager"
participant Artwork as "ArtworkResolverManager"
participant Lyrics as "LyricsProviderManager"
participant Cache as "RadioMetadataCache"
Client->>Controller : "Request metadata update"
Controller->>Action : "Invoke refresh workflow"
Action->>Job : "Dispatch async job"
Job->>Service : "Process metadata fetch"
Service->>Providers : "Resolve stream metadata"
Providers-->>Service : "Stream info"
Service->>Artwork : "Resolve artwork by artist/track"
Artwork-->>Service : "Artwork URL(s)"
Service->>Lyrics : "Fetch lyrics if available"
Lyrics-->>Service : "Lyrics content"
Service->>Cache : "Persist enriched metadata"
Cache-->>Service : "Persisted entry"
Service-->>Job : "Result summary"
Job-->>Action : "Completion status"
Action-->>Controller : "Status"
Controller-->>Client : "Response"
```

**Diagram sources**
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

## Detailed Component Analysis

### MetadataService
Responsibilities:
- Orchestrate provider selection and data normalization.
- Coordinate artwork and lyrics enrichment.
- Manage cache reads/writes and TTL policies.
- Handle retries, timeouts, and fallbacks.
- Emit events or logs for observability.

Key interactions:
- Uses ProviderManager to fetch raw metadata from streaming endpoints.
- Delegates artwork resolution to ArtworkResolverManager with fallback strategies.
- Retrieves lyrics via LyricsProviderManager with provider prioritization.
- Persists results into RadioMetadataCache keyed by identifiers (e.g., station ID, track hash).

Error handling and fallbacks:
- Graceful degradation when providers fail or return incomplete data.
- Timeouts and rate-limit backoff strategies.
- Fallback to previously cached values when fresh fetch fails.

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

### RadioMetadataCache Model
Purpose:
- Store normalized metadata for tracks, artists, and albums.
- Support efficient lookups and updates.
- Maintain versioning or timestamps for cache freshness.

Data model highlights:
- Identifiers for track, artist, album.
- Fields for titles, URLs, artwork links, lyrics references.
- Timestamps for last fetched and next refresh time.
- Optional fields for extra attributes (genre, bitrate, listeners).

Caching strategy:
- Key generation based on stable identifiers.
- TTL configuration per entity type.
- Atomic updates to avoid race conditions during concurrent refreshes.

**Section sources**
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

### Background Jobs
- FetchMetadataJob:
  - Triggered by actions or controllers to refresh metadata for a specific item.
  - Invokes MetadataService and persists results.
  - Implements retry logic and failure notifications.
- FetchStationMetadataJob:
  - Schedules periodic or on-demand updates for station-level metadata.
  - Can batch updates and respect rate limits.

Operational characteristics:
- Queue-backed execution for scalability.
- Idempotency to prevent duplicate work.
- Observability via logging and metrics.

**Section sources**
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)

### Provider Contracts and Managers
Contracts:
- ProviderContract: Defines interface for streaming protocol providers.
- ArtworkResolverContract: Interface for artwork resolvers.
- LyricsProviderContract: Interface for lyrics providers.

Managers:
- ProviderManager: Registers and selects providers based on stream URL patterns or configuration.
- ArtworkResolverManager: Chains resolvers with fallback order.
- LyricsProviderManager: Prioritizes providers and handles failures.

Extensibility:
- Implement new providers by adhering to contracts.
- Register providers/resolvers via configuration or service providers.

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

### Actions and Controllers
- RefreshMetadataAction:
  - Encapsulates the high-level refresh flow.
  - Dispatches background jobs and returns status.
- DiscoverStationAction:
  - Validates and discovers stations, optionally triggers metadata enrichment.
- MetadataController:
  - Exposes HTTP endpoints to initiate metadata operations and return responses.

**Section sources**
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)

### Configuration
- radio.php:
  - Centralizes provider and resolver settings.
  - Configures timeouts, rate limits, fallback orders, and cache TTLs.

Practical examples:
- Configure provider priorities and timeouts.
- Set artwork resolver fallback chain.
- Define lyrics provider precedence.
- Adjust cache TTLs per entity type.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)

## Dependency Analysis
The following diagram shows key dependencies among core components:

```mermaid
classDiagram
class MetadataService {
+fetchAndEnrich()
+persistToCache()
+handleFallbacks()
}
class ProviderManager {
+resolveProvider()
+fetchStreamMetadata()
}
class ArtworkResolverManager {
+resolveArtwork()
+fallbackChain()
}
class LyricsProviderManager {
+fetchLyrics()
+providerPriority()
}
class RadioMetadataCache {
+get()
+put()
+invalidate()
}
class FetchMetadataJob
class FetchStationMetadataJob
class ProviderContract
class ArtworkResolverContract
class LyricsProviderContract
MetadataService --> ProviderManager : "uses"
MetadataService --> ArtworkResolverManager : "uses"
MetadataService --> LyricsProviderManager : "uses"
MetadataService --> RadioMetadataCache : "reads/writes"
FetchMetadataJob --> MetadataService : "invokes"
FetchStationMetadataJob --> MetadataService : "invokes"
ProviderManager ..|> ProviderContract : "implements"
ArtworkResolverManager ..|> ArtworkResolverContract : "implements"
LyricsProviderManager ..|> LyricsProviderContract : "implements"
```

**Diagram sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)

## Performance Considerations
- Cache-first reads: Always check RadioMetadataCache before invoking providers to minimize network overhead.
- TTL tuning: Set appropriate TTLs per entity type to balance freshness and performance.
- Concurrency control: Use locks or idempotent keys to prevent duplicate fetches for the same entity.
- Batch updates: Prefer FetchStationMetadataJob for bulk refreshes to amortize costs.
- Rate limiting: Respect provider quotas and implement exponential backoff.
- Timeout management: Configure short timeouts for external calls and fast-fail with fallbacks.
- Artwork optimization: Normalize and deduplicate artwork URLs; consider proxying or resizing at edge.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and strategies:
- Provider failures:
  - Verify provider registration and configuration.
  - Inspect logs for timeout or connection errors.
  - Enable fallback resolvers and previous cache usage.
- Rate limit exceeded:
  - Monitor response headers and adjust request pacing.
  - Increase backoff intervals and queue depth.
- Stale metadata:
  - Validate TTL settings and cache invalidation triggers.
  - Ensure background jobs are running and not blocked.
- Artwork not resolving:
  - Check resolver priority and API credentials.
  - Confirm fallback chain includes alternative sources.
- Lyrics missing:
  - Validate provider availability and search terms normalization.
  - Review provider manager ordering and error handling.

Monitoring recommendations:
- Log key events: provider selection, resolver attempts, cache hits/misses, job dispatch/completion.
- Track metrics: latency, success rates, fallback usage, cache hit ratio.
- Alert on sustained failures or elevated error rates.

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Conclusion
The MetadataService architecture provides a robust, extensible system for enriching radio stream metadata. By leveraging contracts, managers, and background jobs, it supports multiple streaming protocols and external sources while maintaining performance through caching and resilient error handling. Proper configuration and monitoring ensure reliable operation and timely updates.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Examples

- Configuring metadata sources:
  - Set provider priorities and timeouts in radio.php.
  - Define artwork resolver fallback order and credentials.
  - Configure lyrics provider precedence and search parameters.

- Implementing custom metadata providers:
  - Implement ProviderContract for a new streaming protocol.
  - Register the provider via ProviderManager configuration.
  - Test with sample streams and validate normalization.

- Handling rate limiting and timeouts:
  - Configure backoff strategies and maximum retries.
  - Use FetchStationMetadataJob to throttle bulk updates.
  - Monitor and adjust TTLs based on provider stability.

- Optimizing cache performance:
  - Tune TTLs per entity type and invalidate on known changes.
  - Use atomic updates and idempotent keys.
  - Profile cache hit ratios and adjust strategies accordingly.

- Monitoring metadata fetch operations:
  - Instrument logs for provider and resolver calls.
  - Track job queue health and completion times.
  - Set alerts for error spikes and degraded performance.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)