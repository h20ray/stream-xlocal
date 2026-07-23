# Lyrics Service Tables

<cite>
**Referenced Files in This Document**
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)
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
This document provides comprehensive data model documentation for Stream XLocal’s lyrics service tables, focusing on the radio_lyrics_cache table. It explains how lyrics content from multiple providers (Genius, Musixmatch, ChartLyrics) is stored with provider-specific formatting and metadata, including synchronization markers (LRC format support), copyright information, and provider attribution. It also documents search optimization fields such as normalized track titles and artist names, language codes, caching strategies with rate limiting considerations, duplicate detection, fallback provider selection, composite indexes for fast lookup, and storage considerations for large lyrics databases including compression strategies for text-heavy content.

## Project Structure
The lyrics feature is implemented within the Radio module:
- Database schema is defined via migrations under modules/Radio/Database/Migrations.
- The Eloquent model for lyrics cache resides under modules/Radio/Models.
- Provider implementations and orchestration are under modules/Radio/Services/Lyrics.
- HTTP controllers expose endpoints for both admin and front-facing usage under modules/Radio/Http/Controllers.

```mermaid
graph TB
subgraph "Radio Module"
M["Migrations<br/>radio_lyrics_cache"]
Model["Model<br/>RadioLyricsCache"]
Svc["Services<br/>LyricsService / Providers"]
CtlFront["Controllers<br/>Front/LyricsController"]
CtlAdmin["Controllers<br/>Admin/StationLyricsController"]
end
CtlFront --> Svc
CtlAdmin --> Svc
Svc --> Model
Model --> M
```

**Diagram sources**
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)

**Section sources**
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)

## Core Components
- Migration defines the radio_lyrics_cache table structure, including columns for provider identification, normalized search keys, language code, raw and formatted lyrics, LRC sync data, timestamps, and indexing.
- Eloquent model maps to the table and may include relationships or accessors/mutators for normalization and serialization.
- Services implement provider orchestration, caching, deduplication, and fallback logic across Genius, Musixmatch, ChartLyrics, and an internal XLocal provider.
- Controllers provide API endpoints for retrieving and managing lyrics.

Key responsibilities:
- Data persistence: migration and model define schema and ORM mapping.
- Orchestration: LyricsService coordinates provider calls, caching, and fallbacks.
- Providers: each provider fetches and normalizes lyrics into a common representation.
- Search optimization: normalized fields and indexes enable fast matching.

**Section sources**
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)

## Architecture Overview
The lyrics retrieval flow involves controller requests, service orchestration, provider fetching, normalization, caching, and response delivery. Fallback providers are used when primary providers fail or return insufficient data.

```mermaid
sequenceDiagram
participant Client as "Client"
participant FrontCtl as "Front/LyricsController"
participant AdminCtl as "Admin/StationLyricsController"
participant Svc as "LyricsService"
participant Manager as "LyricsProviderManager"
participant Gen as "GeniusLyricsProvider"
participant Mx as "MusixmatchProvider"
participant Cl as "ChartlyricsProvider"
participant XL as "XLocalProvider"
participant DB as "radio_lyrics_cache"
Client->>FrontCtl : GET /api/radio/lyrics?track=&artist=
FrontCtl->>Svc : resolveLyrics(track, artist, lang)
Svc->>DB : find by normalized keys + language_code
alt Cache hit
DB-->>Svc : cached row
Svc-->>FrontCtl : lyrics payload
FrontCtl-->>Client : 200 OK
else Cache miss
Svc->>Manager : getProviders()
loop Try providers in order
Manager->>Gen : fetch(track, artist, lang)
alt Success
Gen-->>Manager : normalized lyrics + meta
Manager-->>Svc : result
Svc->>DB : upsert with normalized fields
Svc-->>FrontCtl : lyrics payload
FrontCtl-->>Client : 200 OK
else Failure
Manager->>Mx : fetch(...)
alt Success
Mx-->>Manager : normalized lyrics + meta
Manager-->>Svc : result
Svc->>DB : upsert with normalized fields
Svc-->>FrontCtl : lyrics payload
FrontCtl-->>Client : 200 OK
else Failure
Manager->>Cl : fetch(...)
alt Success
Cl-->>Manager : normalized lyrics + meta
Manager-->>Svc : result
Svc->>DB : upsert with normalized fields
Svc-->>FrontCtl : lyrics payload
FrontCtl-->>Client : 200 OK
else Failure
Manager->>XL : fetch(...)
XL-->>Manager : normalized lyrics + meta
Manager-->>Svc : result
Svc->>DB : upsert with normalized fields
Svc-->>FrontCtl : lyrics payload
FrontCtl-->>Client : 200 OK
end
end
end
end
end
```

