# Analytics & History Tables

<cite>
**Referenced Files in This Document**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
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
This document provides comprehensive data model documentation for Stream XLocal’s analytics and history tracking tables, focusing on:
- radio_song_history: high-volume event logging for listener activity, song play events, and user interactions with timestamps and session tracking
- radio_station_analytics: aggregated metrics including listener counts, peak hours, geographic distribution, and performance indicators

It also covers time-series patterns, partitioning strategies, retention policies, field definitions (listener identifiers, device types, referral sources, engagement metrics), composite indexes, aggregation pipelines, materialized views for reporting, and automated cleanup to maintain database performance.

## Project Structure
The relevant schema and models are implemented within the Radio module under modules/Radio:
- Migrations define the table schemas and indexes
- Models represent Eloquent entities for querying and business logic
- Resources expose structured API responses for history records

```mermaid
graph TB
subgraph "Radio Module"
A["Migrations<br/>song_history + station_analytics"]
B["Models<br/>RadioSongHistory, RadioStationAnalytics"]
C["Resources<br/>SongHistoryResource"]
end
A --> B
B --> C
```

**Diagram sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)

**Section sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)

## Core Components
- radio_song_history: Event log capturing each song play or interaction with precise timestamps, session context, and metadata for analytical queries.
- radio_station_analytics: Aggregated metrics per station and time window, enabling dashboards and reports such as listener counts, peak hours, geographic distribution, and performance indicators.

Key responsibilities:
- High-throughput ingestion for radio_song_history
- Efficient aggregation and reporting via radio_station_analytics
- Indexing strategy optimized for common analytical filters (station_id, created_at, listener_id)
- Retention and cleanup processes to manage growth and query performance

**Section sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

## Architecture Overview
High-level data flow from event capture to analytics:

```mermaid
sequenceDiagram
participant Client as "Client/App"
participant API as "API Layer"
participant ModelH as "RadioSongHistory"
participant DBH as "radio_song_history"
participant Job as "Aggregation Job"
participant ModelA as "RadioStationAnalytics"
participant DBA as "radio_station_analytics"
Client->>API : "Submit play/interaction event"
API->>ModelH : "Create history record"
ModelH->>DBH : "Insert row"
Note over DBH : "Indexed by station_id, created_at, listener_id"
API-->>Client : "Acknowledgment"
Job->>DBH : "Read recent events"
Job->>Job : "Aggregate metrics"
Job->>ModelA : "Upsert analytics"
ModelA->>DBA : "Write aggregated row(s)"
```

**Diagram sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

## Detailed Component Analysis

### radio_song_history
Purpose:
- Record every song play and related interaction with timestamped precision
- Support session tracking and contextual metadata for analysis

Primary fields (representative):
- id: Primary key
- station_id: Foreign key to the radio station
- listener_id: Identifier for the listener (nullable for anonymous sessions)
- session_id: Session identifier to group related events
- song_id: Identifier for the track
- event_type: Type of event (e.g., play_start, play_end, skip, seek)
- device_type: Device category (e.g., web, mobile, desktop)
- platform: OS/platform details
- geo_country, geo_region, geo_city: Geographic context
- referrer_source: Referral source (e.g., direct, social, search)
- created_at: Event timestamp
- updated_at: Last update timestamp

Indexes and keys:
- Composite index on (station_id, created_at) for time-bounded station queries
- Composite index on (station_id, listener_id) for per-station listener timelines
- Optional index on (created_at) for global time-range scans
- Optional index on (session_id) for session-based joins

Partitioning strategy:
- Partition by time (e.g., monthly) using created_at to optimize range scans and enable efficient archival/cleanup

Retention policy:
- Purge or archive rows older than a configurable threshold (e.g., 90 days) to control table size and maintain query performance

Common queries:
- Listeners per station over time windows
- Top tracks per station
- Engagement funnels (play_start -> play_end -> repeat)
- Device and geographic breakdowns

**Section sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)

#### Class Diagram: RadioSongHistory
```mermaid
classDiagram
class RadioSongHistory {
+id
+station_id
+listener_id
+session_id
+song_id
+event_type
+device_type
+platform
+geo_country
+geo_region
+geo_city
+referrer_source
+created_at
+updated_at
}
```

**Diagram sources**
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)

### radio_station_analytics
Purpose:
- Store pre-aggregated metrics for fast dashboard and report queries
- Provide time-series snapshots of performance indicators per station

Primary fields (representative):
- id: Primary key
- station_id: Station identifier
- period_start, period_end: Time window boundaries (e.g., hourly/daily)
- listeners_count: Unique listeners in the period
- plays_count: Total plays in the period
- avg_listen_duration: Average duration listened
- peak_hour: Hour with highest concurrent listeners
- top_genre, top_track: Most engaged content categories
- geo_distribution: JSON/map of country/region counts
- device_breakdown: JSON/map of device type counts
- created_at, updated_at: Metadata timestamps

Indexes and keys:
- Composite index on (station_id, period_start) for time-bounded station analytics
- Optional index on (period_start) for global time-range scans

