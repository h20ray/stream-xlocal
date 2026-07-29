# Health Monitoring Dashboard

<cite>
**Referenced Files in This Document**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [radio.php](file://modules/Radio/Config/radio.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [console.php](file://routes/console.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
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
This document explains the radio station health monitoring dashboard, focusing on real-time station status tracking, connectivity checks, performance metrics collection, job scheduling, retry mechanisms, failure notifications, and the monitoring interface. It also covers alerting configuration, threshold settings, notification channels, practical setup examples, troubleshooting connectivity issues, optimizing health check performance, and managing data retention policies.

## Project Structure
The health monitoring feature is implemented within the Radio module and spans jobs, services, models, controllers, views, migrations, and notifications:

- Jobs: background tasks that perform health checks per station or across all stations
- Services: encapsulates health check logic and metrics aggregation
- Models: persist station state, health logs, and analytics
- Controllers: expose admin endpoints for monitoring data
- Views: render the monitoring dashboard with availability, response times, and trends
- Migrations: define storage schema for health logs and analytics
- Notifications: send alerts when stations go offline or degrade
- Configuration: defines thresholds, intervals, and provider-specific options

```mermaid
graph TB
subgraph "Scheduling"
Console["Console Scheduler"]
end
subgraph "Jobs"
HJ["HealthCheckJob"]
HSJ["HealthCheckStationJob"]
end
subgraph "Services"
HSvc["HealthService"]
end
subgraph "Models"
Station["RadioStation"]
HLog["RadioStationHealthLog"]
Analytics["RadioStationAnalytics"]
end
subgraph "Admin API"
Ctl["StationMonitoringController"]
end
subgraph "UI"
View["Monitoring.vue"]
end
subgraph "Notifications"
Notif["StationOfflineNotification"]
end
Console --> HJ
HJ --> HSJ
HSJ --> HSvc
HSvc --> Station
HSvc --> HLog
HSvc --> Analytics
Ctl --> Station
Ctl --> HLog
Ctl --> Analytics
View --> Ctl
HSvc --> Notif
```

**Diagram sources**
- [console.php](file://routes/console.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

**Section sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [console.php](file://routes/console.php)

## Core Components
- HealthCheckJob: orchestrates periodic health checks across stations and dispatches per-station jobs
- HealthCheckStationJob: performs a single station’s connectivity and metadata checks
- HealthService: implements the core health check logic, metrics computation, and side effects (logging, analytics, notifications)
- RadioStation model: represents each station and its current status fields used by health checks
- RadioStationHealthLog: stores detailed health check results including latency and outcome
- RadioStationAnalytics: aggregates time-series metrics for dashboards and trend analysis
- StationMonitoringController: exposes endpoints to fetch live and historical monitoring data
- Monitoring.vue: renders the monitoring dashboard with availability, response times, stream quality indicators, and trends
- StationOfflineNotification: sends alerts when a station goes offline or degrades beyond configured thresholds
- radio.php config: centralizes thresholds, intervals, timeouts, and provider-specific options

Key responsibilities:
- Scheduling: console commands trigger HealthCheckJob at configured intervals
- Connectivity checks: HTTP probes to stream endpoints and API endpoints
- Performance metrics: latency, success rate, error rates, listener counts where available
- Retries: per-station job retries with backoff on transient failures
- Notifications: alerting via configured channels when thresholds are breached
- Persistence: logging and analytics tables store history for dashboards and reporting

**Section sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Architecture Overview
The system follows a scheduler-driven pipeline:

- The console scheduler runs HealthCheckJob periodically
- HealthCheckJob dispatches HealthCheckStationJob for each station
- HealthCheckStationJob calls HealthService to perform checks
- HealthService updates station status, writes health logs, computes analytics, and triggers notifications if needed
- The monitoring controller serves data to the Vue-based dashboard

```mermaid
sequenceDiagram
participant Sched as "Scheduler"
participant JobAll as "HealthCheckJob"
participant JobOne as "HealthCheckStationJob"
participant Svc as "HealthService"
participant DB as "Models (Station/Logs/Analytics)"
participant Ctrl as "StationMonitoringController"
participant UI as "Monitoring.vue"
participant Notif as "StationOfflineNotification"
Sched->>JobAll : "Run scheduled task"
JobAll->>JobOne : "Dispatch per-station jobs"
JobOne->>Svc : "Perform health checks"
Svc->>DB : "Update station status<br/>Write health log<br/>Persist analytics"
alt "Threshold breach"
Svc->>Notif : "Send offline/degradation alert"
end
UI->>Ctrl : "Fetch monitoring data"
Ctrl-->>UI : "Return aggregated metrics"
```

**Diagram sources**
- [console.php](file://routes/console.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

## Detailed Component Analysis

### Health Check Job Scheduling System
- Console command registration schedules periodic execution of the global health check job
- The global job iterates over active stations and dispatches per-station jobs
- Per-station jobs run concurrently based on queue workers and concurrency settings

```mermaid
flowchart TD
Start(["Scheduler tick"]) --> LoadStations["Load active stations"]
LoadStations --> ForEach{"For each station"}
ForEach --> |Yes| Dispatch["Dispatch HealthCheckStationJob"]
ForEach --> |No| End(["Done"])
Dispatch --> End
```

**Diagram sources**
- [console.php](file://routes/console.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)

**Section sources**
- [console.php](file://routes/console.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)

### Automatic Retry Mechanisms
- Per-station jobs implement retry with exponential backoff for transient errors
- Retries are bounded by maximum attempts and delay parameters
- Failed attempts are logged and may trigger degradation alerts depending on thresholds

```mermaid
flowchart TD
Enter(["Start HealthCheckStationJob"]) --> TryCheck["Attempt health check"]
TryCheck --> Success{"Success?"}
Success --> |Yes| Persist["Persist result and analytics"]
Success --> |No| RetryCount{"Retry count < max?"}
RetryCount --> |Yes| Backoff["Backoff delay"]
Backoff --> TryCheck
RetryCount --> |No| Fail["Mark failed and notify if needed"]
Persist --> Exit(["Exit"])
Fail --> Exit
```

**Diagram sources**
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

**Section sources**
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### Health Service Logic and Metrics Collection
- Performs connectivity checks against configured endpoints
- Measures latency and records outcomes
- Updates station status flags and emits events for downstream consumers
- Writes detailed logs and aggregates analytics for trend analysis
- Triggers notifications when thresholds are exceeded

```mermaid
classDiagram
class HealthService {
+check(stationId) Result
+computeMetrics(logEntry) Metrics
+updateStatus(station, result) void
+persistLog(result) void
+persistAnalytics(metrics) void
+notifyIfBreached(station, result) void
}
class RadioStation {
+id
+status
+lastCheckedAt
}
class RadioStationHealthLog {
+stationId
+latencyMs
+success
+error
+checkedAt
}
class RadioStationAnalytics {
+stationId
+period
+avgLatency
+successRate
+errorRate
}
HealthService --> RadioStation : "reads/writes"
HealthService --> RadioStationHealthLog : "writes"
HealthService --> RadioStationAnalytics : "writes"
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

### Monitoring Interface
- The Monitoring page displays:
  - Station availability (online/offline/degraded)
  - Response times and latency trends
  - Stream quality indicators derived from health metrics
  - Historical performance charts using persisted analytics
- Data is fetched via the monitoring controller endpoints and rendered in real-time or near-real-time

```mermaid
sequenceDiagram
participant UI as "Monitoring.vue"
participant Ctrl as "StationMonitoringController"
participant DB as "Models"
UI->>Ctrl : "GET /admin/radio/monitoring"
Ctrl->>DB : "Query latest health logs and analytics"
DB-->>Ctrl : "Aggregated metrics"
Ctrl-->>UI : "JSON payload"
UI->>UI : "Render availability, latency, trends"
```

**Diagram sources**
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

**Section sources**
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)

### Alerting Configurations and Notification Channels
- Thresholds for downtime and degradation are configurable via module settings
- When thresholds are breached, StationOfflineNotification is dispatched
- Notification channels can be configured through application mail and other channel integrations

```mermaid
flowchart TD
Check["Health check result"] --> Breach{"Exceeds thresholds?"}
Breach --> |Yes| Notify["Dispatch StationOfflineNotification"]
Breach --> |No| Continue["Continue normal operation"]
Notify --> Channels["Send via configured channels"]
Continue --> End(["End"])
Channels --> End
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Practical Examples
- Setting up custom health checks:
  - Extend or wrap HealthService to add additional endpoint probes or protocol-specific validations
  - Use per-station job parameters to customize timeouts and retry behavior
- Configuring monitoring intervals:
  - Adjust scheduler frequency in console routes and queue worker concurrency
  - Tune per-station job delays and backoff parameters
- Interpreting health metrics:
  - Latency: average response time per period
  - Success rate: percentage of successful checks
  - Error rate: percentage of failed checks
  - Status: online, degraded, offline based on thresholds

[No sources needed since this section provides general guidance]

## Dependency Analysis
The following diagram shows key dependencies among components involved in health monitoring:

```mermaid
graph LR
Console["routes/console.php"] --> HJ["HealthCheckJob"]
HJ --> HSJ["HealthCheckStationJob"]
HSJ --> HSvc["HealthService"]
HSvc --> Station["RadioStation"]
HSvc --> HLog["RadioStationHealthLog"]
HSvc --> Analytics["RadioStationAnalytics"]
HSvc --> Notif["StationOfflineNotification"]
Ctrl["StationMonitoringController"] --> Station
Ctrl --> HLog
Ctrl --> Analytics
UI["Monitoring.vue"] --> Ctrl
```

**Diagram sources**
- [console.php](file://routes/console.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

**Section sources**
- [console.php](file://routes/console.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

## Performance Considerations
- Queue concurrency: increase workers to parallelize per-station checks while avoiding overload
- Timeouts and retries: tune timeouts and backoff to balance responsiveness and resilience
- Batching: consider batching analytics writes to reduce database pressure
- Indexing: ensure indexes on foreign keys and timestamps for efficient queries
- Caching: cache frequently accessed station statuses for short periods to reduce load
- Data retention: implement cleanup jobs to archive or purge old logs and analytics

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Connectivity failures:
  - Verify network reachability and DNS resolution for stream endpoints
  - Check firewall rules and proxy configurations
  - Inspect health logs for specific error messages and latency spikes
- High latency:
  - Investigate upstream server load and bandwidth constraints
  - Reduce concurrent checks or adjust timeouts
- Missing notifications:
  - Validate notification channel configuration and credentials
  - Confirm threshold settings and event emission paths
- Dashboard not updating:
  - Ensure monitoring controller endpoints return data
  - Check browser console for network errors and CORS issues
- Data retention overflow:
  - Implement cleanup jobs to prune old health logs and analytics
  - Archive historical data to long-term storage if needed

**Section sources**
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

## Conclusion
The health monitoring dashboard integrates scheduling, robust job processing, comprehensive metrics collection, and alerting to provide reliable visibility into radio station health. By tuning scheduling, retries, thresholds, and data retention, operators can maintain high availability and quickly respond to incidents.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Database Schema Highlights
- Health logs include latency measurements and timestamps for detailed diagnostics
- Analytics table supports time-series aggregation for trend analysis

```mermaid
erDiagram
RADIO_STATION_HEALTH_LOG {
int id PK
int station_id FK
float latency_ms
boolean success
text error
datetime checked_at
}
RADIO_STATION_ANALYTICS {
int id PK
int station_id FK
string period
float avg_latency
float success_rate
float error_rate
datetime created_at
}
RADIO_STATIONS {
int id PK
string name
string url
enum status
datetime last_checked_at
}
RADIO_STATION_HEALTH_LOG ||--o{ RADIO_STATIONS : "belongs_to"
RADIO_STATION_ANALYTICS ||--o{ RADIO_STATIONS : "belongs_to"
```

**Diagram sources**
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

**Section sources**
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)