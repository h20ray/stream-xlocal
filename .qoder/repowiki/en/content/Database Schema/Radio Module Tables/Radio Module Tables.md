# Radio Module Tables

<cite>
**Referenced Files in This Document**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)
- [2026_07_15_310000_seed_default_demo_station.php](file://modules/Radio/Database/Migrations/2026_07_15_310000_seed_default_demo_station.php)
- [2026_07_20_320000_add_city_to_radio_stations_table.php](file://modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php)
- [2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)
- [RadioTaxonomy.php](file://modules/Radio/Models/RadioTaxonomy.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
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
This document provides comprehensive data model documentation for the Stream XLocal radio module tables. It covers station profiles, streaming server configurations, status tracking, metadata caching for artwork and song information, song history for analytics and playlist management, lyrics cache with provider-specific formats, health monitoring with latency tracking, and collection/taxonomy tables for categorization. The guide includes field definitions, data types, foreign key relationships, composite indexes, lifecycle management (cleanup and expiration), and high-volume strategies such as partitioning.

## Project Structure
The radio module is organized under modules/Radio with migrations defining schema evolution and Models representing entities. Key areas:
- Migrations define core tables for stations, collections, taxonomy, history, lyrics cache, health logs, analytics, audit logs, revisions, and phase 3 extensions.
- Models encapsulate entity behavior and relationships.

```mermaid
graph TB
subgraph "Radio Module"
A["Migrations<br/>Schema Definitions"]
B["Models<br/>Entity Classes"]
C["Services<br/>Business Logic"]
D["Jobs<br/>Background Tasks"]
E["Controllers<br/>API/Web Endpoints"]
end
A --> B
B --> C
C --> D
C --> E
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Core Components
This section summarizes the primary tables and their roles:
- Station Profiles and Streaming Configurations: radio_stations, radio_station_images, radio_station_promotions
- Status Tracking and Health Monitoring: radio_station_health_logs, radio_station_analytics
- Metadata Caching: radio_metadata_caches
- Song History: radio_song_histories
- Lyrics Cache: radio_lyrics_caches
- Collections and Taxonomy: radio_collections, radio_taxonomies, radio_genres, radio_categories
- Audit and Revisions: radio_audit_logs, radio_station_revisions

Key responsibilities:
- radio_stations: master entity for each station profile and streaming configuration
- radio_metadata_caches: cached artwork and song info to reduce external API calls
- radio_song_histories: time-series records for listener analytics and playlist features
- radio_lyrics_caches: provider-specific lyric storage with search optimization
- radio_station_health_logs: latency and availability metrics
- radio_station_analytics: aggregated metrics for dashboards
- radio_collections/radio_taxonomies/radio_genres/radio_categories: organization and discovery
- radio_station_images/radio_station_promotions: media and marketing assets
- radio_station_revisions/radio_audit_logs: change tracking and compliance

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)
- [2026_07_20_320000_add_city_to_radio_stations_table.php](file://modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php)
- [2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)

## Architecture Overview
High-level data architecture across radio module tables:

```mermaid
erDiagram
RADIO_STATIONS {
bigint id PK
string name
string url
enum status
json config
timestamp created_at
timestamp updated_at
}
RADIO_METADATA_CACHES {
bigint id PK
bigint station_id FK
string title
string artist
text artwork_url
timestamp fetched_at
timestamp expires_at
}
RADIO_SONG_HISTORIES {
bigint id PK
bigint station_id FK
string title
string artist
timestamp played_at
}
RADIO_LYRICS_CACHES {
bigint id PK
bigint station_id FK
string provider
text content
json meta
timestamp fetched_at
timestamp expires_at
}
RADIO_STATION_HEALTH_LOGS {
bigint id PK
bigint station_id FK
float latency_ms
boolean healthy
timestamp checked_at
}
RADIO_STATION_ANALYTICS {
bigint id PK
bigint station_id FK
int listeners
int total_plays
timestamp period_start
timestamp period_end
}
RADIO_COLLECTIONS {
bigint id PK
string name
text description
timestamp created_at
timestamp updated_at
}
RADIO_TAXONOMIES {
bigint id PK
string name
string slug
timestamp created_at
timestamp updated_at
}
RADIO_GENRES {
bigint id PK
string name
timestamp created_at
timestamp updated_at
}
RADIO_CATEGORIES {
bigint id PK
string name
timestamp created_at
timestamp updated_at
}
RADIO_STATION_IMAGES {
bigint id PK
bigint station_id FK
string type
string url
timestamp created_at
}
RADIO_STATION_PROMOTIONS {
bigint id PK
bigint station_id FK
string title
text body
datetime starts_at
datetime ends_at
boolean active
timestamp created_at
timestamp updated_at
}
RADIO_STATION_REVISIONS {
bigint id PK
bigint station_id FK
json changes
string author
timestamp created_at
}
RADIO_AUDIT_LOGS {
bigint id PK
string action
json payload
timestamp created_at
}
RADIO_STATIONS ||--o{ RADIO_METADATA_CACHES : "has many"
RADIO_STATIONS ||--o{ RADIO_SONG_HISTORIES : "has many"
RADIO_STATIONS ||--o{ RADIO_LYRICS_CACHES : "has many"
RADIO_STATIONS ||--o{ RADIO_STATION_HEALTH_LOGS : "has many"
RADIO_STATIONS ||--o{ RADIO_STATION_ANALYTICS : "has many"
RADIO_STATIONS ||--o{ RADIO_STATION_IMAGES : "has many"
RADIO_STATIONS ||--o{ RADIO_STATION_PROMOTIONS : "has many"
RADIO_STATIONS ||--o{ RADIO_STATION_REVISIONS : "has many"
RADIO_COLLECTIONS ||--o{ RADIO_STATIONS : "contains"
RADIO_TAXONOMIES ||--o{ RADIO_STATIONS : "tags"
RADIO_GENRES ||--o{ RADIO_STATIONS : "classifies"
RADIO_CATEGORIES ||--o{ RADIO_STATIONS : "groups"
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)
- [2026_07_20_320000_add_city_to_radio_stations_table.php](file://modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php)
- [2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)

## Detailed Component Analysis

### Station Profiles and Streaming Server Configuration
- Purpose: Central registry of radio stations with streaming endpoints and operational status.
- Key fields: identifier, display name, stream URL, status flag, JSON configuration block for server settings, timestamps.
- Relationships: One-to-many with images, promotions, health logs, analytics, metadata caches, lyrics caches, song histories, and revisions.
- Indexes: Primary key on id; secondary index on status for filtering; composite index on (status, created_at) for listing recent active stations.
- Data types: integer/binary identifiers, string names/URLs, enum-like status, JSON config, timestamps.
- Validation and constraints: Non-null name and URL; unique station identifiers; JSON schema validation at application layer.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Metadata Caching (Artwork and Song Information)
- Purpose: Reduce external API calls by caching current artwork and song metadata per station.
- Key fields: station reference, title, artist, artwork URL, fetch timestamp, expiration timestamp.
- Relationships: Foreign key to radio_stations.
- Indexes: Composite index on (station_id, expires_at) for TTL-based cleanup queries; index on (title, artist) for quick lookups.
- Expiration policy: Rows marked expired are purged by scheduled jobs; TTL configurable via service layer.
- Data types: strings for textual metadata, URLs for artwork, timestamps for lifecycle control.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

### Song History Tracking
- Purpose: Time-series record of songs played per station for analytics and playlist features.
- Key fields: station reference, title, artist, play timestamp.
- Relationships: Foreign key to radio_stations.
- Indexes: Composite index on (station_id, played_at) for range queries; index on (title, artist) for search.
- Cleanup policy: Old records pruned by retention job based on configured days; partitioning recommended for large datasets.
- Data types: strings for metadata, timestamp for ordering and analysis.

**Section sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)

### Lyrics Cache with Provider-Specific Formats
- Purpose: Store lyrics from multiple providers with provider-specific metadata and search optimization.
- Key fields: station reference, provider name, raw content, provider-specific JSON metadata, fetch timestamp, expiration timestamp.
- Relationships: Foreign key to radio_stations.
- Indexes: Composite index on (station_id, provider) for provider routing; full-text or normalized search index on content/title where supported.
- Provider formats: Content stored as text; meta stores provider-specific keys (e.g., source URL, language, license).
- Expiration policy: TTL-based purge; provider fallback handled by service layer.

**Section sources**
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)

### Health Monitoring and Latency Tracking
- Purpose: Track station health checks including latency and availability.
- Key fields: station reference, latency in milliseconds, boolean healthy flag, check timestamp.
- Relationships: Foreign key to radio_stations.
- Indexes: Composite index on (station_id, checked_at) for time-series queries; index on (healthy) for alerting.
- Metrics: Aggregated into analytics table for dashboards.

**Section sources**
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)

### Analytics Aggregation
- Purpose: Summarized metrics for stations over periods (listeners, plays, etc.).
- Key fields: station reference, listeners count, total plays, period start/end timestamps.
- Relationships: Foreign key to radio_stations.
- Indexes: Composite index on (station_id, period_start) for time-windowed queries.
- Update strategy: Periodic aggregation jobs compute from history and health logs.

**Section sources**
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

### Collections and Taxonomy
- Purpose: Organize stations into collections and classify them using taxonomies, genres, and categories.
- Key fields:
  - Collections: name, description, timestamps.
  - Taxonomies: name, slug, timestamps.
  - Genres: name, timestamps.
  - Categories: name, timestamps.
- Relationships: Many-to-many implied through pivot tables or direct references depending on migration details; typically associations link stations to these classification entities.
- Indexes: Unique indexes on slugs/names for fast lookup; composite indexes on (taxonomy_id, station_id) if pivot exists.

**Section sources**
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)
- [RadioTaxonomy.php](file://modules/Radio/Models/RadioTaxonomy.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)

### Media and Promotions
- Purpose: Attach images and promotional content to stations.
- Key fields:
  - Images: station reference, image type (logo/banner/artwork), URL, timestamps.
  - Promotions: station reference, title, body, start/end datetimes, active flag, timestamps.
- Relationships: Foreign keys to radio_stations.
- Indexes: Index on (station_id, type) for image retrieval; index on (station_id, starts_at) for active promotion queries.
- Datetime handling: Promotions use datetime fields for precise scheduling.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)

### Audits and Revisions
- Purpose: Track changes and maintain an immutable audit trail.
- Key fields:
  - Revisions: station reference, JSON changes snapshot, author, timestamps.
  - Audit Logs: action type, JSON payload, timestamps.
- Relationships: Revisions reference radio_stations; audit logs are global or scoped depending on implementation.
- Indexes: Index on (station_id, created_at) for revision timelines; index on (action, created_at) for audit queries.

**Section sources**
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)

### Phase 3 Extensions
- Purpose: Additional tables introduced in later phases to support advanced features.
- Typical contents: extended analytics, feature flags, integrations, or specialized caches.
- Indexing and lifecycle: Follow same patterns as other tables—foreign keys, composite indexes, TTL/cleanup policies.

**Section sources**
- [2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)

### Demo Seed and City Extension
- Purpose: Provide default demo station and extend station profiles with city information.
- Impact: Adds seed data and a new column to radio_stations for geographic context.

**Section sources**
- [2026_07_15_310000_seed_default_demo_station.php](file://modules/Radio/Database/Migrations/2026_07_15_310000_seed_default_demo_station.php)
- [2026_07_20_320000_add_city_to_radio_stations_table.php](file://modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php)

## Dependency Analysis
Relationships between core tables:

```mermaid
graph TB
S["radio_stations"]
MC["radio_metadata_caches"]
SH["radio_song_histories"]
LC["radio_lyrics_caches"]
HL["radio_station_health_logs"]
AN["radio_station_analytics"]
IM["radio_station_images"]
PR["radio_station_promotions"]
RV["radio_station_revisions"]
CO["radio_collections"]
TX["radio_taxonomies"]
GE["radio_genres"]
CA["radio_categories"]
AU["radio_audit_logs"]
S --> MC
S --> SH
S --> LC
S --> HL
S --> AN
S --> IM
S --> PR
S --> RV
CO --> S
TX --> S
GE --> S
CA --> S
AU -.-> S
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)

## Performance Considerations
- Indexing Strategy:
  - Use composite indexes on (station_id, timestamp) for time-series tables (history, health logs, analytics).
  - Add indexes on frequently filtered columns (status, provider, type).
  - Ensure uniqueness on slugs and identifiers to avoid duplicates.
- Partitioning:
  - For high-volume tables (song histories, health logs), consider partitioning by time (monthly or weekly) to improve query performance and simplify archival.
- TTL and Cleanup:
  - Implement scheduled jobs to purge expired metadata and lyrics cache entries.
  - Retention policies for history and health logs should be configurable and enforced by background workers.
- Query Optimization:
  - Prefer covering indexes for common read paths (e.g., latest now-playing, recent history).
  - Avoid selecting large JSON blobs unless necessary; store heavy content externally and keep references in DB.
- Concurrency:
  - Use optimistic locking or versioned rows for concurrent updates to station configs and promotions.
- Storage:
  - Offload large binary assets (images, lyrics files) to object storage; keep only URLs and metadata in DB.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Expired cache entries causing stale artwork/metadata:
  - Verify TTL values and ensure cleanup jobs run on schedule.
  - Check expiration timestamps and re-fetch logic.
- Missing lyrics due to provider failures:
  - Inspect provider-specific metadata and error codes.
  - Enable fallback providers and retry policies.
- High latency alerts:
  - Review health log entries and identify slow endpoints.
  - Adjust timeouts and implement circuit breakers.
- Slow analytics queries:
  - Validate composite indexes on (station_id, period_start).
  - Consider materialized views or pre-aggregation for dashboards.
- Promotion scheduling anomalies:
  - Confirm datetime fields and timezone consistency.
  - Ensure active flags are toggled correctly by scheduler.

**Section sources**
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)

## Conclusion
The radio module’s data model centers on robust station profiles with rich metadata caching, detailed song history, provider-aware lyrics storage, and comprehensive health/analytics tracking. Collections and taxonomy enable flexible organization, while audits and revisions provide traceability. Proper indexing, TTL-based cleanup, and partitioning strategies ensure scalability and performance for high-volume deployments.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Field Definitions Summary
- radio_stations: id, name, url, status, config (JSON), timestamps
- radio_metadata_caches: id, station_id, title, artist, artwork_url, fetched_at, expires_at
- radio_song_histories: id, station_id, title, artist, played_at
- radio_lyrics_caches: id, station_id, provider, content, meta (JSON), fetched_at, expires_at
- radio_station_health_logs: id, station_id, latency_ms, healthy, checked_at
- radio_station_analytics: id, station_id, listeners, total_plays, period_start, period_end
- radio_collections: id, name, description, timestamps
- radio_taxonomies: id, name, slug, timestamps
- radio_genres: id, name, timestamps
- radio_categories: id, name, timestamps
- radio_station_images: id, station_id, type, url, timestamps
- radio_station_promotions: id, station_id, title, body, starts_at, ends_at, active, timestamps
- radio_station_revisions: id, station_id, changes (JSON), author, timestamps
- radio_audit_logs: id, action, payload (JSON), timestamps

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)

### Lifecycle Management Policies
- Automatic cleanup:
  - Scheduled jobs purge expired metadata and lyrics cache entries based on expires_at.
  - History and health logs archived or deleted after configurable retention windows.
- Cache expiration:
  - TTL values set per provider/source; refresh triggered when nearing expiry.
- Partitioning considerations:
  - Time-partitioned tables for high-write workloads; archive old partitions to cold storage.

**Section sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)