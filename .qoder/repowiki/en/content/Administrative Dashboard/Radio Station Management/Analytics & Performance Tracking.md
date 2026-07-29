# Analytics & Performance Tracking

<cite>
**Referenced Files in This Document**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [Frontend MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [console.php](file://routes/console.php)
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
This document explains the radio station analytics and performance tracking system. It covers how listener statistics are collected, streaming quality metrics are measured, and usage patterns are analyzed. It also documents the analytics dashboard features such as real-time listener counts, peak usage periods, geographic distribution, and device type breakdowns. Additionally, it details song history tracking, popular content analysis, listener engagement metrics, and performance monitoring including stream latency, buffer rates, connection success/failure ratios, and bandwidth utilization. Practical examples for generating custom reports, setting up performance alerts, and analyzing listener behavior patterns are included, along with data aggregation strategies, reporting schedules, and export capabilities.

## Project Structure
The analytics and performance tracking functionality is primarily implemented within the Radio module and its associated frontend resources:
- Models and migrations define persistent storage for analytics and health logs.
- Services and jobs perform periodic checks and metric collection.
- Admin controllers expose endpoints for dashboards and exports.
- Frontend pages and composables render real-time insights and charts.

```mermaid
graph TB
subgraph "Backend (Laravel)"
A["Admin StationMonitoringController"]
B["HealthService"]
C["HealthCheckJob"]
D["HealthCheckStationJob"]
E["RadioStationAnalytics Model"]
F["RadioStationHealthLog Model"]
G["RadioSongHistory Model"]
H["Migrations<br/>analytics table<br/>health logs table<br/>song history table"]
end
subgraph "Frontend (Vue + Inertia)"
I["Monitoring.vue"]
J["useRadioSSE.ts"]
K["Frontend MetadataController"]
end
A --> B
C --> B
D --> B
B --> E
B --> F
A --> G
I --> A
I --> J
J --> A
K --> G
H --> E
H --> F
H --> G
```

**Diagram sources**
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [Frontend MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [Frontend MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)

## Core Components
- Analytics model and schema: The analytics model persists time-series metrics for each station, including listener counts, stream status, and related metadata. The migration defines the table structure used by the analytics pipeline.
- Health service and jobs: The health service orchestrates health checks and metric collection. Background jobs periodically execute these checks to avoid blocking request handling.
- Monitoring controller and UI: An admin controller exposes endpoints for dashboard queries and exports. The Vue page renders live metrics using server-sent events via a dedicated composable.
- Song history and metadata: Song history records capture track changes and metadata updates, enabling popular content analysis and engagement metrics. Events propagate changes across the system.

Key responsibilities:
- Collect and store listener statistics and streaming quality metrics.
- Provide API endpoints for dashboard visualization and export.
- Track song history and emit events for downstream processing.
- Support real-time updates through SSE.

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)

## Architecture Overview
The system follows a modular architecture:
- Data collection layer: Jobs invoke the health service to poll upstream streams and compute metrics.
- Persistence layer: Metrics are stored in analytics and health log tables; song history is persisted separately.
- Presentation layer: Admin controllers serve aggregated data to the dashboard; SSE enables real-time updates.
- Event-driven integration: Events like metadata updates and track changes drive notifications and analytics enrichment.

```mermaid
sequenceDiagram
participant Scheduler as "Console Scheduler"
participant Job as "HealthCheckJob / HealthCheckStationJob"
participant Service as "HealthService"
participant DB as "Analytics & Health Logs"
participant Controller as "StationMonitoringController"
participant UI as "Monitoring.vue"
participant SSE as "useRadioSSE.ts"
Scheduler->>Job : "Run scheduled job"
Job->>Service : "Perform health check and collect metrics"
Service->>DB : "Persist analytics and health logs"
UI->>Controller : "Request dashboard data"
Controller-->>UI : "Return aggregated metrics"
UI->>SSE : "Subscribe to real-time events"
SSE-->>UI : "Stream live updates"
```

**Diagram sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Detailed Component Analysis

### Listener Statistics Collection
- Collection mechanism: Health service performs periodic checks against upstream stations to determine current listeners and stream status. Results are persisted via the analytics model.
- Real-time display: The dashboard subscribes to SSE to reflect live listener counts without polling overhead.
- Aggregation: Controllers provide time-windowed aggregations for trends and peak detection.

```mermaid
flowchart TD
Start(["Start Collection"]) --> Poll["Poll Upstream Stream"]
Poll --> Parse["Parse Listener Count & Status"]
Parse --> Persist["Persist to Analytics Table"]
Persist --> Aggregate["Aggregate for Dashboard"]
Aggregate --> Emit["Emit SSE Update"]
Emit --> End(["End Cycle"])
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### Streaming Quality Metrics
- Latency measurement: Health checks record latency values; a migration adds a latency field to health logs for detailed analysis.
- Buffer rate estimation: Derived from repeated health checks and observed reconnection patterns.
- Connection success/failure ratios: Computed from health log entries over time windows.
- Bandwidth utilization: Estimated based on stream bitrate and active connections.

```mermaid
classDiagram
class HealthService {
+performHealthCheck(stationId)
+recordLatency(stationId, latencyMs)
+computeConnectionRatio(stationId, windowMinutes)
}
class HealthCheckJob {
+handle()
}
class HealthCheckStationJob {
+handle()
}
class RadioStationHealthLog {
+station_id
+latency_ms
+status
+created_at
}
HealthCheckJob --> HealthService : "invokes"
HealthCheckStationJob --> HealthService : "invokes"
HealthService --> RadioStationHealthLog : "writes"
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)

### Usage Pattern Analysis
- Peak usage periods: Aggregated listener counts over hourly/daily windows identify peaks.
- Geographic distribution: If available, location metadata from upstream or client-side telemetry can be grouped by region/country.
- Device type breakdown: Client-side metadata (e.g., user agent) can be captured and categorized into devices.

Implementation notes:
- Use time-based grouping queries on analytics tables.
- Enrich records with geolocation/device fields where possible.
- Expose filtered endpoints for the dashboard.

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)

