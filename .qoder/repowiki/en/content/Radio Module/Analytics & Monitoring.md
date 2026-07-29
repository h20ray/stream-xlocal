# Analytics & Monitoring

<cite>
**Referenced Files in This Document**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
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
This document explains the analytics and monitoring system for radio stations, focusing on:
- HealthService for monitoring station availability, response times, and stream quality metrics
- RadioStationAnalytics model and data collection patterns for listener statistics, play counts, and performance metrics
- Background job system using HealthCheckJob and HealthCheckStationJob for periodic health checks and status updates
- Event-driven architecture with StationStatusChanged and StationHealthUpdated events and notification systems for offline alerts
- Practical guidance for implementing custom health checks, configuring thresholds, setting up alerting rules, and analyzing performance trends
- Data retention policies, aggregation strategies, and dashboard integration patterns for real-time monitoring

## Project Structure
The monitoring and analytics features are implemented within the Radio module:
- Services: HealthService orchestrates health checks and metric collection
- Jobs: HealthCheckJob and HealthCheckStationJob schedule and execute periodic checks
- Events: StationStatusChanged and StationHealthUpdated decouple processing from health outcomes
- Notifications: StationOfflineNotification sends alerts when stations go offline
- Models: RadioStationAnalytics persists analytics records; migrations define schema
- Admin UI: StationMonitoringController exposes endpoints for dashboards and admin views
- Configuration: radio.php defines thresholds and scheduling options

```mermaid
graph TB
subgraph "Radio Module"
HS["HealthService"]
HCJ["HealthCheckJob"]
HCSJ["HealthCheckStationJob"]
EVT1["StationStatusChanged"]
EVT2["StationHealthUpdated"]
NOTI["StationOfflineNotification"]
MODEL["RadioStationAnalytics"]
MIG1["Analytics Migration"]
MIG2["Health Logs Migration"]
CTRL["StationMonitoringController"]
CFG["radio.php"]
end
HCJ --> HS
HCSJ --> HS
HS --> EVT1
HS --> EVT2
EVT1 --> NOTI
HS --> MODEL
MODEL --> MIG1
HS --> MIG2
CTRL --> HS
CTRL --> MODEL
HS --> CFG
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- HealthService: Performs HTTP-based health probes against station endpoints, measures latency, evaluates stream quality signals (e.g., connectivity and metadata availability), and emits events to update system state. It also writes health logs and updates analytics snapshots.
- RadioStationAnalytics: Persists time-series-like metrics such as listener counts, play counts, uptime ratios, and average latency. Provides query helpers for aggregations used by dashboards.
- HealthCheckJob and HealthCheckStationJob: Queueable jobs that run periodically to probe all or specific stations, collect metrics, and persist results. They coordinate event emission and notifications.
- Events and Notifications: StationStatusChanged and StationHealthUpdated decouple side effects like sending offline alerts via StationOfflineNotification.
- Admin Controller: StationMonitoringController exposes endpoints for retrieving current health status, historical metrics, and triggering manual checks.
- Configuration: radio.php centralizes thresholds (latency, retry counts), scheduling intervals, and feature flags for analytics collection.

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Architecture Overview
The monitoring pipeline is event-driven and queue-backed:
- Scheduler triggers HealthCheckJob at configured intervals
- HealthCheckJob dispatches per-station checks via HealthCheckStationJob
- HealthService performs probes, computes metrics, and persists logs/analytics
- Events broadcast status changes and health updates
- Notifications send offline alerts based on status transitions
- Admin controller serves metrics for dashboards and real-time displays

```mermaid
sequenceDiagram
participant Sched as "Scheduler"
participant Job as "HealthCheckJob"
participant SJob as "HealthCheckStationJob"
participant Svc as "HealthService"
participant DB as "DB (Logs/Analytics)"
participant Ev as "Events"
participant Notif as "Notifications"
participant Ctrl as "Admin Controller"
Sched->>Job : "Run periodic check"
Job->>SJob : "Dispatch per-station jobs"
SJob->>Svc : "Probe station endpoints"
Svc->>DB : "Persist health logs and analytics"
Svc->>Ev : "Emit StationStatusChanged / StationHealthUpdated"
Ev->>Notif : "Trigger offline alerts if needed"
Ctrl->>Svc : "Fetch latest metrics/status"
Ctrl-->>Ctrl : "Render dashboard data"
```

**Diagram sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)

## Detailed Component Analysis

### HealthService
Responsibilities:
- Execute health probes against station endpoints
- Measure response latency and evaluate stream quality indicators
- Persist health logs and update analytics snapshots
- Emit events for status transitions and health updates
- Respect configuration thresholds for success/failure classification

Key behaviors:
- Uses configurable timeouts and retries
- Aggregates metrics into analytics records
- Emits both status change and detailed health update events
- Integrates with notification system through event listeners

```mermaid
classDiagram
class HealthService {
+probe(station) Result
+recordHealthLog(result) void
+updateAnalytics(result) void
+emitStatusChanged(event) void
+emitHealthUpdated(event) void
}
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### RadioStationAnalytics Model
Responsibilities:
- Store time-bucketed metrics for each station
- Provide helper methods for aggregations (e.g., averages, sums, rates)
- Support queries for uptime, latency percentiles, listener growth, and play counts

Data collection patterns:
- Append-only records per interval
- Incremental counters for plays and listeners
- Snapshot fields for last-known status and latency

```mermaid
classDiagram
class RadioStationAnalytics {
+stationId
+timestamp
+listeners
+playCount
+avgLatency
+uptimeRatio
+save() void
+aggregate(period) Collection
}
```

**Diagram sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

