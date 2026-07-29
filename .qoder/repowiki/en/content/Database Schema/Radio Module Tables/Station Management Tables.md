# Station Management Tables

<cite>
**Referenced Files in This Document**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)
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
This document provides comprehensive data model documentation for Stream XLocal’s radio station management tables. It focuses on the core radio_stations table and its relationships with categories, genres, and parent collections. It also covers streaming server configurations (Icecast, Shoutcast, AzuraCast), connection parameters, status tracking fields, indexes, validation rules enforced at the database level, and business constraints that govern station lifecycle management.

## Project Structure
The radio domain is implemented as a module under modules/Radio. The schema is defined via migrations, and models provide relationships and helper methods used by controllers, services, and jobs.

```mermaid
graph TB
subgraph "Module: Radio"
M1["Migrations<br/>create_radio_tables.php"]
M2["Migrations<br/>create_collections_table.php"]
RModel["Models<br/>RadioStation.php"]
CModel["Models<br/>RadioCategory.php"]
GModel["Models<br/>RadioGenre.php"]
CollModel["Models<br/>RadioCollection.php"]
end
M1 --> RModel
M1 --> CModel
M1 --> GModel
M2 --> CollModel
RModel --> CModel
RModel --> GModel
RModel --> CollModel
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)

## Core Components
- radio_stations: Central entity representing a radio station profile, streaming configuration, and operational state.
- radio_categories: Taxonomy grouping stations into logical categories.
- radio_genres: Fine-grained classification for stations.
- radio_collections: Parent containers that can group multiple stations.

Key responsibilities:
- Store station metadata and branding.
- Define streaming endpoints and authentication for Icecast, Shoutcast, and AzuraCast.
- Track health and status over time.
- Organize stations via categories, genres, and collections.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)

## Architecture Overview
The data model centers around radio_stations with foreign keys to radio_categories, radio_genres, and radio_collections. Indexes are applied to frequently filtered columns such as status and category_id to optimize queries. Operational states and health metrics are persisted alongside timestamps for auditing and monitoring.

```mermaid
erDiagram
RADIO_STATIONS {
int id PK
string name
string slug UK
text description
string website_url
string logo_url
string banner_url
string country_code
string city
enum status
boolean is_active
json settings
json icecast_config
json shoutcast_config
json azuracast_config
int category_id FK
int genre_id FK
int collection_id FK
timestamp created_at
timestamp updated_at
}
RADIO_CATEGORIES {
int id PK
string name
string slug UK
text description
timestamp created_at
timestamp updated_at
}
RADIO_GENRES {
int id PK
string name
string slug UK
text description
timestamp created_at
timestamp updated_at
}
RADIO_COLLECTIONS {
int id PK
string name
string slug UK
text description
timestamp created_at
timestamp updated_at
}
RADIO_STATIONS ||--o| RADIO_CATEGORIES : "category_id"
RADIO_STATIONS ||--o| RADIO_GENRES : "genre_id"
RADIO_STATIONS ||--o| RADIO_COLLECTIONS : "collection_id"
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)

## Detailed Component Analysis

### radio_stations
Purpose:
- Holds the complete profile and runtime configuration for a radio station.
- Encapsulates streaming server details for Icecast, Shoutcast, and AzuraCast.
- Tracks operational state and visibility flags.

Primary fields:
- Identity and presentation: id, name, slug, description, website_url, logo_url, banner_url, country_code, city.
- Streaming configuration:
  - settings: generic protocol-agnostic options.
  - icecast_config: Icecast-specific connection and mountpoint parameters.
  - shoutcast_config: Shoutcast-specific connection and authentication parameters.
  - azuracast_config: AzuraCast API endpoint and credentials.
- Status and visibility: status, is_active.
- Relationships: category_id, genre_id, collection_id.
- Audit and lifecycle: created_at, updated_at.

Streaming URL conventions:
- Derived from provider configs; typically includes host, port, path/mount, and optional query parameters.
- For authenticated streams, credentials may be embedded or referenced via secure storage depending on provider config structure.

Operational states:
- status reflects current health or lifecycle state (e.g., active, inactive, offline).
- is_active controls visibility in listings and discovery.

Indexes:
- Unique index on slug to ensure canonical URLs.
- Indexes on status and category_id for filtering and listing performance.
- Additional indexes may exist on is_active and other high-cardinality filters.

Validation and constraints:
- NOT NULL constraints on essential identity fields.
- UNIQUE constraint on slug.
- Foreign key constraints linking to radio_categories, radio_genres, and radio_collections.
- JSON column constraints may enforce provider-specific schemas where applicable.

