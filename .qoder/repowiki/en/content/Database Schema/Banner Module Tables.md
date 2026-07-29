# Banner Module Tables

<cite>
**Referenced Files in This Document**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [banner.php](file://modules/Banner/Config/banner.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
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
This document provides comprehensive data model documentation for Stream XLocal’s banner module tables. It covers the schema for banner management, including campaign definitions, targeting rules, scheduling, and display configurations. It also documents click tracking tables with visitor identification, timestamp recording, and conversion attribution. The document explains banner-to-station relationships and contextual targeting mechanisms, defines fields for banner properties such as dimensions, file paths, HTML content, and display conditions, and outlines indexing strategies for high-frequency click tracking queries and banner serving performance. Finally, it includes examples of common reporting queries for campaign analytics and ROI measurement, addresses data retention policies for click logs and archival strategies for historical campaign data, and highlights security considerations for banner content validation and XSS prevention.

## Project Structure
The banner module is implemented under modules/Banner and includes models, migrations, controllers, routes, configuration, resources, and tests. The core data model resides in the migration and Eloquent models, while controllers expose API endpoints for serving banners and recording clicks. Configuration and resource shaping support flexible display and reporting.

```mermaid
graph TB
subgraph "Banner Module"
M["Migration<br/>create_banners_table"]
BM["Model: Banner"]
BCL["Model: BannerClickLog"]
FBC["Front Controller: BannerController"]
ABC["Admin Controller: BannerController"]
AR["API Routes: api.php"]
WR["Web Routes: web.php"]
CFG["Config: banner.php"]
BR["Resource: BannerResource"]
TST["Tests: BannerTest.php"]
end
M --> BM
M --> BCL
FBC --> BM
FBC --> BCL
ABC --> BM
ABC --> BCL
AR --> FBC
WR --> ABC
BM --> BR
CFG --> FBC
CFG --> ABC
TST --> FBC
TST --> ABC
```

**Diagram sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [banner.php](file://modules/Banner/Config/banner.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)

**Section sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [banner.php](file://modules/Banner/Config/banner.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)

## Core Components
- Banner table: Stores campaign definitions, targeting rules, scheduling windows, and display configurations. Fields include identifiers, names, statuses, start/end times, weights, priority, dimensions, file paths or HTML content, and flags controlling visibility and behavior.
- Banner click log table: Records each click event with visitor identification (e.g., session or device fingerprint), banner identifier, timestamp, referrer context, and optional conversion attribution fields.

Key responsibilities:
- Banner model: Encapsulates campaign lifecycle, availability checks, and relationship to click logs.
- Click log model: Captures high-volume events efficiently and supports analytics aggregation.
- Front controller: Serves eligible banners based on context and records clicks.
- Admin controller: Manages creation, updates, and deletion of banners.
- Routes: Define API endpoints for serving banners and logging clicks.
- Config: Provides module-level settings influencing banner selection and behavior.
- Resource: Shapes responses for API consumers.

**Section sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [banner.php](file://modules/Banner/Config/banner.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

## Architecture Overview
The banner system follows a typical MVC pattern with clear separation between data persistence, business logic, and HTTP interfaces. The front controller selects an eligible banner using contextual criteria and returns it via API; subsequent clicks are recorded asynchronously or synchronously depending on configuration.

```mermaid
sequenceDiagram
participant Client as "Client App"
participant API as "Front BannerController"
participant Model as "Banner Model"
participant DB as "Banners Table"
participant Log as "BannerClickLog Model"
participant LogDB as "Click Logs Table"
Client->>API : GET /api/banners?context=...
API->>Model : selectEligibleBanner(context)
Model->>DB : query active, scheduled, targeted banners
DB-->>Model : candidate banner(s)
Model-->>API : selected banner
API-->>Client : {banner, metadata}
Client->>API : POST /api/banners/{id}/click
API->>Log : recordClick(visitorId, bannerId, meta)
Log->>LogDB : insert click event
LogDB-->>Log : success
Log-->>API : {status : recorded}
API-->>Client : {acknowledged}
```

**Diagram sources**
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [api.php](file://modules/Banner/Routes/api.php)

## Detailed Component Analysis

### Data Model: Banners Table
Purpose:
- Defines campaigns and their display behavior.
- Supports targeting by station, page context, time windows, and audience attributes.
- Controls rendering via dimensions, media files, or inline HTML.

Representative fields:
- id: Primary key.
- name: Human-readable campaign title.
- status: Active/inactive/paused.
- starts_at / ends_at: Scheduling window.
- weight / priority: Selection preference among candidates.
- width / height: Display dimensions.
- media_path / html_content: Asset path or inline markup.
- target_station_id: Optional foreign key linking to a radio station (if applicable).
- target_contexts: JSON or structured field describing page/context filters.
- created_at / updated_at: Timestamps.

Relationships:
- One-to-many with click logs.
- Optional many-to-one with stations if station-based targeting is used.

Indexing strategy:
- Indexes on status, starts_at, ends_at for fast eligibility filtering.
- Composite index on (status, starts_at, ends_at) to optimize scheduling queries.
- Index on target_station_id when station-based targeting is enabled.
- Partial or filtered indexes where supported to reduce size and improve speed.

Display conditions:
- Time-based activation via starts_at/ends_at.
- Contextual matching via target_contexts.
- Weighted random selection among eligible banners.

Security considerations:
- Validate and sanitize HTML content before storage/rendering.
- Enforce allowed MIME types and sizes for media assets.
- Use CSP headers and server-side escaping to prevent XSS.

**Section sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

### Data Model: Banner Click Logs Table
Purpose:
- High-throughput event store for click tracking.
- Enables analytics, attribution, and ROI measurement.

Representative fields:
- id: Primary key.
- banner_id: Foreign key to banners.
- visitor_id: Session ID, device fingerprint, or anonymized user token.
- ip_address / user_agent: Optional request context.
- referrer_url: Source URL or campaign tag.
- clicked_at: Event timestamp.
- conversion_flag / conversion_id: Optional linkage to downstream conversions.
- created_at: Ingestion timestamp.

Indexing strategy:
- Index on banner_id for per-campaign metrics.
- Index on clicked_at for time-series aggregations.
- Composite index on (banner_id, clicked_at) for efficient rollups.
- Index on visitor_id for deduplication and funnel analysis.
- Partitioning by time (e.g., monthly) for large datasets.

Retention and archival:
- Retain raw logs for a defined period (e.g., 90 days).
- Aggregate daily/monthly summaries into summary tables.
- Archive older partitions to cold storage and drop raw rows after policy.

Security considerations:
- Do not store PII beyond what is necessary.
- Normalize and hash identifiers where appropriate.
- Rate-limit click endpoints to mitigate abuse.

**Section sources**
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)

### Banner-to-Station Relationships and Targeting
- If station-based targeting is used, banners link to stations via target_station_id.
- Contextual targeting uses target_contexts to match pages, categories, or other attributes.
- Eligibility is determined by combining schedule, status, and context matches.

```mermaid
erDiagram
BANNERS {
int id PK
string name
enum status
datetime starts_at
datetime ends_at
int weight
int priority
int width
int height
string media_path
text html_content
int target_station_id FK
json target_contexts
datetime created_at
datetime updated_at
}
BANNER_CLICK_LOGS {
int id PK
int banner_id FK
string visitor_id
string ip_address
string user_agent
string referrer_url
datetime clicked_at
boolean conversion_flag
string conversion_id
datetime created_at
}
RADIO_STATIONS {
int id PK
string name
}
BANNERS ||--o{ BANNER_CLICK_LOGS : "has many"
RADIO_STATIONS ||--o{ BANNERS : "targets"
```

**Diagram sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

### API Endpoints and Routing
- Serve eligible banners based on context parameters.
- Record click events with minimal payload.
- Admin endpoints manage banner CRUD operations.

```mermaid
flowchart TD
Start(["Request Received"]) --> Parse["Parse Query Params<br/>context, station, page"]
Parse --> Filter["Filter Banners<br/>status + schedule + context"]
Filter --> Select["Select Candidate<br/>by weight/priority"]
Select --> Respond["Return Banner Payload"]
Respond --> End(["Response Sent"])
```

**Diagram sources**
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [api.php](file://modules/Banner/Routes/api.php)

**Section sources**
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [web.php](file://modules/Banner/Routes/web.php)

### Configuration and Resources
- Config banner.php controls module behavior such as default dimensions, cache TTL, and feature flags.
- BannerResource shapes API responses for consistent consumption across clients.

**Section sources**
- [banner.php](file://modules/Banner/Config/banner.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

### Testing and Validation
- Feature tests validate banner selection and click recording flows.
- Tests cover edge cases like scheduling boundaries and invalid contexts.

**Section sources**
- [BannerTest.php](file://tests/Feature/Banner/BannerTest.php)

## Dependency Analysis
The banner module depends on database tables defined by migrations and exposes functionality through controllers and routes. Models encapsulate business logic and relationships.

```mermaid
graph LR
MIG["Migration: create_banners_table"] --> BM["Model: Banner"]
BM --> BCL["Model: BannerClickLog"]
FBC["Front Controller"] --> BM
FBC --> BCL
ABC["Admin Controller"] --> BM
ABC --> BCL
AR["Routes: api.php"] --> FBC
WR["Routes: web.php"] --> ABC
CFG["Config: banner.php"] --> FBC
CFG --> ABC
RES["Resource: BannerResource"] --> FBC
```

**Diagram sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [banner.php](file://modules/Banner/Config/banner.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

**Section sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [api.php](file://modules/Banner/Routes/api.php)
- [web.php](file://modules/Banner/Routes/web.php)
- [banner.php](file://modules/Banner/Config/banner.php)
- [BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

## Performance Considerations
- Indexing:
  - Banners: (status, starts_at, ends_at), (target_station_id), and partial indexes for active campaigns.
  - Click logs: (banner_id, clicked_at), (clicked_at), (visitor_id).
- Caching:
  - Cache eligible banner lists per context with short TTLs.
  - Use read replicas for heavy analytical queries.
- Batch writes:
  - Queue click events for asynchronous processing at scale.
- Partitioning:
  - Partition click logs by month to keep hot data small.
- Query optimization:
  - Avoid SELECT *; project only needed columns.
  - Use LIMIT and pagination for listing endpoints.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- No banners served:
  - Verify status and schedule windows.
  - Check context matching rules and target_station_id.
- Click logs missing:
  - Confirm click endpoint is called and not rate-limited.
  - Inspect queue workers and write throughput.
- Slow queries:
  - Review indexes and execution plans.
  - Add composite indexes for frequent filters.
- Security warnings:
  - Ensure HTML sanitization and CSP enforcement.
  - Validate media uploads and restrict executable content.

**Section sources**
- [Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

## Conclusion
The banner module provides a robust foundation for campaign-driven ad serving with precise targeting, scheduling, and detailed click analytics. Proper indexing, caching, and partitioning ensure scalability, while strong validation and sanitization protect against XSS and misuse. With well-defined reporting queries and retention policies, teams can measure campaign effectiveness and maintain compliance over time.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Field Definitions Summary
- Banners:
  - Campaign identity: id, name, status.
  - Scheduling: starts_at, ends_at.
  - Selection: weight, priority.
  - Display: width, height, media_path, html_content.
  - Targeting: target_station_id, target_contexts.
  - Audit: created_at, updated_at.
- Click Logs:
  - Attribution: banner_id, visitor_id, referrer_url.
  - Context: ip_address, user_agent.
  - Timing: clicked_at, created_at.
  - Conversion: conversion_flag, conversion_id.

**Section sources**
- [2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)

### Reporting Queries Examples
- Impressions and clicks per campaign:
  - Group click logs by banner_id and date; join with banners for names and status.
- Click-through rate (CTR):
  - Divide total clicks by estimated impressions (impressions may be tracked separately or inferred from served counts).
- Top-performing banners:
  - Order by clicks or conversions within a date range.
- ROI measurement:
  - Join conversion_id to revenue or goal values; aggregate by campaign and compute return ratios.

[No sources needed since this section provides general guidance]

### Data Retention and Archival Strategy
- Raw click logs: retain for a fixed period (e.g., 90 days).
- Summaries: maintain daily/monthly aggregates for long-term analytics.
- Archival: move older partitions to cold storage and purge raw rows after retention window.
- Compliance: anonymize or delete personal identifiers per policy.

[No sources needed since this section provides general guidance]

### Security Considerations
- Input validation:
  - Sanitize HTML content; allow only safe tags and attributes.
  - Validate media file types and sizes.
- Output protection:
  - Apply Content Security Policy headers.
  - Escape dynamic content in templates.
- Abuse mitigation:
  - Rate-limit click endpoints.
  - Detect and block automated traffic patterns.

[No sources needed since this section provides general guidance]