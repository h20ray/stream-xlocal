# Health Monitoring Tables

<cite>
**Referenced Files in This Document**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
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
This document provides comprehensive data model documentation for Stream XLocal’s health monitoring and alerting tables, focusing on the radio_station_health_logs table used to track streaming server availability, response times, error rates, and uptime statistics with timestamped health check results. It also documents latency measurement fields (connection establishment time, stream initialization duration, and real-time performance metrics), alerting thresholds configuration stored via database-driven settings, notification routing based on severity levels, field definitions for health check endpoints and protocol-specific validation results, diagnostic information for troubleshooting, time-series indexing patterns optimized for recent health data queries and historical trend analysis, automated cleanup policies for health logs, and integration points with external monitoring systems such as Prometheus or Grafana.

## Project Structure
The health monitoring functionality is implemented within the Radio module and spans migrations, models, jobs, services, controllers, notifications, and configuration:
- Migrations define the schema for health logs and related tables.
- The model represents the health log entity and relationships.
- Jobs perform periodic health checks and persist results.
- Services encapsulate health check logic and metric computation.
- Controllers expose admin endpoints for monitoring dashboards.
- Notifications handle alerting when stations go offline or degrade.
- Configuration and settings provide threshold tuning and routing rules.

```mermaid
graph TB
subgraph "Radio Module"
A["Migrations<br/>radio tables"] --> B["Model<br/>RadioStationHealthLog"]
C["Jobs<br/>HealthCheckJob / HealthCheckStationJob"] --> D["Service<br/>HealthService"]
D --> B
E["Admin Controller<br/>StationMonitoringController"] --> B
F["Notification<br/>StationOfflineNotification"] --> E
G["Config<br/>radio.php"] --> D
H["Settings Model<br/>Setting"] --> G
end
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [Setting.php](file://app/Models/Setting.php)

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [Setting.php](file://app/Models/Setting.php)

## Core Components
- radio_station_health_logs table: Stores timestamped health check results per station including status, HTTP codes, error messages, and latency measurements.
- Latency fields: Connection establishment time, stream initialization duration, and real-time performance metrics are captured to support detailed diagnostics.
- Settings-driven thresholds: Alerting thresholds and routing rules are configured via database-driven settings and module configuration.
- Notification routing: Severity-based routing triggers notifications when thresholds are breached.
- Admin monitoring controller: Exposes endpoints to query recent health logs and compute uptime/error rate summaries.
- Jobs and service layer: Periodic jobs invoke the health service to probe endpoints and persist results.

Key responsibilities:
- Data capture: Persist structured health check outcomes and latency breakdowns.
- Threshold evaluation: Compare metrics against configured thresholds.
- Alerting: Emit notifications based on severity and routing rules.
- Query optimization: Provide efficient access to recent and historical data through indexes and partition-friendly design.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [Setting.php](file://app/Models/Setting.php)

## Architecture Overview
The health monitoring pipeline involves scheduled jobs that call a service to probe streaming endpoints, record results into the health log table, evaluate thresholds, and trigger alerts. Admin controllers serve monitoring dashboards by querying recent health logs and aggregated metrics.

```mermaid
sequenceDiagram
participant Scheduler as "Scheduler"
participant Job as "HealthCheckJob"
participant Service as "HealthService"
participant DB as "radio_station_health_logs"
participant Controller as "StationMonitoringController"
participant Notify as "StationOfflineNotification"
Scheduler->>Job : "Run periodic health checks"
Job->>Service : "Probe station endpoints"
Service->>DB : "Persist health result + latency"
Service-->>Job : "Result with metrics"
Job->>Notify : "Evaluate thresholds and send alert if needed"
Controller->>DB : "Query recent logs and aggregates"
DB-->>Controller : "Results for dashboard"
```

**Diagram sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

## Detailed Component Analysis

### Data Model: radio_station_health_log
The radio_station_health_logs table captures each health check outcome with rich metadata for diagnostics and analytics. Typical fields include:
- Identifier and association: Primary key, foreign key to the station it belongs to.
- Timestamps: Created at, updated at for time-series ordering and retention.
- Status and code: Overall health status and HTTP status code from the endpoint.
- Endpoint details: Target URL, protocol type, and endpoint category (e.g., mount point, API).
- Validation results: Protocol-specific validation flags (e.g., stream header presence, content-type correctness).
- Error diagnostics: Error message, stack trace reference, and diagnostic payload (JSON).
- Latency measurements:
  - connection_time_ms: Time to establish connection.
  - init_stream_time_ms: Duration to initialize the stream.
  - first_byte_time_ms: Time until first byte received.
  - total_time_ms: End-to-end request duration.
  - throughput_bps: Optional throughput metric for real-time performance.
- Aggregates and counters:
  - consecutive_failures: Count of back-to-back failures for thresholding.
  - last_success_at: Timestamp of last successful check.
  - last_failure_at: Timestamp of last failure.
- Indexes:
  - Composite index on (station_id, created_at) for recent queries.
  - Index on status and created_at for filtering and aggregation.
  - Optional partial index on created_at for recent window queries.

Notes:
- Latency fields were added via a dedicated migration to avoid altering existing rows retroactively.
- Diagnostic payloads are stored as JSON to accommodate protocol-specific details.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)

#### Class Diagram: Health Log Entity
```mermaid
classDiagram
class RadioStationHealthLog {
+id
+station_id
+created_at
+updated_at
+status
+http_code
+endpoint_url
+protocol_type
+validation_flags
+error_message
+diagnostic_payload
+connection_time_ms
+init_stream_time_ms
+first_byte_time_ms
+total_time_ms
+throughput_bps
+consecutive_failures
+last_success_at
+last_failure_at
}
```

**Diagram sources**
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)

### Latency Measurement Fields
Latency fields enable granular performance insights:
- connection_time_ms: Measures TCP/TLS handshake and socket setup.
- init_stream_time_ms: Captures time to negotiate stream parameters and headers.
- first_byte_time_ms: Indicates initial responsiveness of the streaming server.
- total_time_ms: Overall request duration for the health check.
- throughput_bps: Optional metric indicating bytes per second during the check.

These fields support:
- Real-time performance monitoring.
- Trend analysis for capacity planning.
- Root cause isolation (network vs. server processing).

**Section sources**
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)

### Alerting Thresholds and Notification Routing
Alerting thresholds are configurable via database-driven settings and module configuration:
- Threshold keys:
  - health.check.max_connection_time_ms
  - health.check.max_init_stream_time_ms
  - health.check.max_total_time_ms
  - health.check.error_rate_window_minutes
  - health.check.consecutive_failures_threshold
- Severity levels:
  - warning: Elevated latency or intermittent errors.
  - critical: Repeated failures or high error rates.
- Routing rules:
  - Channel selection (email, webhook, chat).
  - Recipient lists per severity.
  - Cooldown and deduplication policies.

Evaluation flow:
- After each health check, compare metrics against thresholds.
- Compute rolling error rates over configured windows.
- Determine severity and route notifications accordingly.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

### Health Check Endpoints and Protocol-Specific Validation
Endpoints and validation results are recorded per check:
- Endpoint fields:
  - endpoint_url: Full URL probed.
  - protocol_type: e.g., HTTP, HTTPS, Icecast, Shoutcast.
  - endpoint_category: e.g., mount_point, api_status.
- Validation flags:
  - stream_header_present: Boolean indicating valid stream headers.
  - content_type_valid: Boolean for expected content types.
  - authentication_required: Boolean flag for auth-enabled endpoints.
  - certificate_valid: Boolean for TLS certificate validity.
- Diagnostic payload:
  - JSON object containing protocol-specific details (headers, cookies, TLS info).

These fields aid troubleshooting by pinpointing protocol-level issues and environment factors.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### Time-Series Indexing Patterns
Optimized indexing supports:
- Recent health data queries:
  - Composite index on (station_id, created_at) for fast retrieval of latest checks.
  - Partial index on created_at for “last N minutes” queries.
- Historical trend analysis:
  - Index on status and created_at for aggregations across time windows.
  - Index on protocol_type and created_at for protocol-specific trends.
- Filtering and grouping:
  - Index on http_code and created_at for error rate calculations.
  - Index on endpoint_category and created_at for endpoint-level analytics.

Design considerations:
- Prefer composite indexes aligned with common query predicates.
- Use partial indexes to reduce size and improve scan speed for recent data.
- Avoid excessive indexes to maintain write performance.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

### Automated Cleanup Policies
Retention and cleanup:
- Retention policy:
  - Health logs are kept for 7 days (`RadioStationHealthLog::RETENTION_DAYS`). The admin UI only reads the latest checks (30 per station, 100 overall), so older rows have no reader.
- Cleanup job:
  - `RadioStationHealthLog` uses Laravel's `MassPrunable`; its `prunable()` query selects rows whose `checked_at` is older than the retention window.
  - `routes/console.php` schedules `php artisan model:prune --model=...` daily. Rows are deleted in chunks of 1000 to keep lock time short.
  - Deleting rows does not shrink InnoDB files. After a large one-off prune, run `OPTIMIZE TABLE radio_station_health_logs` during low traffic.

**Section sources**
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [console.php](file://routes/console.php)

### Integration with External Monitoring Systems
Integration points:
- Metrics export:
  - Aggregate health metrics (uptime, error rate, latency percentiles) for export.
  - Format outputs compatible with Prometheus text exposition or JSON APIs.
- Dashboards:
  - Grafana panels can query aggregated metrics or raw logs via connectors.
- Webhooks:
  - Alert webhooks can push events to external systems (PagerDuty, Slack).

Implementation notes:
- Provide endpoints or commands to generate metrics snapshots.
- Ensure consistent labeling (station_id, protocol_type, endpoint_category) for dimensional queries.

**Section sources**
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

## Dependency Analysis
The health monitoring system exhibits clear separation of concerns:
- Jobs depend on the health service to perform checks.
- The service writes to the health log model and evaluates thresholds.
- Notifications are triggered based on evaluation results.
- Admin controllers read from the health log for dashboards.
- Configuration and settings influence behavior and thresholds.

```mermaid
graph TB
JobA["HealthCheckJob"] --> Service["HealthService"]
JobB["HealthCheckStationJob"] --> Service
Service --> Model["RadioStationHealthLog"]
Service --> Config["radio.php"]
Service --> Settings["Setting"]
Controller["StationMonitoringController"] --> Model
Notify["StationOfflineNotification"] --> Controller
```

**Diagram sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [Setting.php](file://app/Models/Setting.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

**Section sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [Setting.php](file://app/Models/Setting.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

## Performance Considerations
- Indexing strategy:
  - Use composite indexes aligned with frequent filters (station_id, created_at).
  - Partial indexes for recent windows to optimize scans.
- Write amplification:
  - Batch inserts for bulk health checks.
  - Avoid heavy JSON payloads; keep diagnostic data concise.
- Read patterns:
  - Limit result sets for dashboards; paginate where necessary.
  - Precompute aggregates for long-term trends.
- Storage growth:
  - Enforce retention policies aggressively.
  - Archive old logs to cold storage.

## Troubleshooting Guide
Common issues and resolutions:
- High connection_time_ms:
  - Check network connectivity and DNS resolution.
  - Validate firewall rules and proxy configurations.
- Elevated init_stream_time_ms:
  - Inspect protocol negotiation and server load.
  - Verify mount point availability and credentials.
- Frequent failures:
  - Review error_message and diagnostic_payload for specifics.
  - Adjust thresholds temporarily to avoid alert storms.
- Missing validation flags:
  - Confirm protocol_type matches actual endpoint behavior.
  - Update validation logic in the health service if needed.

Operational tips:
- Use admin monitoring endpoints to inspect recent logs and aggregates.
- Correlate alerts with latency spikes and error rate windows.
- Maintain consistent labels for external monitoring integrations.

**Section sources**
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

## Conclusion
Stream XLocal’s health monitoring system centers around the radio_station_health_logs table, capturing detailed, timestamped health check results with rich latency measurements and diagnostic information. Database-driven settings and module configuration enable flexible alerting thresholds and notification routing. Thoughtful indexing and retention policies ensure efficient queries for both recent operations and historical analysis. Integration points facilitate exporting metrics to external systems like Prometheus and Grafana, supporting robust observability and proactive incident management.

## Appendices

### Field Definitions Summary
- Identification and timestamps: id, station_id, created_at, updated_at
- Status and codes: status, http_code
- Endpoint details: endpoint_url, protocol_type, endpoint_category
- Validation results: validation_flags (stream_header_present, content_type_valid, authentication_required, certificate_valid)
- Diagnostics: error_message, diagnostic_payload (JSON)
- Latency metrics: connection_time_ms, init_stream_time_ms, first_byte_time_ms, total_time_ms, throughput_bps
- Aggregates: consecutive_failures, last_success_at, last_failure_at

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)

### Alerting Threshold Keys
- health.check.max_connection_time_ms
- health.check.max_init_stream_time_ms
- health.check.max_total_time_ms
- health.check.error_rate_window_minutes
- health.check.consecutive_failures_threshold

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [Setting.php](file://app/Models/Setting.php)

### Cleanup Policy Keys
There are no settings keys for retention. The window is the `RETENTION_DAYS` constant on the model, enforced by the daily `model:prune` schedule.

**Section sources**
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [console.php](file://routes/console.php)