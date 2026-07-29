# Validation & Business Rules

<cite>
**Referenced Files in This Document**
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [ValidationRulesSkill.md](file://.claude/skills/laravel-best-practices/validation.md)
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
This document explains the station validation system and business rule enforcement for the Radio module. It focuses on request validation classes for creating, updating, and quick-editing stations, as well as custom validation rules and business constraints applied across the workflow. It also clarifies how frontend validation aligns with backend request validation and database-level constraints, and provides guidance for extending validation logic, handling errors, and optimizing performance at scale.

## Project Structure
The validation and business rules for station management are implemented within the Radio module under:
- Request classes for input validation
- Actions that encapsulate business operations and additional checks
- Models defining attributes and relationships
- Migrations defining database constraints
- Configuration files providing domain-specific settings

```mermaid
graph TB
subgraph "Radio Module"
A["Admin Requests<br/>CreateStationRequest<br/>UpdateStationRequest<br/>QuickEditStationRequest<br/>ValidateRequest"]
B["Admin Controllers<br/>RadioController"]
C["Actions<br/>CreateStationAction<br/>UpdateStationAction<br/>ValidateStationAction<br/>BuildStationProfileAction"]
D["Model<br/>RadioStation"]
E["Migrations<br/>create_radio_tables"]
F["Config<br/>radio.php"]
end
B --> A
B --> C
C --> D
D --> E
C --> F
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- CreateStationRequest: Validates inputs when creating a new station. Enforces required fields, format constraints (e.g., URL, name), uniqueness, and provider-specific requirements.
- UpdateStationRequest: Validates inputs when editing an existing station. Supports partial updates, conditional field presence, and cross-field consistency.
- QuickEditStationRequest: Validates lightweight edits for rapid UI flows. Focuses on a subset of fields and applies stricter or simplified rules to improve responsiveness.
- ValidateRequest: Validates a station’s connectivity and metadata before persisting or exposing it. Performs network checks, protocol support, and provider compatibility.

Key responsibilities:
- Normalize and sanitize input values
- Apply domain-specific business rules (e.g., allowed providers, stream formats)
- Coordinate with actions for deeper validations (e.g., reachability, metadata fetch)
- Return structured error messages aligned with frontend expectations

**Section sources**
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)

## Architecture Overview
The validation pipeline integrates request classes, controllers, and action classes to enforce business rules consistently.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "RadioController"
participant Req as "CreateStationRequest"
participant Action as "CreateStationAction"
participant Model as "RadioStation"
participant DB as "Database"
Client->>Controller : "POST /admin/stations"
Controller->>Req : "validate(request)"
Req-->>Controller : "validated data"
Controller->>Action : "handle(validatedData)"
Action->>Model : "build entity"
Action->>DB : "persist"
DB-->>Action : "success/failure"
Action-->>Controller : "result"
Controller-->>Client : "response"
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Detailed Component Analysis

### CreateStationRequest
Purpose:
- Define strict validation rules for station creation
- Ensure provider-specific requirements are met
- Prevent duplicates and invalid configurations

Common rules include:
- Required fields: name, provider, stream URL
- Format checks: URL structure, supported protocols
- Uniqueness: per-provider station identifiers
- Conditional fields: depends on provider type (e.g., Shoutcast vs Icecast)

Extensibility:
- Add new provider-specific rules by checking the provider attribute
- Introduce cross-field validation using custom rules or after hooks

Error handling:
- Returns standard Laravel validation errors
- Frontend consumes these errors to display field-level feedback

**Section sources**
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)

### UpdateStationRequest
Purpose:
- Validate partial updates while maintaining data integrity
- Allow optional fields based on context
- Enforce consistency between related fields

Common rules include:
- Optional fields with presence-if conditions
- Type casting and normalization
- Re-validation of uniqueness where applicable

Conditional logic:
- If certain fields change, trigger dependent validations (e.g., changing provider may require different URL patterns)

**Section sources**
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)

### QuickEditStationRequest
Purpose:
- Provide fast-path validation for minimal edits
- Reduce overhead by validating only necessary fields
- Maintain safety through focused rules

Typical usage:
- Bulk updates from list views
- Rapid toggles (e.g., enable/disable)
- Lightweight metadata tweaks

Optimization considerations:
- Skip expensive validations unless triggered by specific changes
- Use explicit allow/deny lists for fields

**Section sources**
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)

### ValidateRequest
Purpose:
- Perform pre-persist validation of station connectivity and metadata
- Verify provider compatibility and stream availability
- Surface actionable errors to users

Workflow highlights:
- Network reachability checks
- Protocol detection and support verification
- Metadata extraction attempts (non-blocking where possible)

Integration:
- Often invoked via ValidateStationAction before final persistence
- Results can be cached to avoid repeated checks

**Section sources**
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)

### Actions and Business Logic
Actions encapsulate complex workflows beyond simple field validation:

- CreateStationAction: Orchestrates creation, including profile building and initial validation steps.
- UpdateStationAction: Handles update orchestration, applying diffs and re-validating affected areas.
- ValidateStationAction: Coordinates ValidateRequest and performs asynchronous checks if needed.
- BuildStationProfileAction: Normalizes and enriches station profile data based on provider specifics.

```mermaid
classDiagram
class CreateStationAction {
+handle(data)
}
class UpdateStationAction {
+handle(stationId, data)
}
class ValidateStationAction {
+handle(stationIdOrData)
}
class BuildStationProfileAction {
+handle(provider, rawProfile)
}
class RadioStation {
+attributes
+relations
}
CreateStationAction --> RadioStation : "creates"
UpdateStationAction --> RadioStation : "updates"
ValidateStationAction --> RadioStation : "reads/validates"
BuildStationProfileAction --> RadioStation : "normalizes"
```

**Diagram sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Database-Level Constraints
Constraints ensure data integrity at rest:
- Unique indexes on critical identifiers
- Foreign key relationships for categories, collections, etc.
- Not-null constraints on essential fields
- Enumerations for status and provider types

These constraints complement request validation and protect against inconsistent states even if bypassed.

**Section sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

### Configuration and Domain Settings
Domain-specific configuration influences validation behavior:
- Allowed providers list
- Supported stream protocols
- Default timeouts and retry policies
- Feature flags for optional validations

Centralizing these settings enables consistent behavior across requests and actions.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)

## Dependency Analysis
The following diagram shows how request classes depend on configuration and how controllers delegate to actions.

```mermaid
graph LR
ReqCreate["CreateStationRequest"] --> Config["radio.php"]
ReqUpdate["UpdateStationRequest"] --> Config
ReqQuick["QuickEditStationRequest"] --> Config
ReqValidate["ValidateRequest"] --> Config
Ctrl["RadioController"] --> ReqCreate
Ctrl --> ReqUpdate
Ctrl --> ReqQuick
Ctrl --> ReqValidate
Ctrl --> ActCreate["CreateStationAction"]
Ctrl --> ActUpdate["UpdateStationAction"]
Ctrl --> ActValidate["ValidateStationAction"]
ActCreate --> Model["RadioStation"]
ActUpdate --> Model
ActValidate --> Model
```

**Diagram sources**
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Performance Considerations
- Prefer request-level validation for cheap checks; defer expensive network calls to actions or jobs.
- Cache provider capabilities and supported protocols to avoid repeated lookups.
- Use QuickEditStationRequest for bulk operations to minimize validation overhead.
- Avoid N+1 queries during validation by loading only necessary data.
- Implement idempotent validation endpoints to prevent redundant work.
- Consider background jobs for long-running validations (e.g., deep metadata fetch).

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Validation failures due to provider mismatch: verify radio.php configuration and provider-specific rules in request classes.
- Network timeout errors during ValidateRequest: adjust timeouts and retries in configuration; consider async validation.
- Inconsistent state after partial updates: ensure UpdateStationRequest enforces conditional presence and cross-field consistency.
- Duplicate entries despite uniqueness rules: check database constraints and ensure unique indexes exist.

Frontend feedback patterns:
- Map server-side validation errors to form fields
- Display contextual messages for provider-specific constraints
- Show progress indicators for async validations

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

## Conclusion
The station validation system combines request classes, actions, model constraints, and configuration to enforce robust business rules. By separating concerns—field validation in requests, orchestration in actions, and integrity at the database layer—the system remains maintainable and scalable. Extending validation is straightforward through request classes and configuration, while performance can be optimized by deferring expensive checks and leveraging caching and background processing.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Adding New Validation Rules
Steps:
- Identify the operation (create/update/quick-edit/validate)
- Add rules to the corresponding request class
- For provider-specific logic, branch on provider attribute
- Integrate with actions for cross-field or external checks
- Align frontend validation with backend rules for consistent UX

Best practices:
- Keep request classes focused on input validation
- Move complex business logic into actions
- Centralize domain constants in configuration
- Follow framework validation guidelines for consistency

**Section sources**
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [ValidationRulesSkill.md](file://.claude/skills/laravel-best-practices/validation.md)