### Analytics Dashboard Features
- Real-time listener counts: Delivered via SSE to the Monitoring page.
- Peak usage periods: Visualized using aggregated series from analytics.
- Geographic distribution and device breakdowns: Rendered from enriched datasets if present.

```mermaid
sequenceDiagram
participant UI as "Monitoring.vue"
participant SSE as "useRadioSSE.ts"
participant Ctrl as "StationMonitoringController"
participant Svc as "HealthService"
participant DB as "Analytics Tables"
UI->>Ctrl : "GET /admin/stations/{id}/monitoring"
Ctrl->>Svc : "Fetch latest metrics"
Svc->>DB : "Query aggregated data"
DB-->>Svc : "Metrics"
Svc-->>Ctrl : "Aggregated result"
Ctrl-->>UI : "JSON payload"
UI->>SSE : "Open event stream"
SSE-->>UI : "Live updates"
```

**Diagram sources**
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

**Section sources**
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### Song History Tracking and Popular Content Analysis
- Recording track changes: Events such as TrackChanged and MetadataUpdated trigger persistence of song history records.
- Popular content: Frequency analysis of songs/artists over time windows yields top tracks and artists.
- Engagement metrics: Combine play duration estimates with listener counts to derive engagement scores.

```mermaid
erDiagram
RADIO_STATION_ANALYTICS {
int id PK
int station_id FK
datetime recorded_at
int listeners
float latency_ms
string status
}
RADIO_SONG_HISTORY {
int id PK
int station_id FK
string title
string artist
string album
datetime played_at
}
RADIO_STATION_ANALYTICS ||--o{ RADIO_SONG_HISTORY : "tracks per station"
```

**Diagram sources**
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

**Section sources**
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)

### Listener Engagement Metrics
- Engagement scoring: Combine listener count, session length proxies, and repeat plays to estimate engagement.
- Retention indicators: Identify returning listeners via consistent identifiers when available.
- Correlation with content: Map high-engagement periods to popular tracks or genres.

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)

