# Supporting System Tables

<cite>
**Referenced Files in This Document**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [0001_01_01_000001_create_cache_table.php](file://database/migrations/0001_01_01_000001_create_cache_table.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [RouteAliasController.php](file://app/Http/Controllers/RouteAliasController.php)
- [RouteAlias.php](file://app/Models/RouteAlias.php)
- [config/cache.php](file://config/cache.php)
- [config/session.php](file://config/session.php)
- [config/queue.php](file://config/queue.php)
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
This document provides comprehensive data model documentation for Stream XLocal’s supporting system tables. It covers Laravel framework tables for cache storage, job queue management, and session persistence; passkeys for passwordless authentication with device registration and biometric data; audit logging for security compliance and activity tracking; revision tracking for content versioning and change management; and route alias tables for URL management and SEO optimization. For each table, we describe structure, relationships, indexing strategies, example queries, retention policies, cleanup procedures, and security considerations.

## Project Structure
The supporting system tables are defined across core migrations and module-specific migrations:
- Core Laravel tables: users, cache, jobs, plus user-related extensions (roles, two-factor, password changed timestamp).
- Passkeys table for WebAuthn/passwordless authentication.
- Audit logs and revisions tables within the Radio module for compliance and versioning.
- Route alias table and controller for URL mapping and SEO.

```mermaid
graph TB
subgraph "Core Tables"
U["users"]
C["cache"]
J["jobs"]
end
subgraph "Authentication Extensions"
P["passkeys"]
T2F["two_factor columns on users"]
end
subgraph "Radio Module"
A["audit_logs"]
R["revisions"]
end
subgraph "Routing"
RA["route_aliases"]
end
U --> P
U --> A
U --> R
RA --> U
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Core Components
- Cache storage table: key-value store for application caching.
- Job queue table: persistent queue for background tasks.
- Session persistence: typically stored via a database-backed session driver using a dedicated table or JSON payload depending on configuration.
- Passkeys table: stores credential metadata for passwordless login and device/biometric associations.
- Audit logs table: immutable records of significant actions for compliance and forensics.
- Revisions table: versioned snapshots of content changes.
- Route aliases table: maps friendly URLs to internal routes for SEO and maintainability.

**Section sources**
- [0001_01_01_000001_create_cache_table.php](file://database/migrations/0001_01_01_000001_create_cache_table.php)
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [RouteAlias.php](file://app/Models/RouteAlias.php)
- [RouteAliasController.php](file://app/Http/Controllers/RouteAliasController.php)

## Architecture Overview
The supporting tables integrate with Laravel’s subsystems and the Radio module:
- Cache and jobs tables are used by Laravel’s cache and queue systems respectively.
- Sessions may be persisted to the database depending on configuration.
- Passkeys extend the user entity for passwordless flows.
- Audit logs and revisions provide traceability and version control for radio domain entities.
- Route aliases enable SEO-friendly URLs mapped to internal controllers.

```mermaid
sequenceDiagram
participant Client as "Client"
participant App as "Laravel App"
participant Queue as "Queue Worker"
participant DB as "Database"
participant Cache as "Cache Store"
participant Sess as "Session Store"
Client->>App : "HTTP Request"
App->>Sess : "Read/Write Session"
App->>Cache : "Get/Set Cached Data"
App->>DB : "Query Users/Audit/Revisions"
App->>Queue : "Dispatch Background Job"
Queue->>DB : "Consume Jobs from jobs"
Queue-->>App : "Job Completed"
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Detailed Component Analysis

### Cache Storage Table
Purpose:
- Provides a key-value store for application-level caching.

Structure highlights:
- Unique key column for lookups.
- Value column for serialized payloads.
- Expiration timestamp for TTL-based eviction.

Indexing strategy:
- Primary key on key.
- Index on expiration time for efficient cleanup.

Retention and cleanup:
- Expired entries should be purged periodically by the cache store implementation.

Security considerations:
- Values may contain sensitive data; ensure appropriate cache backend permissions and encryption if required.

Example operations:
- Set a cached value with TTL.
- Retrieve a cached value by key.
- Delete a specific cache entry.

**Section sources**
- [0001_01_01_000001_create_cache_table.php](file://database/migrations/0001_01_01_000001_create_cache_table.php)
- [config/cache.php](file://config/cache.php)

### Job Queue Management Table
Purpose:
- Persists queued jobs for asynchronous processing.

Structure highlights:
- Unique job identifier.
- Payload containing serialized job data.
- Status fields indicating attempts, failures, and execution times.
- Timestamps for creation, last attempt, and completion.

Indexing strategy:
- Primary key on job id.
- Indexes on status and reserved_at for worker polling efficiency.

Retention and cleanup:
- Failed jobs can be inspected and retried.
- Successful jobs should be pruned after a configurable period.

Security considerations:
- Job payloads must not include secrets; sanitize inputs before dispatching.

Example operations:
- Dispatch a job to the queue.
- Retry failed jobs.
- Purge completed jobs older than N days.

**Section sources**
- [0001_01_01_000002_create_jobs_table.php](file://database/migrations/0001_01_01_000002_create_jobs_table.php)
- [config/queue.php](file://config/queue.php)

### Session Persistence
Purpose:
- Maintains user session state across requests.

Storage options:
- Database-backed sessions use a dedicated table or JSON payload depending on configuration.
- Ensure the session table exists and is indexed appropriately.

Indexing strategy:
- Primary key on session id.
- Index on last_activity for garbage collection.

Retention and cleanup:
- Configure session lifetime and run garbage collection to remove stale sessions.

Security considerations:
- Use secure cookie settings and consider encrypting session data at rest if necessary.

**Section sources**
- [config/session.php](file://config/session.php)

### Passkeys Table (Passwordless Authentication)
Purpose:
- Stores WebAuthn/passkey credentials enabling passwordless login and device-bound biometric authentication.

Structure highlights:
- Foreign key linking to users.
- Credential ID and public key material.
- Device metadata and attestation information.
- Flags indicating usage counts and last-used timestamps.

Indexing strategy:
- Primary key on passkey id.
- Unique index on credential_id.
- Index on user_id for fast retrieval per user.

Retention and cleanup:
- Retain passkeys until explicitly removed by the user or admin.
- Rotate or deprecate weak credentials based on policy.

Security considerations:
- Do not log private keys or sensitive attestation data.
- Validate origin and relying party constraints during registration and assertion.

Example operations:
- Register a new passkey for a user.
- Authenticate using an existing passkey.
- List and delete user passkeys.

**Section sources**
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)

### Audit Logging Table
Purpose:
- Records significant actions for security compliance and activity tracking.

Structure highlights:
- Actor identification (user or system).
- Action type and target entity references.
- Contextual metadata (IP, user agent, request details).
- Timestamps for created_at and updated_at.

Indexing strategy:
- Primary key on audit id.
- Index on actor_id and created_at for timeline queries.
- Index on action_type for filtering by event category.

Retention and cleanup:
- Implement time-based retention (e.g., keep 90–365 days) and archive old records.
- Provide scheduled jobs to purge expired entries.

Security considerations:
- Ensure immutability: avoid updating historical records.
- Redact sensitive fields (passwords, tokens) before persisting.

Example queries:
- Find all actions by a user within a date range.
- Count actions by type over time.
- Retrieve the latest action for a given entity.

**Section sources**
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

### Revision Tracking Table
Purpose:
- Manages content versioning and change history for entities.

Structure highlights:
- Reference to the parent entity and author.
- Snapshot of content or diff representation.
- Version number and change reason.
- Timestamps for created_at and updated_at.

Indexing strategy:
- Primary key on revision id.
- Composite index on entity_type and entity_id for efficient lookup.
- Index on version_number for ordering.

Retention and cleanup:
- Keep a bounded number of recent revisions per entity.
- Archive older versions to cold storage if needed.

Security considerations:
- Validate that only authorized actors can create revisions.
- Prevent tampering with historical revisions.

Example queries:
- Get the latest revision for an entity.
- Compare two revisions to compute diffs.
- Roll back to a previous revision.

**Section sources**
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)

### Route Alias Table
Purpose:
- Maps friendly URLs to internal routes for SEO and maintainability.

Structure highlights:
- Alias path and target route/controller.
- Optional parameters and redirect flags.
- Metadata such as created_by and timestamps.

Indexing strategy:
- Primary key on alias id.
- Unique index on alias_path to prevent collisions.
- Index on target_route for reverse lookups.

Retention and cleanup:
- Remove unused aliases periodically.
- Redirect or mark deprecated aliases.

Security considerations:
- Validate alias paths against allowed patterns.
- Avoid exposing internal endpoints directly.

Example operations:
- Create a new alias pointing to a controller action.
- Resolve an alias to its target route.
- Update or delete an alias.

**Section sources**
- [RouteAlias.php](file://app/Models/RouteAlias.php)
- [RouteAliasController.php](file://app/Http/Controllers/RouteAliasController.php)

### User Model Extensions
Purpose:
- Enhances the base user model with roles, two-factor authentication, and password change tracking.

Structure highlights:
- Role field for authorization scoping.
- Two-factor columns for TOTP or backup codes.
- Password changed timestamp for policy enforcement.

Indexing strategy:
- Index on role for filtered queries.
- Index on two-factor enabled flag for quick checks.

Security considerations:
- Enforce strong password policies and rotation.
- Securely store two-factor secrets and recovery codes.

**Section sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

## Dependency Analysis
Relationships between core tables:
- passkeys references users.
- audit_logs reference users and target entities.
- revisions reference users and target entities.
- route_aliases map to controllers/routes rather than direct tables.

```mermaid
erDiagram
USERS {
bigint id PK
string email UK
string name
enum role
datetime password_changed_at
string two_factor_secret
string two_factor_recovery_codes
}
PASSKEYS {
bigint id PK
bigint user_id FK
string credential_id UK
text public_key
text client_data_json
int counter
datetime last_used_at
}
AUDIT_LOGS {
bigint id PK
bigint actor_id FK
string action_type
string entity_type
bigint entity_id
json context
datetime created_at
}
REVISIONS {
bigint id PK
bigint author_id FK
string entity_type
bigint entity_id
int version_number
json snapshot
datetime created_at
}
ROUTE_ALIASES {
bigint id PK
string alias_path UK
string target_route
json params
boolean active
datetime created_at
}
USERS ||--o{ PASSKEYS : "has many"
USERS ||--o{ AUDIT_LOGS : "actor"
USERS ||--o{ REVISIONS : "author"
```

**Diagram sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [RouteAlias.php](file://app/Models/RouteAlias.php)

**Section sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [RouteAlias.php](file://app/Models/RouteAlias.php)

## Performance Considerations
- Cache table:
  - Use appropriate cache drivers (Redis/Memcached) for high throughput.
  - Ensure indexes on key and expiration_time exist.
- Jobs table:
  - Partition or archive old jobs to maintain query performance.
  - Tune worker concurrency and retry policies.
- Audit logs and revisions:
  - Add composite indexes on (entity_type, entity_id) and (actor_id, created_at).
  - Consider partitioning by month for large datasets.
- Route aliases:
  - Maintain unique constraints on alias_path to avoid duplicate resolution overhead.
- Sessions:
  - Use database-backed sessions judiciously; prefer Redis for scalability.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Cache misses or stale data:
  - Verify cache configuration and backend connectivity.
  - Clear specific keys when debugging.
- Jobs stuck or failing:
  - Inspect failed jobs and retry or delete as appropriate.
  - Check worker logs and environment variables.
- Session loss:
  - Confirm session driver and lifetime settings.
  - Ensure session table exists and is writable.
- Passkey registration failures:
  - Validate relying party and origin settings.
  - Check browser support and device capabilities.
- Audit log gaps:
  - Ensure audit events are emitted consistently.
  - Verify write permissions and transaction boundaries.
- Revision conflicts:
  - Implement optimistic locking or version checks.
  - Review concurrent update patterns.

**Section sources**
- [config/cache.php](file://config/cache.php)
- [config/queue.php](file://config/queue.php)
- [config/session.php](file://config/session.php)

## Conclusion
Stream XLocal’s supporting system tables provide robust foundations for caching, asynchronous processing, session management, passwordless authentication, auditability, versioning, and SEO-friendly routing. Proper indexing, retention policies, and security controls are essential to maintain performance, compliance, and integrity.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Example Queries

- Query audit trails:
  - Retrieve actions by user within a date range.
  - Filter by action type and order by timestamp.
  - Aggregate counts by day for reporting.

- Manage job queue operations:
  - Dispatch a job to the queue.
  - Retry failed jobs by id.
  - Purge successful jobs older than N days.

- Manage route aliases:
  - Create an alias mapping a friendly path to a controller action.
  - Resolve an alias to its target route.
  - Update or deactivate an alias.

[No sources needed since this section provides general guidance]