# Event-Driven Architecture

<cite>
**Referenced Files in This Document**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [queue.php](file://config/queue.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)
- [app.php](file://bootstrap/app.php)
- [providers.php](file://bootstrap/providers.php)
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
This document explains Stream XLocal’s event-driven architecture built on Laravel events and jobs. It focuses on how decoupled communication is achieved between components through event publishing and subscription patterns, the end-to-end lifecycle from dispatch to listener execution, and integration with job queues for background processing. Practical guidance is provided for creating custom events, implementing listeners, handling asynchronous jobs, persisting event-related data, naming conventions, payload design, error handling, and monitoring performance.

## Project Structure
The event-driven features are primarily implemented within the Radio module:
- Events live under modules/Radio/Events
- Jobs live under modules/Radio/Jobs
- Queue configuration resides in config/queue.php
- The jobs table migration exists in database/migrations
- Bootstrap files initialize the application and providers

```mermaid
graph TB
subgraph "Radio Module"
E1["Events<br/>StationCreated, StationUpdated, ..."]
J1["Jobs<br/>DiscoverStationJob, HealthCheckJob, ..."]
P1["Provider<br/>RadioServiceProvider"]
end
subgraph "Laravel Core"
QCfg["Queue Config<br/>config/queue.php"]
App["Application Bootstrap<br/>bootstrap/app.php"]
ProvBoot["Providers Boot<br/>bootstrap/providers.php"]
end
subgraph "Persistence"
JobsTbl["jobs table<br/>migration"]
end
E1 --> P1
J1 --> P1
P1 --> QCfg
App --> ProvBoot
ProvBoot --> P1
QCfg --> JobsTbl
```

**Diagram sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [queue.php](file://config/queue.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)
- [app.php](file://bootstrap/app.php)
- [providers.php](file://bootstrap/providers.php)

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [queue.php](file://config/queue.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)
- [app.php](file://bootstrap/app.php)
- [providers.php](file://bootstrap/providers.php)

## Core Components
- Events: Domain-specific occurrences such as station creation, updates, deletion, status changes, health updates, metadata updates, track changes, and listener count updates.
- Jobs: Long-running or I/O-bound tasks like discovery, metadata fetching, validation, and health checks.
- Provider: Registers event-listener mappings and may configure queue behavior.
- Queue Configuration: Defines driver, connection, and retry/backoff policies.
- Jobs Table: Persists queued jobs when using a database-backed queue.

Key responsibilities:
- Events encapsulate state changes and carry payloads.
- Listeners react to events synchronously or by dispatching jobs asynchronously.
- Jobs perform heavy work off the request path and can be retried.
- Provider wires events to listeners and ensures bootstrapping order.

**Section sources**
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [queue.php](file://config/queue.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)

## Architecture Overview
The system uses an event-driven pattern where controllers or services publish domain events. Listeners subscribe to these events and either handle logic directly or dispatch background jobs. Jobs are persisted to the configured queue backend (e.g., database) and processed by workers.

```mermaid
sequenceDiagram
participant C as "Controller/Service"
participant EV as "Event Dispatcher"
participant L as "Listener(s)"
participant Q as "Queue Driver"
participant W as "Worker Process"
participant DB as "Database"
C->>EV : "Dispatch Event"
EV-->>L : "Invoke Synchronous Listener(s)"
L->>Q : "Dispatch Job (async)"
Q->>DB : "Persist Job Record"
W->>Q : "Fetch Next Job"
Q-->>W : "Return Job Payload"
W->>W : "Execute Job Logic"
W->>DB : "Mark Completed/Failed"
```

**Diagram sources**
- [queue.php](file://config/queue.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)

## Detailed Component Analysis

### Event Lifecycle: Dispatch to Execution
- Dispatch: A component raises an event carrying a structured payload.
- Routing: The dispatcher routes the event to registered listeners.
- Synchronous Handling: Listeners execute immediately; they may perform lightweight side effects.
- Asynchronous Offloading: For heavy work, listeners dispatch jobs to the queue.
- Persistence: Jobs are stored in the queue backend (e.g., database).
- Processing: Workers pull jobs, execute them, and update job status.

```mermaid
flowchart TD
Start(["Event Dispatched"]) --> Route["Route to Registered Listeners"]
Route --> Sync{"Synchronous Work?"}
Sync --> |Yes| HandleSync["Execute Listener Logic"]
Sync --> |No| Enqueue["Dispatch Job to Queue"]
Enqueue --> Persist["Persist Job in Queue Backend"]
Persist --> Worker["Worker Picks Up Job"]
Worker --> Execute["Execute Job"]
Execute --> Complete["Update Job Status"]
HandleSync --> End(["Done"])
Complete --> End
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

### Event Catalog and Naming Conventions
- Use past-tense names that describe a completed domain action (e.g., StationCreated, StationUpdated, StationDeleted, StationStatusChanged, StationHealthUpdated, MetadataUpdated, TrackChanged, ListenersUpdated).
- Keep event names scoped to the domain boundary (Radio module).
- Avoid implementation details in event names; focus on what happened.

Practical tips:
- Group related events by feature/module.
- Prefer small, focused events over large monolithic ones.
- Ensure each event has a single responsibility.

**Section sources**
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

### Payload Design Patterns
- Keep payloads immutable and serializable if passed to jobs.
- Include only necessary identifiers and minimal context to reduce serialization overhead.
- Prefer value objects or DTOs for complex structures.
- Separate read-only snapshots from mutable entities when passing across boundaries.

Guidelines:
- Use explicit fields instead of entire models when possible.
- Normalize timestamps and IDs to consistent formats.
- Validate payloads at the boundary (event constructor or listener/job).

[No sources needed since this section provides general guidance]

### Creating Custom Events
- Define a new class under modules/Radio/Events with a descriptive name.
- Attach required payload via constructor parameters.
- Optionally implement ShouldBroadcast or other contracts if cross-process messaging is needed.
- Register listeners in the provider or use auto-discovery if configured.

Example references:
- See existing events for structure and conventions.

**Section sources**
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

### Implementing Listeners
- Create a listener class under the appropriate namespace.
- Subscribe to one or more events.
- Perform synchronous operations for fast, non-blocking tasks.
- Dispatch jobs for long-running or external I/O operations.
- Centralize registration in the module provider.

References:
- Check the module provider for event-listener mapping patterns.

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

### Asynchronous Job Processing
- Identify heavy operations suitable for background processing (e.g., discovery, metadata fetch, validation, health checks).
- Implement job classes under modules/Radio/Jobs.
- Configure queue driver and connections in config/queue.php.
- Run workers to process jobs from the queue.

Examples:
- Discovery and metadata fetching jobs.
- Validation and health check jobs.

**Section sources**
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [queue.php](file://config/queue.php)

### Managing Event Persistence
- If you need durable audit trails, persist relevant event data to tables (e.g., logs, history).
- For job persistence, ensure the jobs table exists and is migrated.
- Choose a queue backend appropriate for scale (database, Redis, etc.).

References:
- Jobs table migration.
- Queue configuration.

**Section sources**
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)
- [queue.php](file://config/queue.php)

### Error Handling in Event Listeners and Jobs
- Wrap critical sections in try/catch blocks and log exceptions.
- Return meaningful failure states for jobs and mark them failed appropriately.
- Use retries and backoff for transient failures.
- Consider idempotency for job handlers to avoid duplicate side effects.

Best practices:
- Log contextual information without sensitive data.
- Fail fast for invalid payloads; validate early.
- Use dead-letter strategies for unrecoverable jobs.

[No sources needed since this section provides general guidance]

### Monitoring Event Processing Performance
- Track queue metrics: throughput, latency, backlog size.
- Monitor job success/failure rates and average execution time.
- Instrument listeners and jobs with timing and counters.
- Set up alerts for queue stagnation or high failure rates.

Tools and techniques:
- Queue worker logs and dashboard integrations.
- Application-level metrics collection.
- Database query profiling for job polling.

[No sources needed since this section provides general guidance]

## Dependency Analysis
The Radio module’s provider orchestrates event registration and interacts with queue configuration. Events and jobs are cohesive within the module and depend on Laravel’s core event and queue systems.

```mermaid
graph LR
RS["RadioServiceProvider"] --> EV["Events"]
RS --> JOBS["Jobs"]
RS --> QC["Queue Config"]
QC --> JB["Jobs Table Migration"]
```

**Diagram sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [queue.php](file://config/queue.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [queue.php](file://config/queue.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)

## Performance Considerations
- Prefer async jobs for I/O-heavy tasks to keep request paths responsive.
- Batch similar operations when feasible to reduce overhead.
- Tune queue concurrency based on resource capacity.
- Optimize payloads to minimize serialization cost.
- Use indexes on frequently queried columns in job/event tables.
- Monitor and right-size worker processes.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Jobs not executing: Verify queue worker is running and configured correctly.
- Missing jobs table: Ensure migrations have been run.
- High failure rate: Inspect job logs and add retries/backoff for transient errors.
- Slow event dispatch: Reduce payload size and move heavy work to jobs.
- Deadlocks or contention: Review transaction boundaries and job idempotency.

Operational checks:
- Confirm queue driver settings and credentials.
- Validate worker process health and restart if necessary.
- Review database connectivity and performance for job polling.

**Section sources**
- [queue.php](file://config/queue.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)

## Conclusion
Stream XLocal leverages Laravel’s event and job systems to achieve clean separation of concerns and scalable background processing. By following established naming and payload conventions, registering listeners in the module provider, and configuring robust queue processing, the system remains maintainable and performant. Proper error handling and monitoring ensure reliability under load.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Example References
- Event definitions:
  - [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
  - [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
  - [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
  - [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
  - [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
  - [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
  - [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
  - [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- Job implementations:
  - [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
  - [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
  - [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
  - [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
  - [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
  - [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- Provider and configuration:
  - [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
  - [queue.php](file://config/queue.php)
  - [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)
  - [app.php](file://bootstrap/app.php)
  - [providers.php](file://bootstrap/providers.php)