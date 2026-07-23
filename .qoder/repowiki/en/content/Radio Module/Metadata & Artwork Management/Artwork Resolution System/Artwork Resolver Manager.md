# Artwork Resolver Manager

<cite>
**Referenced Files in This Document**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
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
The Artwork Resolver Manager is the central coordinator for artwork resolution across multiple external providers. It implements the strategy pattern to orchestrate a prioritized pipeline of resolvers, applying fallback strategies when primary sources fail and aggregating results from multiple sources. The manager normalizes inputs, delegates matching and fetching, and integrates with storage and caching layers to optimize performance and reliability.

## Project Structure
The artwork subsystem is organized under modules/Radio/Services/Artwork and related contracts and controllers:
- Contracts define the resolver interface used by all implementations.
- Resolvers implement provider-specific logic (e.g., iTunes, Last.fm, Spotify).
- The manager coordinates registration, prioritization, and execution of resolvers.
- Supporting utilities handle text normalization, artist/track matching, and storage.
- A front-end controller proxies artwork requests through the manager.

```mermaid
graph TB
subgraph "Artwork Subsystem"
Contract["ArtworkResolverContract"]
Manager["ArtworkResolverManager"]
Builder["ArtworkSearchStrategyBuilder"]
Normalizer["TextNormalizer"]
MatcherA["ArtistMatcher"]
MatcherT["TrackMatcher"]
Storage["ArtworkStorageService"]
Provider1["ItunesArtworkResolver"]
Provider2["LastfmArtworkResolver"]
Provider3["SpotifyArtworkResolver"]
Controller["ArtworkProxyController"]
end
Controller --> Manager
Manager --> Builder
Manager --> Normalizer
Manager --> MatcherA
Manager --> MatcherT
Manager --> Storage
Manager --> Provider1
Manager --> Provider2
Manager --> Provider3
Provider1 --> Contract
Provider2 --> Contract
Provider3 --> Contract
```

**Diagram sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)

## Core Components
- ArtworkResolverContract: Defines the contract that all artwork resolvers must implement, ensuring consistent interfaces for search and fetch operations.
- ArtworkResolverManager: Orchestrates the resolution pipeline, manages provider registration, applies prioritization, handles fallbacks, aggregates results, and integrates with storage and matching utilities.
- Strategy Builder: Builds and configures the ordered list of resolvers based on configuration or runtime decisions.
- TextNormalizer: Standardizes artist and track names to improve matching accuracy across providers.
- ArtistMatcher and TrackMatcher: Provide fuzzy or heuristic matching to align incoming queries with provider expectations.
- ArtworkStorageService: Persists resolved artwork and supports cache lookups to reduce redundant network calls.
- Provider Implementations: Concrete resolvers for iTunes, Last.fm, and Spotify, each implementing the contract and handling provider-specific API interactions.
- ArtworkProxyController: Exposes an HTTP endpoint that delegates artwork retrieval to the manager and returns proxied images.

Key responsibilities of the manager include:
- Initialization: Loading configured providers and building the strategy order.
- Registration: Allowing dynamic addition or reordering of resolvers.
- Pipeline Orchestration: Executing resolvers in priority order with fallbacks.
- Result Aggregation: Combining outputs from multiple providers and selecting the best result.
- Error Handling: Capturing and surfacing errors while continuing the pipeline.
- Caching Integration: Leveraging storage service for cached responses where applicable.

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

