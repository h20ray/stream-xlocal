# Artwork Processing & Storage

<cite>
**Referenced Files in This Document**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [filesystems.php](file://config/filesystems.php)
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
This document explains the artwork processing and storage subsystem used to fetch, normalize, match, transform, cache, and serve album art for radio stations. It focuses on:
- ArtworkStorageService: orchestrating downloads, format conversion, resizing, and persistent storage management
- TextNormalizer: standardizing artist names and track titles to improve matching accuracy across providers
- TrackMatcher: intelligent artwork association using audio metadata, fuzzy string matching, and confidence scoring
- Integration points with resolvers (iTunes, Last.fm, Spotify), proxy serving, and storage backends
- Practical guidance for configuration, customization, tuning, caching, CDN integration, backups, and cleanup

## Project Structure
The artwork subsystem is implemented under modules/Radio/Services/Artwork and integrates with HTTP controllers, models, and filesystem configuration.

```mermaid
graph TB
subgraph "Artwork Services"
ASM["ArtworkResolverManager"]
ITS["ItunesArtworkResolver"]
LFM["LastfmArtworkResolver"]
SPT["SpotifyArtworkResolver"]
TSM["TrackMatcher"]
ANM["ArtistMatcher"]
TN["TextNormalizer"]
ASS["ArtworkStorageService"]
end
subgraph "HTTP Layer"
APC["ArtworkProxyController"]
end
subgraph "Persistence"
RSI["RadioStationImage"]
FS["Filesystem Config"]
end
ASM --> ITS
ASM --> LFM
ASM --> SPT
ASM --> ASS
TSM --> TN
TSM --> ANM
ASS --> RSI
ASS --> FS
APC --> ASS
```

**Diagram sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [filesystems.php](file://config/filesystems.php)

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [filesystems.php](file://config/filesystems.php)

## Core Components
- ArtworkStorageService: Central service that coordinates fetching images from multiple resolvers, normalizing text inputs, performing matching, transforming images (format conversion, resizing), and persisting them via configured storage disks.
- TextNormalizer: Utility for canonicalizing strings (artist names, track titles) by removing punctuation, normalizing case, collapsing whitespace, and applying provider-specific rules to improve matching.
- TrackMatcher: Algorithm that correlates incoming audio metadata with candidate artwork entries using normalized text, fuzzy matching, and a confidence scoring mechanism to select the best match.
- ArtistMatcher: Helper focused on artist name normalization and similarity evaluation, often used by TrackMatcher.
- ArtworkResolverManager: Registry and dispatcher for artwork resolvers (iTunes, Last.fm, Spotify).
- ArtworkProxyController: HTTP endpoint that serves cached or proxied artwork efficiently.
- RadioStationImage: Model representing persisted artwork records.
- Filesystems config: Defines local and cloud disk backends used for storage.

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [filesystems.php](file://config/filesystems.php)

## Architecture Overview
End-to-end flow for artwork acquisition and delivery:

```mermaid
sequenceDiagram
participant Client as "Client"
participant Proxy as "ArtworkProxyController"
participant Manager as "ArtworkResolverManager"
participant Resolver as "Resolver (iTunes/Last.fm/Spotify)"
participant Matcher as "TrackMatcher"
participant Normalizer as "TextNormalizer"
participant Storage as "ArtworkStorageService"
participant Disk as "Filesystem/CDN"
participant Model as "RadioStationImage"
Client->>Proxy : "GET /artwork/{stationId}"
Proxy->>Storage : "resolveAndStore(stationId, metadata)"
Storage->>Manager : "getResolvers()"
Manager-->>Storage : "resolvers[]"
loop Try Resolvers
Storage->>Resolver : "search(artist, title)"
Resolver-->>Storage : "candidates[]"
end
Storage->>Normalizer : "normalize(artist, title)"
Normalizer-->>Storage : "normalized values"
Storage->>Matcher : "match(normalized, candidates)"
Matcher-->>Storage : "bestMatch + confidence"
alt Match found
Storage->>Disk : "download(imageUrl)"
Storage->>Storage : "convert/resize/optimize"
Storage->>Model : "persist(file path, metadata)"
Storage-->>Proxy : "public URL"
else No match
Storage-->>Proxy : "fallback/default image"
end
Proxy-->>Client : "image response"
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [filesystems.php](file://config/filesystems.php)

## Detailed Component Analysis

### ArtworkStorageService
Responsibilities:
- Orchestrate resolver selection and iteration
- Normalize input text before matching
- Execute matching and choose best candidate
- Download, convert, resize, and optimize images
- Persist artifacts and update model references
- Provide public URLs and handle fallbacks

Key behaviors:
- Uses ArtworkResolverManager to obtain available resolvers
- Delegates text normalization to TextNormalizer
- Delegates matching to TrackMatcher
- Persists via RadioStationImage and configured filesystem disks
- Returns stable URLs suitable for caching and CDN

Configuration hooks:
- Disk selection and paths via filesystems config
- Image transformation settings (formats, sizes, quality)
- Fallback image handling and error propagation

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [filesystems.php](file://config/filesystems.php)

#### Class Diagram
```mermaid
classDiagram
class ArtworkStorageService {
+resolveAndStore(stationId, metadata)
+fetchFromResolvers(resolvers, query)
+normalizeText(text)
+matchCandidates(candidates, normalized)
+transformAndPersist(imageBytes, meta)
+getUrl(record)
}
class ArtworkResolverManager {
+getResolvers()
+register(resolver)
}
class ItunesArtworkResolver
class LastfmArtworkResolver
class SpotifyArtworkResolver
class TextNormalizer {
+normalizeArtist(name)
+normalizeTitle(title)
}
class TrackMatcher {
+score(candidate, normalized)
+selectBest(scored)
}
class RadioStationImage {
+save(file, meta)
+findByStation(id)
}
ArtworkStorageService --> ArtworkResolverManager : "uses"
ArtworkStorageService --> TextNormalizer : "uses"
ArtworkStorageService --> TrackMatcher : "uses"
ArtworkStorageService --> RadioStationImage : "persists"
ArtworkResolverManager <|-- ItunesArtworkResolver
ArtworkResolverManager <|-- LastfmArtworkResolver
ArtworkResolverManager <|-- SpotifyArtworkResolver
```

**Diagram sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

### TextNormalizer
Purpose:
- Standardize artist names and track titles to reduce false negatives in matching
- Apply consistent transformations across all resolvers and matching logic

Typical operations:
- Case folding, punctuation stripping, whitespace normalization
- Provider-specific aliases and expansions
- Language-aware tokenization where applicable

Usage:
- Called by ArtworkStorageService prior to matching
- Can be extended with custom rules per provider or domain

**Section sources**
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)

#### Flowchart: Normalization Pipeline
```mermaid
flowchart TD
Start(["Input text"]) --> Lower["Lowercase"]
Lower --> StripPunct["Strip punctuation"]
StripPunct --> CollapseWS["Collapse whitespace"]
CollapseWS --> ApplyRules["Apply provider/domain rules"]
ApplyRules --> Output(["Normalized text"])
```

**Diagram sources**
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)

### TrackMatcher
Purpose:
- Associate incoming metadata with existing or discovered artwork
- Use normalized text and fuzzy matching to compute confidence scores
- Select the best candidate based on thresholds and heuristics

Inputs:
- Normalized artist/title pairs
- Candidate list from resolvers (with optional partial matches)

Outputs:
- Best candidate and confidence score
- Decision to accept or reject based on threshold

Tuning knobs:
- Weighting between artist vs title similarity
- Minimum confidence threshold
- Fuzzy matching parameters (e.g., edit distance, token overlap)

**Section sources**
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)

#### Sequence: Matching Process
```mermaid
sequenceDiagram
participant Svc as "ArtworkStorageService"
participant Norm as "TextNormalizer"
participant Match as "TrackMatcher"
participant Cands as "Candidates[]"
Svc->>Norm : "normalize(artist, title)"
Norm-->>Svc : "normA, normT"
Svc->>Cands : "candidate list"
loop Score each candidate
Svc->>Match : "score(candidate, normA, normT)"
Match-->>Svc : "confidence"
end
Svc->>Match : "selectBest(scored)"
Match-->>Svc : "bestCandidate"
```

**Diagram sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)

### ArtworkResolverManager and Providers
Responsibilities:
- Register and retrieve artwork resolvers
- Provide a uniform interface for searching artwork by artist/title
- Allow pluggable providers (iTunes, Last.fm, Spotify)

Providers:
- ItunesArtworkResolver
- LastfmArtwordResolver
- SpotifyArtworkResolver

Integration:
- ArtworkStorageService queries resolvers through the manager
- Each provider implements its own search strategy and returns standardized candidates

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

### ArtworkProxyController
Responsibilities:
- Serve artwork via a controlled endpoint
- Enforce caching headers and redirects to optimized assets
- Optionally proxy remote images when needed

Behavior:
- Accepts station identifier and optional size/format parameters
- Delegates resolution to ArtworkStorageService
- Returns appropriate HTTP responses with cache-friendly headers

**Section sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

## Dependency Analysis
High-level dependencies among components:

```mermaid
graph LR
APC["ArtworkProxyController"] --> ASS["ArtworkStorageService"]
ASS --> ARM["ArtworkResolverManager"]
ARM --> ITS["ItunesArtworkResolver"]
ARM --> LFM["LastfmArtworkResolver"]
ARM --> SPT["SpotifyArtworkResolver"]
ASS --> TN["TextNormalizer"]
ASS --> TM["TrackMatcher"]
ASS --> RSI["RadioStationImage"]
ASS --> FS["filesystems.php"]
```

**Diagram sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [filesystems.php](file://config/filesystems.php)

**Section sources**
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [filesystems.php](file://config/filesystems.php)

## Performance Considerations
- Image optimization
  - Convert to web-friendly formats (e.g., WebP/AVIF) when supported
  - Resize to target dimensions to avoid client-side scaling
  - Tune quality/compression to balance fidelity and bandwidth
- Caching
  - Leverage browser and CDN caching via long-lived URLs and immutable tags
  - Cache normalized keys and matched results to reduce repeated work
- Concurrency
  - Parallelize resolver calls within limits; implement timeouts and retries
  - Use queues for heavy transforms if necessary
- Storage backend
  - Prefer object storage with CDN for global distribution
  - Configure disk prefixes and naming schemes for efficient lookups
- Matching efficiency
  - Pre-normalize and index frequently accessed metadata
  - Adjust fuzzy thresholds to minimize expensive computations

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Missing artwork
  - Verify resolver availability and credentials
  - Check normalization rules for edge cases (special characters, abbreviations)
  - Inspect matching thresholds and adjust if too strict
- Slow responses
  - Profile resolver latency and consider parallelization
  - Ensure image transforms are cached and served from CDN
  - Validate disk I/O performance and network egress costs
- Incorrect matches
  - Review TextNormalizer rules and add provider-specific mappings
  - Tune TrackMatcher weights and confidence thresholds
  - Add explicit overrides for known mismatches
- Storage errors
  - Confirm filesystem permissions and disk configurations
  - Validate file size limits and MIME type checks
  - Monitor quota usage and rotation policies

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [filesystems.php](file://config/filesystems.php)

## Conclusion
The artwork subsystem combines robust normalization, flexible matching, and scalable storage to deliver accurate and performant album art. By configuring storage backends, extending normalization rules, tuning matching algorithms, and integrating with CDN-backed object storage, teams can achieve high reliability and low latency at scale.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### A. Configuring Storage Backends
- Choose a disk (local, S3-compatible, etc.) in filesystems configuration
- Set base paths and public visibility for artwork directories
- Enable CDN origin pointing to the chosen disk’s public root
- Ensure write permissions and correct ownership for worker processes

**Section sources**
- [filesystems.php](file://config/filesystems.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

### B. Implementing Custom Text Normalization Rules
- Extend TextNormalizer with provider-specific alias maps
- Add language-aware tokenization or transliteration where needed
- Unit-test normalization outputs against known edge cases

**Section sources**
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)

### C. Tuning Matching Algorithms
- Adjust TrackMatcher weights for artist vs title importance
- Set minimum confidence thresholds to prevent poor matches
- Introduce blacklist/whitelist overrides for problematic pairs

**Section sources**
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)

### D. Managing Image Cache Invalidation
- Use content-based filenames or versioned URLs to invalidate caches atomically
- Implement background jobs to regenerate variants when source changes
- Coordinate with CDN purge APIs for immediate propagation

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [filesystems.php](file://config/filesystems.php)

### E. Optimizing Storage Performance
- Batch image conversions and store multiple sizes once
- Deduplicate identical images by hashing content
- Offload heavy tasks to queues and use short-lived requests for serving

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

### F. Image Format Optimization
- Prefer modern formats (WebP/AVIF) with JPEG/PNG fallbacks
- Limit maximum dimensions and apply lossy compression tuned for visual quality
- Preserve EXIF only when required; strip metadata for smaller payloads

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)

### G. CDN Integration
- Point CDN origin to the public disk root
- Configure cache-control headers for long TTLs and immutable assets
- Enable automatic image optimization features offered by the CDN

**Section sources**
- [filesystems.php](file://config/filesystems.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

### H. Backup Strategies
- Periodic snapshots of object storage buckets containing artwork
- Maintain database backups including RadioStationImage records
- Test restore procedures regularly and verify referential integrity

**Section sources**
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [filesystems.php](file://config/filesystems.php)

### I. Cleanup Procedures for Unused Artwork
- Identify orphaned files not referenced by RadioStationImage
- Remove stale temporary or variant files beyond retention windows
- Schedule periodic maintenance jobs to reclaim space safely

**Section sources**
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)