Materialized view usage:
- Backed by periodic aggregation jobs that upsert into this table
- Enables low-latency reporting without scanning raw history at query time

Retention policy:
- Snapshots older than 90 days are pruned daily (`RadioStationAnalytics::RETENTION_DAYS`, `MassPrunable`, scheduled via `model:prune` in `routes/console.php`)
- Admin and partner dashboards read at most 30 days

**Section sources**
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

#### Class Diagram: RadioStationAnalytics
```mermaid
classDiagram
class RadioStationAnalytics {
+id
+station_id
+period_start
+period_end
+listeners_count
+plays_count
+avg_listen_duration
+peak_hour
+top_genre
+top_track
+geo_distribution
+device_breakdown
+created_at
+updated_at
}
```

**Diagram sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

### Data Aggregation Pipeline
End-to-end flow from raw events to analytics:

```mermaid
flowchart TD
Start(["Event Ingestion"]) --> WriteHistory["Write to radio_song_history"]
WriteHistory --> BatchWindow["Batch Window (e.g., 5–15 min)"]
BatchWindow --> Aggregate["Aggregate Metrics"]
Aggregate --> UpsertAnalytics["Upsert radio_station_analytics"]
UpsertAnalytics --> Report["Dashboards & Reports"]
Report --> End(["Consumers"])
```

Operational notes:
- Use queues/jobs to process batches asynchronously
- Ensure idempotent upserts to avoid double-counting
- Align aggregation windows with indexing and partitioning boundaries

**Diagram sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

### Field Definitions Reference
- Listener identifiers:
  - listener_id: Stable ID for known users; null for anonymous
  - session_id: Groups events within a single listening session
- Device and platform:
  - device_type: Broad device category
  - platform: OS/platform specifics
- Geography:
  - geo_country, geo_region, geo_city: Hierarchical location context
- Referral and engagement:
  - referrer_source: Traffic origin
  - event_type: Interaction semantics
  - created_at: Precise event timestamp
- Aggregates:
  - listeners_count, plays_count, avg_listen_duration, peak_hour, top_genre, top_track, geo_distribution, device_breakdown

**Section sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

### Composite Indexes and Query Patterns
Recommended composite indexes:
- radio_song_history(station_id, created_at): Optimize “per station over time” queries
- radio_song_history(station_id, listener_id): Optimize “per station listener timeline” queries
- radio_station_analytics(station_id, period_start): Optimize “per station time-window” reads

Typical analytical queries:
- Daily unique listeners per station
- Plays per hour and peak hour detection
- Geographic distribution trends
- Device-type share over time

**Section sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

### Time-Series Partitioning and Retention
- Partitioning:
  - Partition radio_song_history by created_at (monthly) to improve range scans and simplify lifecycle management
- Retention:
  - radio_song_history: not pruned; Top Chart, analytics and harvester stats read it
  - radio_station_analytics: 90 days
  - radio_station_health_logs: 7 days
  - radio_harvester_logs: 7 days

Cleanup workflow:
- Each pruned model uses Laravel's `MassPrunable` with a `prunable()` query based on its `RETENTION_DAYS` constant
- `routes/console.php` runs `model:prune` daily for those models; deletes run in chunks of 1000 to avoid long locks

**Section sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

## Dependency Analysis
Relationships between components:

```mermaid
graph LR
H["RadioSongHistory (Model)"] --> MH["song_history migration"]
A["RadioStationAnalytics (Model)"] --> MA["station_analytics migration"]
R["SongHistoryResource"] --> H
```

- Models depend on migrations for schema
- Resource depends on model for serialization

**Diagram sources**
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

**Section sources**
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

## Performance Considerations
- Prefer indexed columns in WHERE clauses (station_id, created_at, listener_id)
- Use batch inserts for event ingestion to reduce transaction overhead
- Avoid full-table scans by filtering on time ranges aligned with partitions
- Materialize heavy aggregations into radio_station_analytics for dashboards
- Monitor index bloat and rebuild as needed
- Tune write concurrency and queue throughput for ingestion spikes

## Troubleshooting Guide
Common issues and resolutions:
- Missing indexes causing slow queries: verify composite indexes exist on (station_id, created_at) and (station_id, listener_id)
- Stale analytics: ensure aggregation jobs run on schedule and handle backpressure
- Large table growth: confirm retention jobs execute and partitions are purged/archived
- Duplicate metrics: validate idempotent upserts in aggregation pipeline
- Geo/device breakdowns not updating: check normalization and mapping logic before writes

**Section sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

## Conclusion
Stream XLocal’s analytics and history tables provide a robust foundation for high-volume event logging and efficient reporting. With well-defined fields, targeted indexes, time-partitioned design, and an aggregation pipeline feeding radio_station_analytics, the system supports real-time insights and long-term trend analysis while maintaining performance through retention and cleanup strategies.

## Appendices

### Example Analytical Queries (Conceptual)
- Unique listeners per station per day
- Peak hour detection per station
- Top tracks and genres per station
- Device and geographic distributions