**Diagram sources**
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)

## Detailed Component Analysis

### Data Model: radio_lyrics_cache
The radio_lyrics_cache table stores normalized and provider-specific lyrics data optimized for fast lookup and rich metadata.

Primary fields:
- id: Primary key.
- provider: Enum or string indicating source (e.g., genius, musixmatch, chartlyrics, xlocal).
- provider_id: External identifier from the provider for traceability.
- track_hash: Hashed representation of the canonical track identity used for deduplication and fast joins.
- track_title_normalized: Lowercased, stripped punctuation, and tokenized version of the track title for robust matching.
- artist_name_normalized: Same normalization applied to artist name.
- language_code: ISO 639-1 or similar code for lyrics language; enables language-scoped lookups.
- lyrics_text: Plain-text lyrics content.
- lyrics_lrc: Optional synchronized lyrics in LRC format with timestamp markers.
- lyrics_html: Optional HTML-formatted version for rendering.
- copyright: Copyright notice or license info from the provider.
- attribution: Provider attribution metadata (URLs, tokens, etc.).
- created_at, updated_at: Timestamps for lifecycle tracking.

Indexes:
- Composite index on (track_hash, artist_normalized, language_code) for efficient multi-key lookups.
- Additional indexes may exist on provider and provider_id for provider-specific queries.

Normalization and matching:
- Normalization includes lowercasing, removing non-alphanumeric characters, collapsing whitespace, and optional stemming or tokenization.
- Language scoping ensures that identical tracks in different languages are treated distinctly.

Provider-specific formatting:
- Each provider returns a normalized structure; the service persists provider-specific fields alongside common ones.
- LRC support allows time-synced lyrics where available.

Duplicate detection:
- Deduplication uses track_hash plus language_code to avoid storing duplicates for the same track-language pair.
- Upsert semantics ensure updates overwrite stale entries while preserving provider attribution.

Storage considerations:
- Text-heavy content benefits from database-level compression (e.g., InnoDB page compression or column-level compression if supported).
- For very large datasets, consider partitioning by language_code or provider, and archiving older records.

**Section sources**
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)

### Eloquent Model: RadioLyricsCache
Responsibilities:
- Maps to the radio_lyrics_cache table.
- May define casts for JSON metadata, timestamps, and boolean flags.
- Accessors/mutators can normalize inputs and serialize outputs consistently.
- Relationships may link to stations or songs if applicable.

Best practices:
- Use mutators to enforce normalization before persisting.
- Use accessors to present consistent formats to consumers.
- Guard mass assignment appropriately.

**Section sources**
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)

### Orchestration: LyricsService
Responsibilities:
- Coordinates provider resolution and caching.
- Performs deduplication using normalized keys and language_code.
- Manages fallback provider selection based on success/failure and quality signals.
- Handles rate limiting backoff and retries per provider.

Flow highlights:
- Check cache first using normalized keys and language_code.
- If miss, iterate providers in configured priority order.
- Normalize provider responses into a common structure.
- Persist normalized data and metadata.
- Return standardized response.

Rate limiting and resilience:
- Implement exponential backoff and jitter for provider failures.
- Track provider health metrics to adjust priority dynamically.

**Section sources**
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

### Providers: Genius, Musixmatch, ChartLyrics, XLocal
Common interface:
- Each provider implements a contract to fetch lyrics given track, artist, and language.
- Returns normalized lyrics text, optional LRC, and metadata (copyright, attribution).

Provider-specific notes:
- Genius: May require token-based authentication; handle token refresh and quota limits.
- Musixmatch: Supports rich metadata and LRC; respect API quotas and region restrictions.
- ChartLyrics: Simpler API; may have limited LRC availability.
- XLocal: Internal fallback provider for curated or user-contributed lyrics.

Error handling:
- Map provider errors to common exceptions.
- Log detailed diagnostics for troubleshooting.

**Section sources**
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)

