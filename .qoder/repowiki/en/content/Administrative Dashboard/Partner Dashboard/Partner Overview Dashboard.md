# Partner Overview Dashboard

<cite>
**Referenced Files in This Document**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [partner.json](file://resources/js/locales/en/partner.json)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [cache.php](file://config/cache.php)
- [queue.php](file://config/queue.php)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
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
The Partner Overview Dashboard provides station operators with a centralized view of their radio station’s performance and status. It consolidates key performance indicators (KPIs), recent activity, and quick access tools into a single interface to help partners monitor listener engagement, stream quality, uptime, and operational events. The dashboard is designed for clarity, responsiveness, and extensibility, enabling customization of widgets, configurable notifications, and integration with external monitoring systems.

## Project Structure
The dashboard spans both backend and frontend layers:
- Backend controller exposes partner-specific data endpoints and aggregates metrics from models and services.
- Frontend page renders the overview UI, integrates real-time updates, and localizes labels.
- Domain models represent stations, health logs, and analytics.
- Services encapsulate health checks and metadata retrieval logic.
- Jobs perform periodic background tasks such as health checks.
- Configuration files define caching, queue behavior, and module settings.

```mermaid
graph TB
subgraph "Frontend"
P["Partner Overview Page<br/>Overview.vue"]
L["Localization<br/>partner.json"]
NP["Now Playing Composable<br/>useNowPlaying.ts"]
SSE["SSE Composable<br/>useRadioSSE.ts"]
end
subgraph "Backend"
C["PartnerDashboardController<br/>PartnerDashboardController.php"]
M1["RadioStation Model<br/>RadioStation.php"]
M2["Health Log Model<br/>RadioStationHealthLog.php"]
M3["Analytics Model<br/>RadioStationAnalytics.php"]
S1["Health Service<br/>HealthService.php"]
S2["Metadata Service<br/>MetadataService.php"]
J1["Health Check Job<br/>HealthCheckJob.php"]
end
subgraph "Config"
CFG1["Cache Config<br/>config/cache.php"]
CFG2["Queue Config<br/>config/queue.php"]
CFG3["Radio Module Config<br/>modules/Radio/Config/radio.php"]
end
P --> C
P --> L
P --> NP
P --> SSE
C --> M1
C --> M2
C --> M3
C --> S1
C --> S2
C --> J1
C --> CFG1
C --> CFG2
C --> CFG3
```

**Diagram sources**
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [partner.json](file://resources/js/locales/en/partner.json)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [cache.php](file://config/cache.php)
- [queue.php](file://config/queue.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [partner.json](file://resources/js/locales/en/partner.json)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [cache.php](file://config/cache.php)
- [queue.php](file://config/queue.php)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Core Components
- KPI Display
  - Listener counts: aggregated from analytics or provider responses.
  - Stream quality metrics: derived from latency, bitrate, and error rates.
  - Uptime statistics: computed from health logs over time windows.
- Recent Activity Feed
  - Station events: creation, updates, deletions.
  - Metadata updates: track changes and profile refreshes.
  - System notifications: offline alerts and maintenance notices.
- Quick Access Tools
  - Health check trigger and status summary.
  - Metadata update actions.
  - Analytics summaries and drill-down links.

These components are rendered by the overview page and populated via the partner dashboard controller, which coordinates models, services, and jobs.

**Section sources**
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

## Architecture Overview
The dashboard follows a modular architecture:
- The frontend page requests data from the partner controller and subscribes to real-time updates where applicable.
- The controller aggregates data from domain models and services, applying caching and queue-based processing for heavy operations.
- Background jobs periodically perform health checks and persist results for analytics and uptime calculations.
- Configuration controls cache backends, queue workers, and module-level behaviors.

```mermaid
sequenceDiagram
participant FE as "Overview.vue"
participant API as "PartnerDashboardController"
participant MS as "MetadataService"
participant HS as "HealthService"
participant DB as "Models (Station, HealthLog, Analytics)"
participant Q as "Queue Worker"
participant JOB as "HealthCheckJob"
FE->>API : "GET /partner/dashboard"
API->>DB : "Load station, recent logs, analytics"
API->>MS : "Fetch latest metadata"
MS-->>API : "Metadata snapshot"
API-->>FE : "Dashboard payload"
Note over FE,Q : Real-time updates
FE->>API : "Subscribe via SSE"
Q->>JOB : "Dispatch health check"
JOB->>HS : "Run health checks"
HS-->>JOB : "Results"
JOB->>DB : "Persist health log"
API->>DB : "Publish event"
API-->>FE : "Streamed update"
```

**Diagram sources**
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

## Detailed Component Analysis

### KPI Display
- Listener Counts
  - Source: analytics model and/or provider snapshots.
  - Aggregation: current listeners, rolling averages, peak counts.
  - Presentation: numeric cards with trend indicators.
- Stream Quality Metrics
  - Source: health service outputs and health logs.
  - Metrics: latency, bitrate stability, error rate, rebuffering frequency.
  - Presentation: gauges and sparklines.
- Uptime Statistics
  - Source: health logs over configured intervals.
  - Calculation: percentage of successful checks within time windows.
  - Presentation: uptime bars and alert thresholds.

Implementation notes:
- Controller orchestrates data collection and applies caching strategies.
- Models provide structured data for queries and aggregations.
- Services abstract provider interactions and computations.

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### Recent Activity Feed
- Events
  - Station lifecycle events: created, updated, deleted.
  - Metadata updates: track changes, profile refreshes.
  - System notifications: offline alerts, maintenance notices.
- Data Sources
  - Audit logs and health logs.
  - Provider events surfaced through services.
- Rendering
  - Time-sorted list with contextual actions.
  - Localized labels and icons.

```mermaid
flowchart TD
Start(["Activity Feed Load"]) --> FetchLogs["Fetch recent logs and events"]
FetchLogs --> Classify{"Classify Event Type"}
Classify --> |Station| RenderStation["Render station event"]
Classify --> |Metadata| RenderMeta["Render metadata update"]
Classify --> |System| RenderSys["Render system notification"]
RenderStation --> Merge["Merge into timeline"]
RenderMeta --> Merge
RenderSys --> Merge
Merge --> End(["Display feed"])
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)

### Quick Access Tools
- Health Check
  - Trigger manual health checks via controller action.
  - View immediate status and historical trends.
- Update Metadata
  - Refresh metadata using metadata service.
  - Persist changes and notify subscribers.
- Analytics Summary
  - Provide summarized metrics and links to detailed views.

```mermaid
sequenceDiagram
participant User as "Operator"
participant UI as "Overview.vue"
participant API as "PartnerDashboardController"
participant HS as "HealthService"
participant MS as "MetadataService"
participant DB as "Models"
User->>UI : "Click 'Check Health'"
UI->>API : "POST /partner/dashboard/health-check"
API->>HS : "Run health checks"
HS-->>API : "Results"
API->>DB : "Persist health log"
API-->>UI : "Status response"
User->>UI : "Click 'Update Metadata'"
UI->>API : "POST /partner/dashboard/metadata-refresh"
API->>MS : "Refresh metadata"
MS-->>API : "Updated metadata"
API->>DB : "Save metadata snapshot"
API-->>UI : "Success response"
```

**Diagram sources**
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)

**Section sources**
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)

### Customizing Dashboard Widgets
- Widget Composition
  - Add/remove widgets via configuration or user preferences.
  - Bind widget data to controller endpoints and composable hooks.
- Localization
  - Use localized strings for labels and tooltips.
- Theming and Layout
  - Responsive grid layout adapts to screen sizes.
  - Theme tokens applied consistently across widgets.

Practical examples:
- Configure widget visibility per role or preference.
- Swap metric sources by changing service bindings.
- Extend localization entries for new widget labels.

**Section sources**
- [Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [partner.json](file://resources/js/locales/en/partner.json)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)

### Configuring Notification Preferences
- Channels
  - In-app notifications, email, and webhooks.
- Triggers
  - Offline detection, high latency, metadata failures.
- Scope
  - Per-station or global operator preferences.

Configuration approach:
- Store preferences in settings or user profiles.
- Dispatch notifications based on health events and service outcomes.

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [partner.json](file://resources/js/locales/en/partner.json)

### Integrating External Monitoring Tools
- Webhook Endpoints
  - Expose endpoints for health and status events.
- Export Formats
  - JSON payloads compatible with common monitoring platforms.
- Authentication
  - Token-based or signed requests for secure integrations.

Integration steps:
- Register webhook URLs in preferences.
- Emit events when health checks fail or recover.
- Validate incoming requests and handle retries.

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)

## Dependency Analysis
The dashboard depends on models, services, jobs, and configuration modules. Coupling is minimized through service abstractions and clear interfaces.

```mermaid
classDiagram
class PartnerDashboardController {
+getDashboard()
+triggerHealthCheck()
+refreshMetadata()
}
class RadioStation {
+id
+name
+status
}
class RadioStationHealthLog {
+id
+station_id
+timestamp
+latency
+success
}
class RadioStationAnalytics {
+id
+station_id
+listeners
+peak
+avg_bitrate
}
class HealthService {
+check(station)
+aggregate()
}
class MetadataService {
+fetch(station)
+persist(snapshot)
}
class HealthCheckJob {
+handle()
}
PartnerDashboardController --> RadioStation : "reads"
PartnerDashboardController --> RadioStationHealthLog : "writes"
PartnerDashboardController --> RadioStationAnalytics : "reads"
PartnerDashboardController --> HealthService : "uses"
PartnerDashboardController --> MetadataService : "uses"
HealthCheckJob --> HealthService : "invokes"
HealthCheckJob --> RadioStationHealthLog : "persists"
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)

## Performance Considerations
- Data Refresh Intervals
  - Configure polling intervals for KPIs and activity feed.
  - Use server-side scheduling for periodic health checks.
- Caching Strategies
  - Cache aggregated metrics and metadata snapshots.
  - Apply short TTLs for real-time-sensitive data.
- Queue Optimization
  - Ensure queue workers are running for health checks and background tasks.
  - Monitor job throughput and retry policies.
- Mobile Responsiveness
  - Adaptive layouts and touch-friendly controls.
  - Minimize payload size for mobile clients.

Configuration references:
- Cache backend selection and defaults.
- Queue driver and worker settings.
- Module-level radio configuration for behavior tuning.

**Section sources**
- [cache.php](file://config/cache.php)
- [queue.php](file://config/queue.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)

## Troubleshooting Guide
- Health Checks Not Running
  - Verify queue workers are active and jobs are dispatched.
  - Inspect health service logs and error handling paths.
- Stale Metrics
  - Check cache TTL and invalidation triggers.
  - Confirm controller endpoints return fresh data.
- Real-Time Updates Failing
  - Validate SSE subscription setup and network connectivity.
  - Review composable hooks for connection errors and retries.
- Localization Issues
  - Ensure locale keys exist and are loaded correctly.
  - Clear compiled assets if translations do not appear.

**Section sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [partner.json](file://resources/js/locales/en/partner.json)

## Conclusion
The Partner Overview Dashboard centralizes critical station insights, enabling operators to monitor performance, respond to issues quickly, and customize their workspace. By leveraging robust services, efficient caching, and real-time updates, the dashboard delivers actionable information while maintaining performance and usability across devices.

## Appendices

### Practical Examples
- Customize Widgets
  - Toggle widget visibility in preferences.
  - Bind new metrics by extending controller endpoints and updating the page.
- Configure Notifications
  - Set up channels and triggers for offline and quality alerts.
  - Test with simulated health failures.
- Integrate External Monitoring
  - Register webhook endpoints and validate payloads.
  - Implement retry and idempotency for reliability.

[No sources needed since this section provides general guidance]