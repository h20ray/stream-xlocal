# Analytics & Reporting

<cite>
**Referenced Files in This Document**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [partner.php](file://modules/Radio/Routes/partner.php)
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)
- [Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [health_check_job.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [health_check_station_job.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [station_health_log_model.php](file://modules/Radio/Models/RadioStationHealthLog.php)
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
This document describes the analytics and reporting system that provides partners with detailed insights into their station’s performance and audience engagement. It covers listener demographics analysis (geographic distribution, device usage patterns, listening duration trends), peak listening time identification, audience retention metrics, real-time listener tracking, historical data analysis with customizable date ranges, practical examples for generating custom reports and exporting to CSV/Excel, integration with third-party analytics platforms, data privacy compliance and anonymization techniques, and performance optimization for large datasets.

The system is implemented as a modular feature within the Radio module, with dedicated models, migrations, controllers, DTOs, resources, routes, and Vue-based dashboards. Real-time updates are provided via server-sent events (SSE).

## Project Structure
The analytics and reporting functionality spans several layers:
- Data layer: Eloquent model and migration for analytics storage
- API layer: Partner dashboard controller and resource classes
- UI layer: Partner and radio analytics pages
- Real-time layer: SSE composable for live updates
- Operational telemetry: Health logs and monitoring endpoints

```mermaid
graph TB
subgraph "UI"
PAnalytics["Partner Analytics Page<br/>resources/js/pages/partner/Analytics.vue"]
RAnalytics["Radio Analytics Page<br/>resources/js/pages/radio/Analytics.vue"]
SSE["SSE Composable<br/>resources/js/composables/useRadioSSE.ts"]
end
subgraph "API"
PDC["Partner Dashboard Controller<br/>modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php"]
SHR["Song History Resource<br/>modules/Radio/Http/Resources/SongHistoryResource.php"]
LDTO["Listeners Info DTO<br/>modules/Radio/DTO/ListenersInfo.php"]
end
subgraph "Data"
Model["Radio Station Analytics Model<br/>modules/Radio/Models/RadioStationAnalytics.php"]
Migration["Analytics Table Migration<br/>modules/Radio/Database/Migrations/...create_radio_station_analytics_table.php"]
end
subgraph "Realtime"
HealthSvc["Health Service<br/>modules/Radio/Services/HealthService.php"]
HJob["Health Check Job<br/>modules/Radio/Jobs/HealthCheckJob.php"]
HSJob["Health Check Station Job<br/>modules/Radio/Jobs/HealthCheckStationJob.php"]
HLog["Station Health Log Model<br/>modules/Radio/Models/RadioStationHealthLog.php"]
end
PAnalytics --> PDC
RAnalytics --> PDC
SSE --> PDC
PDC --> SHR
PDC --> LDTO
PDC --> Model
Model --> Migration
PDC --> HealthSvc
HealthSvc --> HJob
HealthSvc --> HSJob
HSJob --> HLog
```

**Diagram sources**
- [Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [health_check_job.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [health_check_station_job.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [station_health_log_model.php](file://modules/Radio/Models/RadioStationHealthLog.php)

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [partner.php](file://modules/Radio/Routes/partner.php)
- [Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [health_check_job.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [health_check_station_job.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [station_health_log_model.php](file://modules/Radio/Models/RadioStationHealthLog.php)

## Core Components
- Analytics data model and schema: The analytics table stores aggregated and event-level metrics used by partner dashboards and reports.
- Partner dashboard controller: Exposes endpoints for historical and real-time analytics, including filtering by date range and grouping by dimensions such as hour-of-day or geography.
- Resources and DTOs: Song history resource and listeners info DTO normalize data for consumption by the frontend.
- Real-time updates: Server-sent events deliver live listener counts and status changes.
- Monitoring and health: Health service and jobs record operational signals that can be correlated with listener behavior.

Key responsibilities:
- Persist analytics records with appropriate indexing for fast queries
- Provide filtered aggregation APIs for charts and tables
- Stream live metrics to the UI
- Support export-ready payloads for CSV/Excel generation

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Architecture Overview
The analytics architecture combines batched historical data with real-time streaming:
- Historical analytics are stored in the analytics table and served via the partner dashboard controller.
- Real-time listener presence is updated through health checks and streamed to the UI using SSE.
- Frontend components consume both historical and live data to render charts, tables, and alerts.

```mermaid
sequenceDiagram
participant Browser as "Browser UI"
participant SSE as "SSE Composable"
participant API as "Partner Dashboard Controller"
participant Model as "Analytics Model"
participant Health as "Health Service"
participant Jobs as "Health Check Jobs"
participant DB as "Database"
Browser->>SSE : Initialize SSE connection
SSE->>API : Subscribe to live events
API->>Health : Fetch current health/listeners
Health->>Jobs : Trigger periodic checks
Jobs-->>DB : Write/update health logs
API-->>SSE : Push live listener updates
SSE-->>Browser : Render real-time metrics
Browser->>API : Request historical analytics (date range, filters)
API->>Model : Query aggregated metrics
Model->>DB : Execute indexed queries
DB-->>Model : Return results
Model-->>API : Normalize via resources/DTOs
API-->>Browser : JSON payload for charts/tables
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [health_check_job.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [health_check_station_job.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [station_health_log_model.php](file://modules/Radio/Models/RadioStationHealthLog.php)

## Detailed Component Analysis

### Analytics Data Model and Schema
The analytics subsystem persists metrics in a dedicated table and exposes an Eloquent model for querying. The schema includes fields for timestamps, identifiers, and metric values suitable for aggregation by time windows and dimensions.

```mermaid
classDiagram
class RadioStationAnalytics {
+id
+station_id
+event_type
+timestamp
+metrics_json
+indexes_for_time_and_station
+aggregateByWindow(window, filters)
+exportToCSV(filters)
}
class RadioStationHealthLog {
+id
+station_id
+status
+latency_ms
+recorded_at
}
RadioStationAnalytics --> RadioStationHealthLog : "correlate with health"
```

**Diagram sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [station_health_log_model.php](file://modules/Radio/Models/RadioStationHealthLog.php)

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

### Partner Dashboard Controller and Routes
The partner dashboard controller centralizes analytics endpoints for historical and real-time data. It accepts query parameters for date ranges, grouping dimensions, and export formats. Routes are defined under the partner namespace.

```mermaid
flowchart TD
Start(["Request Received"]) --> Validate["Validate Date Range and Filters"]
Validate --> Mode{"Mode?"}
Mode --> |Historical| Aggregate["Aggregate Metrics by Window"]
Mode --> |Realtime| Live["Fetch Live Listeners"]
Aggregate --> Format["Format via Resource/DTO"]
Live --> Format
Format --> Respond["Return JSON Response"]
Respond --> End(["Done"])
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [partner.php](file://modules/Radio/Routes/partner.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [partner.php](file://modules/Radio/Routes/partner.php)

### Real-Time Listener Tracking via SSE
The SSE composable establishes a persistent connection to receive live updates. The UI subscribes to events and renders listener counts and status changes without polling.

```mermaid
sequenceDiagram
participant UI as "Analytics Page"
participant SSE as "useRadioSSE"
participant API as "Partner Dashboard Controller"
UI->>SSE : connect()
SSE->>API : GET /partner/analytics/stream
API-->>SSE : Event stream (listener count, status)
SSE-->>UI : onMessage(update)
UI-->>UI : Update charts and indicators
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)

### Audience Retention and Listening Duration Trends
Retention and duration metrics are derived from sessionized analytics records grouped by time windows. The controller aggregates these metrics and returns normalized structures for visualization.

```mermaid
flowchart TD
A["Start Aggregation"] --> B["Filter by Date Range"]
B --> C["Group by Hour/Day"]
C --> D["Compute Retention Rate"]
D --> E["Compute Avg Listening Duration"]
E --> F["Normalize via Resource/DTO"]
F --> G["Return Series for Charts"]
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)

### Peak Listening Time Identification
Peak times are identified by aggregating concurrent listeners across time windows and selecting the highest intervals. The controller supports grouping by hour-of-day and day-of-week.

```mermaid
flowchart TD
S["Start"] --> Q["Query Listener Counts by Time Window"]
Q --> T["Top-N Intervals"]
T --> V["Validate Thresholds"]
V --> R["Return Peaks"]
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)

### Exporting Reports to CSV/Excel
Export endpoints accept filters and return structured data suitable for CSV or Excel generation. The controller normalizes responses via resources and DTOs before writing files.

```mermaid
sequenceDiagram
participant Client as "Client"
participant API as "Partner Dashboard Controller"
participant Res as "SongHistoryResource"
participant DTO as "ListenersInfo DTO"
participant FS as "Filesystem"
Client->>API : POST /partner/analytics/export?format=csv
API->>Res : Transform rows
API->>DTO : Enrich with metadata
API->>FS : Write CSV/Excel file
FS-->>API : File path
API-->>Client : Download link
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)

### Integrating with Third-Party Analytics Platforms
Integration points include webhook-style exports and scheduled sync jobs. The controller can emit standardized payloads consumed by external systems.

```mermaid
sequenceDiagram
participant Scheduler as "Scheduler"
participant API as "Partner Dashboard Controller"
participant Ext as "External Analytics Platform"
Scheduler->>API : Trigger export job
API->>Ext : POST aggregated metrics
Ext-->>API : Acknowledgement
API-->>Scheduler : Job complete
```

[No diagram sources since this illustrates conceptual integration flows]

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)

### Data Privacy Compliance and Anonymization
Privacy-preserving practices include:
- Storing only necessary identifiers and aggregated metrics
- Hashing or pseudonymizing user/session IDs where applicable
- Avoiding storage of personally identifiable information (PII)
- Providing controls to purge or anonymize historical records

These practices should be enforced at ingestion and export stages.

[No section sources since this provides general guidance]

### Performance Optimization for Large Datasets
Recommendations:
- Use time-partitioned indexes on timestamp and station_id columns
- Pre-aggregate metrics into hourly/daily rollup tables
- Apply pagination and cursor-based queries for large exports
- Cache frequent aggregations with short TTLs
- Offload heavy exports to background jobs

**Section sources**
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

## Dependency Analysis
The analytics subsystem depends on:
- Database schema for persistence
- Partner dashboard controller for API surface
- Resources and DTOs for normalization
- SSE composable for real-time delivery
- Health service and jobs for operational telemetry

```mermaid
graph TB
Controller["Partner Dashboard Controller"] --> Model["Analytics Model"]
Controller --> Resource["SongHistoryResource"]
Controller --> DTO["ListenersInfo DTO"]
Controller --> SSE["SSE Composable"]
Controller --> Health["Health Service"]
Health --> Jobs["Health Check Jobs"]
Jobs --> HealthLog["Station Health Log Model"]
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [health_check_job.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [health_check_station_job.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [station_health_log_model.php](file://modules/Radio/Models/RadioStationHealthLog.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [health_check_job.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [health_check_station_job.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [station_health_log_model.php](file://modules/Radio/Models/RadioStationHealthLog.php)

## Performance Considerations
- Indexing strategy: Ensure composite indexes on (station_id, timestamp) and dimension keys used in filters
- Aggregation windows: Prefer hourly/daily rollups for long-range queries
- Streaming efficiency: Limit SSE payload size and debounce updates
- Export throughput: Use chunked writes and background processing for large datasets
- Caching: Cache frequently accessed summaries with appropriate invalidation

[No section sources since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Missing analytics data: Verify ingestion jobs and database connectivity
- Slow queries: Review indexes and query plans; add missing composite indexes
- SSE disconnects: Check network stability and server keep-alive settings
- Export failures: Validate memory limits and disk space; use background jobs
- Health log noise: Tune thresholds and sampling rates

Operational references:
- Monitoring controller and health service provide diagnostics
- Health check jobs write logs for correlation

**Section sources**
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [health_check_job.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [health_check_station_job.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [station_health_log_model.php](file://modules/Radio/Models/RadioStationHealthLog.php)

## Conclusion
The analytics and reporting system delivers comprehensive insights for partners through a combination of robust historical aggregation, real-time streaming, and export capabilities. By adhering to privacy best practices and optimizing for scale, the system ensures reliable, actionable analytics for station performance and audience engagement.

[No section sources since this section summarizes without analyzing specific files]

## Appendices

### Practical Examples

- Generating Custom Reports
  - Define date range and filters (e.g., country, device type)
  - Call the export endpoint with desired format (CSV/Excel)
  - Retrieve the generated file via download link

- Exporting Data to CSV/Excel
  - Use the export endpoint with format parameter
  - Ensure filters are applied to limit dataset size
  - Schedule recurring exports for periodic reporting

- Integrating with Third-Party Analytics Platforms
  - Configure outbound webhooks or scheduled sync jobs
  - Map internal metrics to platform-specific schemas
  - Implement retry and acknowledgment handling

[No section sources since this section provides general guidance]

### Configuration Notes
- Feature toggles and defaults for analytics collection and retention are managed via configuration.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)