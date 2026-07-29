# Automated Station Discovery

<cite>
**Referenced Files in This Document**
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [DiscoverRequest.php](file://modules/Radio/Http/Requests/Admin/DiscoverRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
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
This document explains the automated station discovery system that detects and validates streaming endpoints across multiple protocols (Icecast, Shoutcast, AzuraCast). It covers how endpoints are probed, metadata is extracted, and validation rules are applied. It also documents the background job processing for asynchronous discovery and validation operations, practical usage examples, configuration options, error handling, rate limiting, timeouts, and strategies for extending or customizing discovery behavior.

## Project Structure
The discovery feature is implemented within the Radio module and follows a layered architecture:
- HTTP controllers accept user requests and delegate to actions.
- Actions orchestrate discovery/validation using services and providers.
- Providers implement protocol-specific probing and metadata extraction.
- Jobs enqueue long-running tasks to avoid blocking request/response cycles.
- Configuration centralizes discovery parameters such as timeouts and concurrency.

```mermaid
graph TB
subgraph "HTTP Layer"
C["StationDiscoveryController"]
DR["DiscoverRequest"]
VR["ValidateRequest"]
end
subgraph "Application Layer"
DA["DiscoverStationAction"]
VA["ValidateStationAction"]
DS["DiscoveryService"]
PM["ProviderManager"]
end
subgraph "Providers"
IP["IcecastProvider"]
SP["ShoutcastProvider"]
AP["AzuraCastProvider"]
MP["ManualProvider"]
end
subgraph "Jobs"
DJ["DiscoverStationJob"]
VJ["ValidateStationJob"]
end
CFG["radio.php"]
C --> DA
C --> VA
DA --> DS
VA --> DS
DS --> PM
PM --> IP
PM --> SP
PM --> AP
PM --> MP
C --> DJ
C --> VJ
CFG -.-> DS
CFG -.-> PM
```

**Diagram sources**
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- DiscoverStationAction: Orchestrates endpoint discovery by normalizing input, selecting appropriate providers, probing endpoints, extracting metadata, and returning structured results.
- ValidateStationAction: Validates an endpoint’s reachability and metadata consistency according to configured rules.
- DiscoveryService: Central service coordinating provider selection, batching, retries, and result aggregation.
- ProviderManager: Registry and factory for protocol-specific providers.
- Protocol Providers: IcecastProvider, ShoutcastProvider, AzuraCastProvider, ManualProvider implement probing and metadata extraction per protocol.
- Background Jobs: DiscoverStationJob and ValidateStationJob execute discovery/validation asynchronously with configurable concurrency and retry policies.
- DTOs: DiscoveryResult encapsulates discovered endpoint information and metadata.

Key responsibilities:
- Endpoint normalization and strategy selection.
- Probing algorithms tailored to each streaming protocol.
- Metadata extraction and enrichment.
- Validation rule application and status reporting.
- Asynchronous execution via jobs with robust error handling.

**Section sources**
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)