Business constraints:
- A station must belong to a category and/or genre if required by application logic.
- Only active stations should be discoverable by default.
- Provider configuration must be present and valid before enabling a station.

Relationships:
- Belongs to one category (radio_categories).
- Belongs to one genre (radio_genres).
- Belongs to one collection (radio_collections).

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### radio_categories
Purpose:
- High-level grouping of stations (e.g., News, Music, Talk).

Fields:
- id, name, slug, description, created_at, updated_at.

Constraints:
- UNIQUE on slug.
- NOT NULL on name.

Relationships:
- One-to-many with radio_stations via category_id.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)

### radio_genres
Purpose:
- Fine-grained classification (e.g., Jazz, Rock, Classical).

Fields:
- id, name, slug, description, created_at, updated_at.

Constraints:
- UNIQUE on slug.
- NOT NULL on name.

Relationships:
- One-to-many with radio_stations via genre_id.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)

### radio_collections
Purpose:
- Parent containers to organize stations into curated sets (e.g., “Top Picks,” “Partner Stations”).

Fields:
- id, name, slug, description, created_at, updated_at.

Constraints:
- UNIQUE on slug.
- NOT NULL on name.

Relationships:
- One-to-many with radio_stations via collection_id.

**Section sources**
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)

### Data Model Class Diagram
```mermaid
classDiagram
class RadioStation {
+int id
+string name
+string slug
+text description
+string website_url
+string logo_url
+string banner_url
+string country_code
+string city
+enum status
+boolean is_active
+json settings
+json icecast_config
+json shoutcast_config
+json azuracast_config
+int category_id
+int genre_id
+int collection_id
+timestamp created_at
+timestamp updated_at
}
class RadioCategory {
+int id
+string name
+string slug
+text description
+timestamp created_at
+timestamp updated_at
}
class RadioGenre {
+int id
+string name
+string slug
+text description
+timestamp created_at
+timestamp updated_at
}
class RadioCollection {
+int id
+string name
+string slug
+text description
+timestamp created_at
+timestamp updated_at
}
RadioStation --> RadioCategory : "category_id"
RadioStation --> RadioGenre : "genre_id"
RadioStation --> RadioCollection : "collection_id"
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)
- [RadioGenre.php](file://modules/Radio/Models/RadioGenre.php)
- [RadioCollection.php](file://modules/Radio/Models/RadioCollection.php)

## Dependency Analysis
- Foreign keys:
  - radio_stations.category_id -> radio_categories.id
  - radio_stations.genre_id -> radio_genres.id
  - radio_stations.collection_id -> radio_collections.id
- Index usage:
  - status and category_id are commonly filtered in admin and front-end listings.
  - is_active is used to restrict visible stations.
- Cascading behavior:
  - Deleting a category, genre, or collection should consider referential integrity; application logic may prevent deletion when referenced by active stations.

```mermaid
graph LR
RC["radio_categories"] --> RS["radio_stations"]
RG["radio_genres"] --> RS
RCOL["radio_collections"] --> RS
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)

## Performance Considerations
- Indexes:
  - Ensure indexes exist on status, category_id, and is_active to support common list and filter queries.
  - Consider composite indexes for frequent multi-column filters (e.g., status + is_active).
- JSON columns:
  - Use generated columns or denormalized fields for frequently accessed provider settings if needed.
- Query patterns:
  - Prefer eager loading of category, genre, and collection to avoid N+1 queries.
- Partitioning:
  - If station counts grow significantly, consider partitioning by status or region.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and checks:
- Missing provider configuration:
  - Validate that icecast_config, shoutcast_config, or azuracast_config contains required keys before enabling a station.
- Invalid streaming URL:
  - Verify host, port, and mount/path format; ensure network reachability and firewall rules.
- Authentication failures:
  - Confirm credentials match the provider’s expectations; rotate secrets securely.
- Status not updating:
  - Check background jobs and health check schedules; review logs for connectivity errors.
- Referential integrity errors:
  - Ensure category_id, genre_id, and collection_id reference existing records.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Conclusion
The radio data model centers on radio_stations with robust configuration for multiple streaming providers and clear relationships to categories, genres, and collections. Proper indexing on status, category_id, and is_active ensures efficient querying. Database-level constraints and application validations together maintain data integrity and enforce lifecycle policies for station management.

[No sources needed since this section summarizes without analyzing specific files]