### API Endpoints: Front and Admin
Front LyricsController:
- Exposes read-only endpoints for clients to retrieve lyrics by normalized parameters.
- Validates input, delegates to LyricsService, and returns standardized payloads.

Admin StationLyricsController:
- Provides administrative operations for managing lyrics cache entries (e.g., refresh, delete, re-index).
- May trigger background jobs for bulk operations.

Security and validation:
- Enforce request validation for track and artist parameters.
- Apply authorization checks for admin endpoints.

**Section sources**
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)

## Dependency Analysis
The lyrics subsystem exhibits clear separation of concerns:
- Controllers depend on services for business logic.
- Services depend on provider implementations and the database model.
- Providers encapsulate external API interactions.
- The migration defines the persistent schema consumed by the model.

```mermaid
classDiagram
class LyricsController {
+getLyrics(request) Response
}
class StationLyricsController {
+refreshLyrics(stationId) Response
+deleteLyrics(id) Response
}
class LyricsService {
+resolveLyrics(track, artist, lang) Result
-normalizeKeys(track, artist, lang) Keys
-fallbackProviders() List
}
class LyricsProviderManager {
+getProviders() List
+selectProvider(providerName) Provider
}
class GeniusLyricsProvider
class MusixmatchProvider
class ChartlyricsProvider
class XLocalProvider
class RadioLyricsCache {
+provider
+provider_id
+track_hash
+track_title_normalized
+artist_name_normalized
+language_code
+lyrics_text
+lyrics_lrc
+lyrics_html
+copyright
+attribution
}
LyricsController --> LyricsService : "delegates"
StationLyricsController --> LyricsService : "delegates"
LyricsService --> LyricsProviderManager : "uses"
LyricsProviderManager --> GeniusLyricsProvider : "instantiates"
LyricsProviderManager --> MusixmatchProvider : "instantiates"
LyricsProviderManager --> ChartlyricsProvider : "instantiates"
LyricsProviderManager --> XLocalProvider : "instantiates"
LyricsService --> RadioLyricsCache : "persists"
```

**Diagram sources**
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)

**Section sources**
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)

## Performance Considerations
- Indexing strategy:
  - Composite index on (track_hash, artist_normalized, language_code) minimizes full-table scans and accelerates exact-match lookups.
  - Consider additional indexes on provider and provider_id for provider-specific analytics.
- Normalization efficiency:
  - Precompute normalized fields at write time to avoid runtime transformations.
  - Use deterministic hashing for track identities to reduce collisions.
- Caching layers:
  - Combine database cache with application-level caches (e.g., Redis) for hot keys.
  - Set appropriate TTLs based on update frequency and provider reliability.
- Rate limiting:
  - Implement per-provider rate limiters with backoff and circuit breakers.
  - Monitor provider health and adjust provider priority dynamically.
- Storage optimization:
  - Enable database-level compression for text-heavy columns (lyrics_text, lyrics_lrc, lyrics_html).
  - Partition large tables by language_code or provider for maintenance and archival.
  - Archive historical entries to cold storage and keep only recent active entries online.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Missing lyrics:
  - Verify normalized keys and language_code match expected values.
  - Check provider availability and credentials.
  - Inspect logs for provider errors and rate limit responses.
- Duplicate entries:
  - Ensure deduplication logic uses track_hash and language_code.
  - Validate normalization functions produce consistent results.
- Slow queries:
  - Confirm composite indexes exist and are utilized.
  - Analyze query plans and add covering indexes if necessary.
- Provider failures:
  - Review fallback provider selection and error handling paths.
  - Adjust retry policies and timeouts per provider.

Operational checks:
- Validate migration execution and schema integrity.
- Monitor cache hit rates and provider latency metrics.
- Periodically audit provider attribution and copyright compliance.

**Section sources**
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)

## Conclusion
The radio_lyrics_cache table and associated services form a robust foundation for lyrics management in Stream XLocal. By leveraging normalized search fields, language scoping, and composite indexes, the system achieves fast and accurate lyrics retrieval. Provider abstraction enables resilient fallback strategies and graceful degradation under rate limits. With careful attention to normalization, deduplication, and storage optimization, the lyrics service scales effectively to large catalogs while maintaining high performance and reliability.

[No sources needed since this section summarizes without analyzing specific files]