## Architecture Overview
The discovery flow starts from the admin controller, which accepts validated requests and delegates to actions. Actions use DiscoveryService to coordinate provider-based probing. For heavy workloads, jobs are dispatched to run discovery/validation in the background. Providers encapsulate protocol-specific logic, while ProviderManager resolves the correct implementation based on URL patterns or explicit strategy hints.

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant Controller as "StationDiscoveryController"
participant Action as "DiscoverStationAction"
participant Service as "DiscoveryService"
participant Manager as "ProviderManager"
participant Provider as "Protocol Provider"
participant Job as "DiscoverStationJob"
Admin->>Controller : "POST /admin/stations/discover"
Controller->>Controller : "Validate request (DiscoverRequest)"
alt "Immediate discovery"
Controller->>Action : "execute(params)"
Action->>Service : "discover(params)"
Service->>Manager : "resolve(provider)"
Manager-->>Service : "Provider instance"
Service->>Provider : "probe(url)"
Provider-->>Service : "DiscoveryResult"
Service-->>Action : "Aggregated results"
Action-->>Controller : "Results"
Controller-->>Admin : "JSON response"
else "Background discovery"
Controller->>Job : "dispatch(params)"
Job->>Service : "discover(params)"
Service->>Manager : "resolve(provider)"
Manager-->>Service : "Provider instance"
Service->>Provider : "probe(url)"
Provider-->>Service : "DiscoveryResult"
Service-->>Job : "Results"
Job-->>Controller : "Dispatched"
Controller-->>Admin : "Accepted"
end
```

**Diagram sources**
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)

## Detailed Component Analysis

### DiscoverStationAction
Responsibilities:
- Accepts discovery parameters (URLs, filters, strategy hints).
- Normalizes inputs and selects providers via DiscoveryService.
- Executes probing and aggregates results into DiscoveryResult objects.
- Applies optional pre-validation checks before dispatching jobs.

Key behaviors:
- Strategy resolution based on URL patterns or explicit provider hints.
- Batching of endpoints when supported by providers.
- Error isolation per endpoint to prevent failures from aborting entire batches.

Validation rules:
- URL format and scheme validation.
- Optional domain allowlist/denylist checks.
- Timeout and retry policy adherence.

**Section sources**
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)

### ValidateStationAction
Responsibilities:
- Validates a single endpoint’s availability and metadata integrity.
- Applies health checks, latency thresholds, and content verification.
- Returns detailed validation outcomes including errors and warnings.

Key behaviors:
- Health probing with timeout and retry.
- Metadata presence and format checks.
- Status classification (healthy, degraded, invalid).

**Section sources**
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)

### DiscoveryService
Responsibilities:
- Coordinates provider selection and execution.
- Manages concurrency limits, timeouts, and retries.
- Aggregates results and handles exceptions gracefully.

Key behaviors:
- Provider resolution through ProviderManager.
- Configurable batch sizes and parallelism.
- Standardized error mapping and logging.

**Section sources**
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### ProviderManager
Responsibilities:
- Registers available providers.
- Resolves the correct provider for a given URL or strategy hint.
- Provides lifecycle management for provider instances.

Key behaviors:
- Pattern matching for protocol detection.
- Fallback mechanisms when specific providers fail to resolve.

**Section sources**
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

### Protocol Providers
- IcecastProvider: Probes Icecast mountpoints, extracts stream title, genre, listeners, and server info.
- ShoutcastProvider: Probes Shoutcast endpoints, retrieves current track and listener counts.
- AzuraCastProvider: Interacts with AzuraCast API endpoints to fetch station metadata and health.
- ManualProvider: Allows manual entry or overrides for cases where automatic probing is not applicable.

Common interface expectations:
- probe(url): returns DiscoveryResult or throws a typed exception.
- supports(url): determines if the provider can handle the URL.
- getMetadata(url): extracts standardized metadata fields.

**Section sources**
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

### Background Jobs
- DiscoverStationJob: Enqueues discovery tasks with configurable concurrency and retry policies. Suitable for large-scale scanning.
- ValidateStationJob: Performs validation of one or more endpoints asynchronously, updating statuses and logs.

Key behaviors:
- Rate limiting via queue worker settings.
- Timeout enforcement per job step.
- Idempotency and deduplication support.

**Section sources**
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)

### HTTP Entry Points and Requests
- StationDiscoveryController: Exposes endpoints for manual discovery and validation; validates requests using DiscoverRequest and ValidateRequest; dispatches jobs when needed.
- DiscoverRequest: Validates discovery parameters such as URLs, strategy hints, and options.
- ValidateRequest: Validates validation parameters such as target URLs and thresholds.

**Section sources**
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [DiscoverRequest.php](file://modules/Radio/Http/Requests/Admin/DiscoverRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)

### Configuration
- radio.php: Centralizes discovery-related settings including timeouts, concurrency limits, retry policies, and provider enablement flags.

Typical configuration keys:
- discovery.timeout: Global HTTP timeout for probing.
- discovery.concurrency: Maximum parallel probes per job.
- discovery.retry_attempts: Number of retries on transient failures.
- discovery.providers.enabled: List of enabled providers.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)

## Dependency Analysis
The following diagram shows key dependencies between components involved in discovery and validation.

```mermaid
classDiagram
class StationDiscoveryController {
+discover(request)
+validate(request)
}
class DiscoverStationAction {
+execute(params)
}
class ValidateStationAction {
+execute(params)
}
class DiscoveryService {
+discover(params)
+validate(params)
}
class ProviderManager {
+resolve(url)
}
class IcecastProvider
class ShoutcastProvider
class AzuraCastProvider
class ManualProvider
class DiscoverStationJob
class ValidateStationJob
class DiscoveryResult
StationDiscoveryController --> DiscoverStationAction : "delegates"
StationDiscoveryController --> ValidateStationAction : "delegates"
DiscoverStationAction --> DiscoveryService : "uses"
ValidateStationAction --> DiscoveryService : "uses"
DiscoveryService --> ProviderManager : "resolves"
ProviderManager --> IcecastProvider : "implements"
ProviderManager --> ShoutcastProvider : "implements"
ProviderManager --> AzuraCastProvider : "implements"
ProviderManager --> ManualProvider : "implements"
StationDiscoveryController --> DiscoverStationJob : "dispatches"
StationDiscoveryController --> ValidateStationJob : "dispatches"
DiscoveryService --> DiscoveryResult : "returns"
```

**Diagram sources**
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)

**Section sources**
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)

## Performance Considerations
- Concurrency control: Use discovery.concurrency to limit parallel probes and avoid overwhelming remote servers or local resources.
- Timeouts: Configure discovery.timeout to ensure fast failure on unresponsive endpoints.
- Retries: Set discovery.retry_attempts judiciously to balance reliability and throughput.
- Batch size: When providers support batching, prefer larger batches to reduce overhead.
- Queue workers: Tune queue worker concurrency to match expected load and resource capacity.
- Caching: If applicable, cache metadata responses to reduce repeated network calls.
- Backpressure: Implement throttling at the provider level for APIs with strict rate limits.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Endpoint unreachable: Check firewall rules, DNS resolution, and SSL certificates. Verify timeouts and retry settings.
- Invalid metadata: Ensure providers are correctly configured and compatible with the server version. Inspect provider logs for parsing errors.
- Slow discovery: Reduce concurrency, increase timeouts, or split scans into smaller batches.
- Rate limiting errors: Adjust retry backoff and throttle requests per provider.
- Job failures: Review queue worker logs, check memory/CPU constraints, and verify idempotency.

Operational tips:
- Enable detailed logging for discovery steps.
- Monitor queue backlog and job duration metrics.
- Use validation endpoints to confirm health before bulk discovery.

**Section sources**
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Conclusion
The automated station discovery system provides a robust, extensible framework for detecting and validating streaming endpoints across multiple protocols. By separating concerns into actions, services, providers, and jobs, it ensures maintainability, scalability, and resilience. Proper configuration of timeouts, concurrency, and retries is essential for performance and reliability. Extending the system with custom providers or strategies is straightforward through the established interfaces and registry.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Examples

- Trigger manual discovery via HTTP:
  - Endpoint: POST /admin/stations/discover
  - Request body: JSON with URLs, strategy hints, and options
  - Response: Immediate results or accepted job ID for background processing

- Trigger manual validation via HTTP:
  - Endpoint: POST /admin/stations/validate
  - Request body: JSON with target URL(s) and thresholds
  - Response: Validation outcome with status and details

- Configure discovery parameters:
  - Edit modules/Radio/Config/radio.php
  - Adjust discovery.timeout, discovery.concurrency, discovery.retry_attempts, and provider flags

- Handle different server responses:
  - Icecast: Mountpoint availability and metadata fields
  - Shoutcast: Stream info and listener count
  - AzuraCast: API-driven station data and health indicators
  - Manual: Override or supplement auto-detected values

- Implement custom discovery strategies:
  - Create a new provider class implementing the expected interface
  - Register the provider via ProviderManager or service provider
  - Add pattern matching or strategy hints to route URLs to your provider

[No sources needed since this section provides general guidance]