### Background Jobs: HealthCheckJob and HealthCheckStationJob
Responsibilities:
- HealthCheckJob: Orchestrates discovery of stations to check and dispatches per-station jobs
- HealthCheckStationJob: Executes a single station’s health check via HealthService, persists results, and triggers events

Scheduling:
- Console routes register periodic tasks that invoke these jobs
- Queue workers process jobs asynchronously

```mermaid
flowchart TD
Start(["Start"]) --> Discover["Discover stations to check"]
Discover --> ForEach{"For each station?"}
ForEach --> |Yes| Dispatch["Dispatch HealthCheckStationJob"]
ForEach --> |No| End(["End"])
Dispatch --> Probe["HealthService.probe()"]
Probe --> Persist["Persist logs and analytics"]
Persist --> Events["Emit events"]
Events --> End
```

**Diagram sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [console.php](file://routes/console.php)

**Section sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [console.php](file://routes/console.php)

### Event-Driven Architecture and Notifications
Responsibilities:
- StationStatusChanged: Signals transitions between online/offline states
- StationHealthUpdated: Carries detailed metrics (latency, quality indicators)
- StationOfflineNotification: Sends alerts when a station goes offline

Flow:
- HealthService emits events after probing
- Listeners react to events to perform side effects (logging, alerting)
- Notifications integrate with the application’s notification channel(s)

```mermaid
sequenceDiagram
participant Svc as "HealthService"
participant Ev1 as "StationStatusChanged"
participant Ev2 as "StationHealthUpdated"
participant Notif as "StationOfflineNotification"
Svc->>Ev1 : "Emit status change"
Svc->>Ev2 : "Emit health update"
Ev1->>Notif : "If offline, trigger notification"
```

**Diagram sources**
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

**Section sources**
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### Admin Monitoring Controller
Responsibilities:
- Expose endpoints for current station health status
- Serve aggregated metrics for dashboards
- Allow manual triggering of health checks

Integration:
- Reads from persisted logs and analytics tables
- Optionally streams recent events for real-time updates

**Section sources**
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)

## Dependency Analysis
- HealthService depends on configuration (thresholds, timeouts) and emits events
- Jobs depend on HealthService and queue infrastructure
- Events decouple side effects like notifications
- Analytics model depends on database schema defined by migrations
- Admin controller depends on services and models for read paths

```mermaid
graph LR
CFG["radio.php"] --> HS["HealthService"]
HCJ["HealthCheckJob"] --> HS
HCSJ["HealthCheckStationJob"] --> HS
HS --> EVT1["StationStatusChanged"]
HS --> EVT2["StationHealthUpdated"]
EVT1 --> NOTI["StationOfflineNotification"]
HS --> MODEL["RadioStationAnalytics"]
MODEL --> MIG1["Analytics Migration"]
HS --> MIG2["Health Logs Migration"]
CTRL["StationMonitoringController"] --> HS
CTRL --> MODEL
```

**Diagram sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)

## Performance Considerations
- Batch health checks: Prefer per-station jobs to avoid blocking the scheduler
- Configure appropriate timeouts and retries to balance accuracy and load
- Use queue workers with concurrency tuned to your environment
- Aggregate analytics at suitable intervals to reduce write pressure
- Index analytics and health logs by station and timestamp for efficient queries
- Avoid heavy computations in event listeners; offload to background jobs where possible

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Jobs not running: Verify queue workers are active and console routes are scheduled
- High latency alerts: Check network connectivity and endpoint responsiveness; adjust thresholds in configuration
- Missing analytics records: Ensure jobs complete successfully and persistence logic is invoked
- Duplicate notifications: Confirm event listeners handle idempotency and deduplication
- Dashboard lag: Optimize aggregation queries and consider caching hot metrics

Operational tips:
- Inspect job logs for failures and retry behavior
- Monitor event dispatch and notification delivery channels
- Validate migration state and table schemas for analytics and health logs

**Section sources**
- [console.php](file://routes/console.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)

## Conclusion
The monitoring and analytics system combines queue-backed health checks, event-driven notifications, and persistent analytics to provide reliable visibility into station health and performance. By leveraging configurable thresholds, robust event handling, and well-defined data models, operators can implement custom checks, set alerting rules, and build dashboards for real-time insights.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Implementing Custom Health Checks
- Extend HealthService with additional probe methods for custom endpoints or protocols
- Integrate new checks into HealthCheckStationJob to include them in periodic runs
- Emit relevant events to capture state changes and metrics
- Persist custom metrics via RadioStationAnalytics or dedicated log tables

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

### Configuring Monitoring Thresholds
- Adjust latency limits, retry counts, and timeout values in radio.php
- Tune scheduling intervals for HealthCheckJob based on operational needs
- Align notification sensitivity with business impact thresholds

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)

### Setting Up Alerting Rules
- Listen to StationStatusChanged to trigger alerts on offline transitions
- Use StationHealthUpdated to alert on degraded quality (high latency, low stream quality)
- Customize StationOfflineNotification content and channels as required

**Section sources**
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

### Analyzing Performance Trends
- Query RadioStationAnalytics for aggregates over time windows
- Compute uptime ratios, average latency, and listener growth trends
- Export metrics to external BI tools or visualization platforms

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

### Data Retention Policies
- Define retention periods for health logs and analytics records
- Implement periodic cleanup jobs to archive or purge old data
- Balance storage costs with analytical needs

**Section sources**
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)

### Aggregation Strategies
- Pre-aggregate metrics at hourly/daily buckets for faster dashboard loads
- Use windowed queries for rolling averages and percentiles
- Cache frequently accessed aggregates to reduce database load

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

### Dashboard Integration Patterns
- Use StationMonitoringController endpoints to fetch live status and recent metrics
- Stream events via server-sent events or WebSockets for real-time updates
- Implement client-side polling fallback for environments without streaming support

**Section sources**
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)