## Architecture Overview
The system uses a strategy-based pipeline managed by the ArtworkResolverManager. Requests enter via the proxy controller, which delegates to the manager. The manager normalizes input, builds or retrieves the ordered strategy list, and executes resolvers sequentially with fallback behavior. Results are aggregated and optionally cached before returning to the caller.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "ArtworkProxyController"
participant Manager as "ArtworkResolverManager"
participant Builder as "ArtworkSearchStrategyBuilder"
participant Normalizer as "TextNormalizer"
participant Matchers as "ArtistMatcher / TrackMatcher"
participant Providers as "Resolvers (iTunes/Last.fm/Spotify)"
participant Storage as "ArtworkStorageService"
Client->>Controller : "Request artwork"
Controller->>Manager : "resolve(artist, track, options)"
Manager->>Builder : "buildStrategy()"
Builder-->>Manager : "ordered resolvers"
Manager->>Normalizer : "normalize(artist, track)"
Manager->>Matchers : "match(normalized data)"
loop "Priority Order"
Manager->>Providers : "search(matched query)"
Providers-->>Manager : "result or error"
alt "Provider success"
Manager->>Storage : "cache(result)"
Manager-->>Controller : "best result"
else "Provider failure"
Manager->>Providers : "next provider"
end
end
Controller-->>Client : "proxied image or fallback"
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

## Detailed Component Analysis

### ArtworkResolverManager
Role: Central orchestrator implementing the strategy pattern for artwork resolution. Responsibilities include initialization, provider registration, pipeline orchestration, prioritization, fallback handling, result aggregation, and integration with storage and matching utilities.

Initialization process:
- Loads configured providers and constructs the ordered strategy list using the strategy builder.
- Injects dependencies such as text normalizer, matchers, and storage service.
- Validates provider availability and readiness.

Provider registration mechanism:
- Supports adding new resolvers dynamically or via configuration.
- Allows setting explicit priorities to control execution order.
- Enables toggling providers on/off at runtime.

Resolution pipeline orchestration:
- Normalizes incoming artist and track names.
- Applies matching heuristics to refine queries per provider.
- Executes resolvers in priority order; on success, caches and returns the result.
- On failure, continues to the next provider until a successful response or exhaustion.

Provider prioritization and fallback strategies:
- Priorities determine the sequence of attempts.
- Fallback rules can be configured per provider type or globally.
- Errors are captured and logged without halting the pipeline.

Result aggregation:
- Collects candidate results from multiple providers.
- Selects the best result based on quality signals (e.g., resolution, relevance).
- Merges metadata if needed and standardizes output format.

Concurrency considerations:
- Sequential execution ensures deterministic ordering and simplifies rate limiting.
- For high-throughput scenarios, consider parallelizing independent providers with careful error isolation and result deduplication.

API rate limit management:
- Integrate throttling or token bucket mechanisms around provider calls.
- Use exponential backoff on transient failures.
- Cache aggressively to reduce repeated calls.

Caching strategies at the manager level:
- Cache successful results keyed by normalized query and provider signature.
- Respect provider TTL and invalidate on updates.
- Store both image bytes and metadata for efficient serving.

Error handling patterns:
- Distinguish between transient and permanent errors.
- Log detailed context (provider, query, error code).
- Surface user-friendly messages while preserving diagnostic info.

Debugging techniques:
- Enable verbose logging for each step (normalization, matching, provider call, caching).
- Inspect the final aggregated result and intermediate provider outputs.
- Validate provider credentials and endpoints.

```mermaid
classDiagram
class ArtworkResolverManager {
+initialize()
+registerProvider(provider, priority)
+resolve(artist, track, options)
-buildStrategy()
-executePipeline(resolvers, query)
-aggregateResults(results)
-handleFallback(provider, error)
-cacheResult(key, result)
}
class ArtworkSearchStrategyBuilder {
+buildStrategy()
}
class TextNormalizer {
+normalize(text)
}
class ArtistMatcher {
+match(artist)
}
class TrackMatcher {
+match(track)
}
class ArtworkStorageService {
+get(key)
+set(key, value, ttl)
}
class ItunesArtworkResolver
class LastfmArtworkResolver
class SpotifyArtworkResolver
ArtworkResolverManager --> ArtworkSearchStrategyBuilder : "uses"
ArtworkResolverManager --> TextNormalizer : "uses"
ArtworkResolverManager --> ArtistMatcher : "uses"
ArtworkResolverManager --> TrackMatcher : "uses"
ArtworkResolverManager --> ArtworkStorageService : "uses"
ArtworkResolverManager --> ItunesArtworkResolver : "executes"
ArtworkResolverManager --> LastfmArtworkResolver : "executes"
ArtworkResolverManager --> SpotifyArtworkResolver : "executes"
```