### Performance Monitoring
- Stream latency: Recorded in health logs; migration adds explicit latency column for precise measurements.
- Buffer rates: Inferred from repeated failures and recovery patterns.
- Connection success/failure ratios: Computed from health log statuses over configurable windows.
- Bandwidth utilization: Estimated from known stream bitrates multiplied by concurrent listeners.

```mermaid
flowchart TD
A["Collect Health Checks"] --> B["Record Latency & Status"]
B --> C["Compute Ratios Over Window"]
C --> D["Estimate Bandwidth Utilization"]
D --> E["Expose via Dashboard API"]
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)

### Alerts and Notifications
- Offline detection: When health checks indicate offline status, an offline notification is dispatched.
- Alert thresholds: Configure thresholds for latency, failure ratio, and listener drops to trigger alerts.
- Notification channels: Email or webhook integrations can be wired to the notification system.

**Section sources**
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

## Dependency Analysis
The following diagram shows key dependencies among components involved in analytics and performance tracking.

```mermaid
graph LR
HCJ["HealthCheckJob"] --> HS["HealthService"]
HCSJ["HealthCheckStationJob"] --> HS
HS --> RSA["RadioStationAnalytics"]
HS --> RHL["RadioStationHealthLog"]
SM["StationMonitoringController"] --> HS
MV["Monitoring.vue"] --> SM
SSE["useRadioSSE.ts"] --> MV
MSC["Frontend MetadataController"] --> RSH["RadioSongHistory"]
MU["MetadataUpdated"] --> RSH
TC["TrackChanged"] --> RSH
```

**Diagram sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [Frontend MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)

**Section sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [Frontend MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)

## Performance Considerations
- Batch writes: Group analytics inserts to reduce database load during high-frequency checks.
- Indexing: Ensure indexes on station_id and recorded_at for efficient time-window queries.
- Backpressure: Use queues for health checks to prevent spikes from overwhelming workers.
- SSE scaling: Consider a message bus or cache-backed SSE provider for horizontal scaling.
- Data retention: Implement archival or downsampling policies for long-term analytics.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
- Missing latency values: Verify that the latency migration has been applied and that health checks populate the latency field.
- No real-time updates: Confirm SSE subscription is established and that the backend emits events consistently.
- Stale dashboard data: Check scheduler execution and queue worker status for background jobs.
- High failure ratios: Inspect upstream stream availability and network connectivity; adjust retry/backoff parameters.

**Section sources**
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)

## Conclusion
The analytics and performance tracking system integrates health checks, event-driven metadata updates, and a real-time dashboard to deliver actionable insights into listener behavior and stream quality. By leveraging scheduled jobs, robust persistence, and SSE-powered UI updates, operators can monitor performance, analyze usage patterns, and respond proactively to issues.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Examples

- Generating custom reports:
  - Query aggregated listener counts and latency over selected windows via the monitoring controller endpoints.
  - Filter by station, date range, and metric type to produce tailored reports.
  - Export results in CSV/JSON for external analysis tools.

- Setting up performance alerts:
  - Define thresholds for latency, failure ratio, and listener drops.
  - Integrate with notification channels to dispatch alerts when thresholds are breached.
  - Use offline notifications as a baseline for critical conditions.

- Analyzing listener behavior patterns:
  - Combine song history frequency with listener counts to identify popular content and peak periods.
  - Segment by geography and device types where metadata is available.
  - Correlate engagement spikes with promotional campaigns or featured playlists.

- Data aggregation strategies:
  - Hourly and daily rollups for trend analysis.
  - Sliding windows for real-time metrics and alerting.
  - Downsampling for long-term storage efficiency.

- Reporting schedules:
  - Schedule periodic aggregation jobs via the console scheduler.
  - Align report generation with business hours and operational needs.

- Export capabilities:
  - Provide endpoints to download aggregated datasets.
  - Support pagination and filtering for large exports.

**Section sources**
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [console.php](file://routes/console.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)