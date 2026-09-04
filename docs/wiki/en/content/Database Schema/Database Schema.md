# Database Schema

<cite>
**Referenced Files in This Document**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [RouteAlias.php](file://app/Models/RouteAlias.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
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
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)
- [RadioTaxonomy.php](file://modules/Radio/Models/RadioTaxonomy.php)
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
This document provides comprehensive data model documentation for Stream XLocal’s database schema. The goal is to clarify entity relationships, field definitions, constraints, indexes, validation rules enforced at the database level, and business logic constraints. It also covers Eloquent access patterns, caching strategies, query optimization techniques, lifecycle management (including soft deletes), security measures, and backup/recovery considerations.

## Project Structure
The database schema is defined through Laravel migrations across the application root and all feature modules (Banner, Profile, Ptcg, Radio, Reward, XPet). Models are implemented using Eloquent ORM. The primary areas covered here include:
- Core identity and settings (users, passkeys, two-factor, roles, settings; plus notifications, the Asia/Jakarta timezone shift, and the `google_id` OAuth column)
- Banner module (banners and click logs)
- Radio module (stations, networks, tracks and track variants, categories, collections, genres, analytics, health logs, lyrics cache, metadata cache, song history, sanitization rules, harvester logs, audit logs, revisions, taxonomy, images, promotions)
- Reward module (listening sessions, reward events, user reward balances, user listening stats, reward levels)
- Profile module (user profiles)
- Ptcg module (cards, expansions, packs, user cards, user pack stats)
- XPet module (pets and pet items)

```mermaid
graph TB
subgraph "Core"
U["Users"]
P["Passkeys"]
S["Settings"]
end
subgraph "Banner Module"
B["Banners"]
BL["Banner Click Logs"]
end
subgraph "Reward Module"
LS["Listening Sessions"]
RE["Reward Events"]
RB["Reward Balances"]
RS2["Listening Stats"]
end
subgraph "Ptcg Module"
PC["Cards"]
PE["Expansions"]
PP["Packs"]
PUC["User Cards"]
PPS["Pack Stats"]
end
subgraph "XPet Module"
XP["Pets"]
XI["Pet Items"]
end
subgraph "Profile Module"
PR["User Profiles"]
end
subgraph "Radio Module"
RS["Radio Stations"]
RC["Categories"]
RG["Genres"]
RT["Taxonomies"]
RCol["Collections"]
RH["Health Logs"]
RA["Analytics"]
RL["Lyrics Cache"]
RM["Metadata Cache"]
RHist["Song History"]
RImg["Station Images"]
RProm["Promotions"]
RRev["Revisions"]
RAud["Audit Logs"]
end
U --> B
U --> RS
B --> BL
RS --> RC
RS --> RG
RS --> RT
RS --> RCol
RS --> RH
RS --> RA
RS --> RL
RS --> RM
RS --> RHist
RS --> RImg
RS --> RProm
RS --> RRev
RS --> RAud
LS --> RE
RE --> RB
RE --> RS2
PC --> PUC
PE --> PP
XP --> XI
```


## Core Components
This section summarizes the foundational entities and their responsibilities:
- Users: Identity, authentication, roles, two-factor, password change tracking.
- Passkeys: WebAuthn-based credentials linked to users.
- Settings: Application-wide key-value configuration storage.
- Banners: Promotional or informational banners with click tracking.
- Radio Stations: Central radio station entities with rich metadata, media assets, analytics, health monitoring, and operational logs.

Key Eloquent models:
- User, Setting, RouteAlias
- Banner, BannerClickLog
- RadioStation and related models (categories, genres, collections, images, promotions, analytics, health logs, lyrics/metadata caches, song history, revisions, audit logs, taxonomy)

**Section sources**
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [RouteAlias.php](file://app/Models/RouteAlias.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Architecture Overview
The system uses a relational database with clear separation between core, banner, and radio domains. Migrations define schema evolution; Eloquent models encapsulate relationships and behaviors. Caching layers exist for frequently accessed data such as lyrics and metadata.

```mermaid
erDiagram
USERS {
bigint id PK
string name
string email UK
timestamp email_verified_at
string password
text two_factor_secret
text two_factor_recovery_codes
timestamp two_factor_confirmed_at
string role
timestamp password_changed_at
timestamp created_at
timestamp updated_at
}
PASSKEYS {
bigint id PK
bigint user_id FK
string name
bytes credential_id
bytes public_key
int counter
string transports
timestamp created_at
timestamp updated_at
}
SETTINGS {
bigint id PK
string key UK
text value
timestamp created_at
timestamp updated_at
}
BANNERS {
bigint id PK
bigint user_id FK
string title
string url
text description
boolean active
timestamp published_at
timestamp created_at
timestamp updated_at
}
BANNER_CLICK_LOGS {
bigint id PK
bigint banner_id FK
string ip_address
string user_agent
json extra_data
timestamp clicked_at
}
RADIO_STATIONS {
bigint id PK
bigint user_id FK
string name
string slug UK
string stream_url
string website
string city
text description
boolean is_active
json metadata
timestamp last_seen_at
timestamp created_at
timestamp updated_at
}
RADIO_CATEGORIES {
bigint id PK
string name UK
text description
timestamp created_at
timestamp updated_at
}
RADIO_GENRES {
bigint id PK
string name UK
text description
timestamp created_at
timestamp updated_at
}
RADIO_TAXONOMIES {
bigint id PK
bigint station_id FK
string type
string term
timestamp created_at
timestamp updated_at
}
RADIO_COLLECTIONS {
bigint id PK
bigint station_id FK
string name
text description
timestamp created_at
timestamp updated_at
}
RADIO_HEALTH_LOGS {
bigint id PK
bigint station_id FK
boolean healthy
int latency_ms
text error_message
timestamp checked_at
}
RADIO_ANALYTICS {
bigint id PK
bigint station_id FK
int listeners
int peak_listeners
int total_requests
timestamp recorded_at
}
RADIO_LYRICS_CACHE {
bigint id PK
bigint station_id FK
string track_identifier
text lyrics
timestamp cached_at
}
RADIO_METADATA_CACHE {
bigint id PK
bigint station_id FK
string track_identifier
json metadata
timestamp cached_at
}
RADIO_SONG_HISTORY {
bigint id PK
bigint station_id FK
string artist
string title
string artwork_url
timestamp played_at
}
RADIO_STATION_IMAGES {
bigint id PK
bigint station_id FK
string path
string alt_text
timestamp created_at
timestamp updated_at
}
RADIO_STATION_PROMOTIONS {
bigint id PK
bigint station_id FK
string title
string url
datetime start_time
datetime end_time
boolean active
timestamp created_at
timestamp updated_at
}
RADIO_STATION_REVISIONS {
bigint id PK
bigint station_id FK
bigint author_id FK
json changes
text reason
timestamp created_at
}
RADIO_AUDIT_LOGS {
bigint id PK
bigint actor_id
string action
json subject
json meta
timestamp created_at
}
USERS ||--o{ PASSKEYS : "has many"
USERS ||--o{ BANNERS : "owns"
USERS ||--o{ RADIO_STATIONS : "owns"
BANNERS ||--o{ BANNER_CLICK_LOGS : "has many"
RADIO_STATIONS ||--o{ RADIO_CATEGORIES : "belongs to"
RADIO_STATIONS ||--o{ RADIO_GENRES : "belongs to"
RADIO_STATIONS ||--o{ RADIO_TAXONOMIES : "has many"
RADIO_STATIONS ||--o{ RADIO_COLLECTIONS : "has many"
RADIO_STATIONS ||--o{ RADIO_HEALTH_LOGS : "has many"
RADIO_STATIONS ||--o{ RADIO_ANALYTICS : "has many"
RADIO_STATIONS ||--o{ RADIO_LYRICS_CACHE : "has many"
RADIO_STATIONS ||--o{ RADIO_METADATA_CACHE : "has many"
RADIO_STATIONS ||--o{ RADIO_SONG_HISTORY : "has many"
RADIO_STATIONS ||--o{ RADIO_STATION_IMAGES : "has many"
RADIO_STATIONS ||--o{ RADIO_STATION_PROMOTIONS : "has many"
RADIO_STATIONS ||--o{ RADIO_STATION_REVISIONS : "has many"
RADIO_AUDIT_LOGS }o--|| USERS : "actor"
```

**Diagram sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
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

### Module Table Subpages

| Area | Page |
| --- | --- |
| Core platform tables | [Core Platform Tables](Core%20Platform%20Tables.md) |
| Banner module tables | [Banner Module Tables](Banner%20Module%20Tables.md) |
| Radio module tables | [Radio Module Tables](Radio%20Module%20Tables/Radio%20Module%20Tables.md) |
| Reward, Profile, XPet & Ptcg tables | [Reward, Profile, XPet & Ptcg Tables](Reward%2C%20Profile%2C%20XPet%20%26%20Ptcg%20Tables.md) |
| Supporting system tables | [Supporting System Tables](Supporting%20System%20Tables.md) |

## Detailed Component Analysis

### Users and Authentication
- Primary key: users.id
- Unique constraints: users.email
- Two-factor fields added via migration
- Role column added for authorization
- Password change timestamp tracked

Eloquent model:
- app/Models/User.php defines relationships and attributes

Indexes and constraints:
- Email uniqueness ensures single account per address
- Two-factor secret and recovery codes are sensitive; ensure encryption at rest and secure handling

Validation rules:
- Enforced by framework-level validators and database constraints (unique, not null)

Security:
- Passwords hashed by framework
- Two-factor secrets stored securely
- Consider encrypting additional sensitive fields if required

Lifecycle:
- Soft deletes may be enabled depending on model configuration

**Section sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [User.php](file://app/Models/User.php)

### Passkeys
- Linked to users via foreign key
- Stores WebAuthn credential details

Relationships:
- users.passkeys()

Constraints:
- Foreign key integrity enforced

Security:
- Credential material should be treated as sensitive; ensure encrypted storage and minimal exposure

**Section sources**
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

### Settings
- Key-value store for application configuration
- Unique key constraint prevents duplicate keys

Access pattern:
- Eloquent model Setting provides CRUD operations

Optimization:
- Cache frequently read settings to reduce DB load

**Section sources**
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [Setting.php](file://app/Models/Setting.php)

### Route Alias
- Model exists for route aliasing functionality
- Referenced in app/Models/RouteAlias.php

**Section sources**
- [RouteAlias.php](file://app/Models/RouteAlias.php)

### Banners
- Owned by users
- Tracks clicks with detailed logs including IP, user agent, and extra data

Relationships:
- banners.user_id -> users.id
- banner_click_logs.banner_id -> banners.id

Business logic:
- Active/published flags control visibility
- Click logs support analytics

Indexes:
- Consider indexing banner_id and clicked_at for performance

**Section sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

### Radio Stations and Related Entities
- Core station entity with metadata, status, and timestamps
- Rich set of supporting tables for categorization, media, analytics, health, lyrics/metadata caching, song history, revisions, audit logs, and promotions

Key relationships:
- stations.categories, stations.genres, stations.taxonomies
- stations.collections, stations.images, stations.promotions
- stations.health_logs, stations.analytics, stations.lyrics_cache, stations.metadata_cache
- stations.song_history, stations.revisions
- audit_logs.actor_id references users.id

Data flow patterns:
- Health checks write to health logs
- Metadata fetching populates metadata cache
- Lyrics fetching populates lyrics cache
- Song events append to song history
- Analytics aggregates listener counts and request metrics

Indexes and performance:
- Indexes on foreign keys and frequent filter columns (e.g., station_id, recorded_at, played_at)
- Partitioning or archival for high-volume tables (song history, health logs, analytics)

Soft deletes:
- May be applied to non-critical entities like promotions or images based on retention policy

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
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)
- [RadioTaxonomy.php](file://modules/Radio/Models/RadioTaxonomy.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

## Dependency Analysis
The following dependency graph highlights how core entities relate to each other and how module-specific entities depend on core users and stations.

```mermaid
graph LR
Users["Users"] --> Passkeys["Passkeys"]
Users --> Banners["Banners"]
Users --> Stations["Radio Stations"]
Banners --> ClickLogs["Banner Click Logs"]
Stations --> Categories["Categories"]
Stations --> Genres["Genres"]
Stations --> Taxonomies["Taxonomies"]
Stations --> Collections["Collections"]
Stations --> HealthLogs["Health Logs"]
Stations --> Analytics["Analytics"]
Stations --> LyricsCache["Lyrics Cache"]
Stations --> MetadataCache["Metadata Cache"]
Stations --> SongHistory["Song History"]
Stations --> Images["Station Images"]
Stations --> Promotions["Promotions"]
Stations --> Revisions["Revisions"]
AuditLogs["Audit Logs"] --> Users
```

**Diagram sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

**Section sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

## Performance Considerations
- Indexing strategy:
  - Add composite indexes on high-cardinality foreign keys and time-series columns (e.g., station_id + recorded_at, station_id + played_at)
  - Covering indexes for common queries (e.g., filtering active banners by user_id and published_at)
- Query optimization:
  - Use eager loading to avoid N+1 issues when retrieving related entities (e.g., stations with categories and images)
  - Prefer selective columns and pagination for large result sets
- Caching:
  - Cache settings and frequently accessed station metadata
  - Use Redis-backed cache for lyrics and metadata caches where appropriate
- Archival and partitioning:
  - For high-volume tables (song history, health logs, analytics), consider partitioning by date ranges and archiving older records to maintain performance

## Troubleshooting Guide
Common issues and resolutions:
- Constraint violations:
  - Duplicate emails or keys: validate input before writes and handle unique constraint exceptions gracefully
  - Foreign key errors: ensure referential integrity by checking parent records exist
- Performance regressions:
  - Missing indexes: analyze slow query logs and add targeted indexes
  - N+1 queries: refactor Eloquent queries to use with() and select() appropriately
- Data consistency:
  - Ensure atomic transactions for multi-table updates (e.g., creating a station and its initial taxonomy entries)
- Security:
  - Validate and sanitize inputs
  - Protect sensitive fields (passwords, two-factor secrets, passkey credentials)

**Section sources**
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Conclusion
Stream XLocal’s database schema is organized around core identity and settings, with modular extensions for banners and radio operations. Strong constraints and well-defined relationships provide data integrity, while caching and indexing strategies support scalability. Lifecycle management includes soft deletes and archival policies for high-volume tables. Security measures protect sensitive fields, and robust backup/recovery procedures ensure resilience.

## Appendices

### Data Access Patterns Through Eloquent Models
- Users:
  - Relationships: passkeys(), banners(), stations()
  - Attributes: role, two-factor fields, password_changed_at
- Banners:
  - Relationships: user(), clickLogs()
  - Attributes: active, published_at
- Radio Stations:
  - Relationships: categories(), genres(), taxonomies(), collections(), images(), promotions(), healthLogs(), analytics(), lyricsCache(), metadataCache(), songHistory(), revisions(), auditLogs()
  - Attributes: is_active, metadata, last_seen_at

**Section sources**
- [User.php](file://app/Models/User.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Caching Strategies
- Settings cache:
  - Load once per request or globally cached with short TTL
- Lyrics and metadata caches:
  - Store fetched content with identifiers and timestamps
  - Invalidate on updates or after expiration

**Section sources**
- [Setting.php](file://app/Models/Setting.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

### Data Lifecycle Management
- Soft deletes:
  - Apply to non-critical entities (e.g., promotions, images) to allow recovery
- Archival policies:
  - Move old song history, health logs, and analytics to archive tables or partitions
- Cleanup procedures:
  - Scheduled jobs to purge expired cache entries and anonymize old click logs

**Section sources**
- [2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

### Security Measures
- Encryption:
  - Passwords hashed by framework
  - Two-factor secrets and passkey credentials stored securely
  - Consider encrypting additional sensitive fields at rest
- Backup and recovery:
  - Regular full and incremental backups
  - Point-in-time recovery for critical tables
  - Test restore procedures periodically

**Section sources**
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)