**Diagram sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

### Provider Implementations
Each provider implements the resolver contract and encapsulates provider-specific logic:
- ItunesArtworkResolver: Queries iTunes services for album art.
- LastfmArtworkResolver: Uses Last.fm APIs to find cover images.
- SpotifyArtworkResolver: Retrieves artwork via Spotify’s catalog.

Common implementation concerns:
- Authentication and API key management.
- Request formatting and response parsing.
- Error mapping to standardized exceptions.
- Rate limit compliance and retry/backoff policies.

```mermaid
classDiagram
class ArtworkResolverContract {
<<interface>>
+search(query)
}
class ItunesArtworkResolver {
+search(query)
}
class LastfmArtworkResolver {
+search(query)
}
class SpotifyArtworkResolver {
+search(query)
}
ItunesArtworkResolver ..|> ArtworkResolverContract
LastfmArtworkResolver ..|> ArtworkResolverContract
SpotifyArtworkResolver ..|> ArtworkResolverContract
```

**Diagram sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

### Supporting Utilities
- TextNormalizer: Cleans and standardizes strings to improve cross-provider matching.
- ArtistMatcher and TrackMatcher: Apply fuzzy matching and synonym resolution to align queries with provider expectations.
- ArtworkStorageService: Provides get/set operations with TTL support and path management for persisted images.

These utilities enhance robustness and performance by reducing false negatives and minimizing redundant network calls.

**Section sources**
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

### Frontend Integration
The ArtworkProxyController exposes an endpoint that accepts artist and track parameters, delegates resolution to the manager, and serves the resulting image. It may also apply additional caching headers and fallback images when no result is available.

**Section sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

## Dependency Analysis
The manager depends on several components:
- Strategy builder for constructing ordered resolvers.
- Matching utilities for query refinement.
- Storage service for caching and persistence.
- Multiple provider implementations adhering to the contract.

```mermaid
graph LR
Manager["ArtworkResolverManager"] --> Builder["ArtworkSearchStrategyBuilder"]
Manager --> Normalizer["TextNormalizer"]
Manager --> MatcherA["ArtistMatcher"]
Manager --> MatcherT["TrackMatcher"]
Manager --> Storage["ArtworkStorageService"]
Manager --> P1["ItunesArtworkResolver"]
Manager --> P2["LastfmArtworkResolver"]
Manager --> P3["SpotifyArtworkResolver"]
```

**Diagram sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkSearchStrategyBuilder.php](file://modules/Radio/Services/Artwork/ArtworkSearchStrategyBuilder.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

## Performance Considerations
- Prefer sequential execution with strong caching to minimize latency spikes and respect provider limits.
- Normalize and match early to reduce failed provider calls.
- Cache results with appropriate TTLs aligned to provider update frequencies.
- Monitor provider response times and adjust priorities accordingly.
- Consider parallel execution only if providers are independent and rate limits allow; ensure result deduplication and error isolation.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and diagnostics:
- Provider authentication failures: Verify credentials and endpoint URLs.
- Rate limit errors: Implement backoff and throttle requests; increase cache hit ratio.
- Poor matching: Review normalization and matcher configurations; expand synonyms and aliases.
- Missing results: Inspect fallback chain and provider availability; enable verbose logs.
- Stale cache: Adjust TTLs and invalidate keys when upstream data changes.

Operational tips:
- Log provider name, query, status codes, and error messages.
- Track metrics like resolution time, cache hit rate, and provider success rates.
- Use health checks to detect provider outages and automatically demote failing providers.

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

## Conclusion
The Artwork Resolver Manager provides a robust, extensible framework for resolving artwork across multiple providers. By leveraging the strategy pattern, it enables flexible prioritization, resilient fallbacks, and efficient result aggregation. With proper normalization, matching, caching, and monitoring, the system delivers reliable artwork retrieval even under varying provider conditions.

[No sources needed since this section summarizes without analyzing specific files]