# Partner API Endpoints

<cite>
**Referenced Files in This Document**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [partner.php](file://modules/Radio/Routes/partner.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [PartnerLayout.vue](file://resources/js/layouts/PartnerLayout.vue)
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
This document provides comprehensive API documentation for Stream XLocal’s partner-specific endpoints. It covers partner dashboard access, analytics retrieval, promotion management, and station performance metrics. It also documents authentication mechanisms, permission scopes, request/response schemas, real-time data updates via Server-Sent Events (SSE), webhook integrations, and partner-specific business logic. Practical integration examples are included for dashboard widgets, reporting tools, and automated monitoring systems.

## Project Structure
The partner API is implemented as a module within the Radio feature set. The key elements include:
- A dedicated partner route group that exposes partner-only endpoints.
- A partner controller handling dashboard and related operations.
- Models and DTOs representing promotions, analytics, listeners, health, and metadata.
- Frontend resources and composables used by partner dashboards and real-time updates.

```mermaid
graph TB
subgraph "Radio Module"
RRoutes["Routes<br/>partner.php"]
RCtrl["Partner Dashboard Controller<br/>PartnerDashboardController.php"]
RModelPromo["Model: Radio Station Promotion<br/>RadioStationPromotion.php"]
RResPromo["Resource: Promotion Resource<br/>PromotionResource.php"]
RModelAnalytics["Model: Radio Station Analytics<br/>RadioStationAnalytics.php"]
RDtoListeners["DTO: Listeners Info<br/>ListenersInfo.php"]
RDToHealth["DTO: Health Info<br/>HealthInfo.php"]
RDToMeta["DTO: Metadata Info<br/>MetadataInfo.php"]
RDToDiscovery["DTO: Discovery Result<br/>DiscoveryResult.php"]
end
subgraph "Frontend"
FLayout["Partner Layout<br/>PartnerLayout.vue"]
FSSE["SSE Composable<br/>useRadioSSE.ts"]
end
RRoutes --> RCtrl
RCtrl --> RModelPromo
RCtrl --> RResPromo
RCtrl --> RModelAnalytics
RCtrl --> RDtoListeners
RCtrl --> RDToHealth
RCtrl --> RDToMeta
RCtrl --> RDToDiscovery
FLayout --> FSSE
```

**Diagram sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [PartnerLayout.vue](file://resources/js/layouts/PartnerLayout.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [PartnerLayout.vue](file://resources/js/layouts/PartnerLayout.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Core Components
- Partner routes: Define the base path and available endpoints for partners.
- Partner dashboard controller: Orchestrates partner-facing operations such as dashboard overview, analytics, and promotion management.
- Data models and DTOs: Represent core entities like promotions, analytics, listener counts, health status, and metadata.
- Resources: Serialize domain objects into consistent JSON responses for API consumers.
- Real-time updates: SSE composable enables live streaming of events to partner dashboards.

Key responsibilities:
- Authentication and authorization enforcement for partner users.
- Aggregation and filtering of analytics and performance metrics.
- CRUD operations for promotional content tied to stations.
- Event-driven updates for near-real-time dashboards.

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Architecture Overview
The partner API follows a modular architecture with clear separation between routing, controllers, services/models, and resources. Partners authenticate through the application’s auth system and access partner-scoped endpoints under a dedicated route group. Responses are standardized using resource classes, while DTOs encapsulate computed or aggregated data.

```mermaid
sequenceDiagram
participant Client as "Partner Client"
participant Routes as "Partner Routes<br/>partner.php"
participant Ctrl as "PartnerDashboardController<br/>PartnerDashboardController.php"
participant Model as "Models/DTOs<br/>Promotion/Analytics/DTOs"
participant Res as "Resources<br/>PromotionResource.php"
participant SSE as "SSE Composable<br/>useRadioSSE.ts"
Client->>Routes : "HTTP Request"
Routes->>Ctrl : "Dispatch to Controller"
Ctrl->>Model : "Read/Write Domain Data"
Ctrl->>Res : "Serialize Response"
Res-->>Client : "JSON Response"
Note over Client,SSE : "Optional : Subscribe to SSE for real-time updates"
```

**Diagram sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Detailed Component Analysis

### Partner Authentication and Permissions
- Authentication mechanism: Partners authenticate using the application’s standard authentication flow. Access to partner endpoints is enforced at the route level and/or controller middleware.
- Permission scopes: Partner endpoints are scoped to authenticated partner users. Ensure requests include valid credentials and are routed through the partner route group.
- Best practices:
  - Use secure channels (HTTPS).
  - Store tokens securely and refresh them as needed.
  - Limit token scope to only required partner endpoints.

[No sources needed since this section provides general guidance]

### Partner Dashboard Overview
- Purpose: Provide a consolidated view of partner-owned stations, including high-level metrics and quick actions.
- Typical response fields:
  - Summary counts (stations, active/inactive).
  - Recent activity indicators.
  - Quick links to detailed analytics and promotions.

Integration example:
- Dashboard widget: Fetch overview data on load and refresh periodically.

[No sources needed since this section provides general guidance]

### Analytics Retrieval
- Purpose: Retrieve station performance metrics and analytics for reporting and monitoring.
- Data sources:
  - Analytics model for historical and aggregated metrics.
  - DTOs for structured listener and health information.
- Common query parameters:
  - Time range filters (start/end timestamps).
  - Granularity (hourly/daily/weekly).
  - Station identifiers.
- Response schema highlights:
  - Metrics arrays with time-bucketed values.
  - Listener statistics (current, peak, average).
  - Health indicators (uptime, latency).

Example usage:
- Reporting tool: Aggregate daily listener counts and uptime percentages for monthly reports.

**Section sources**
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)

### Promotion Management
- Purpose: Manage promotional content associated with stations.
- Operations:
  - Create, update, delete, and list promotions.
  - Associate promotions with specific stations and time windows.
- Request/response schema highlights:
  - Promotion fields: title, description, media URL, start/end times, status.
  - Resource serialization ensures consistent field names and types.
- Validation:
  - Enforce required fields and date ordering.
  - Validate media URLs and file sizes if applicable.

Example usage:
- Automated campaign system: Schedule promotions across multiple stations based on predefined rules.

**Section sources**
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)

### Station Performance Metrics
- Purpose: Provide detailed performance insights per station.
- Key metrics:
  - Listener counts (current, historical trends).
  - Health status (online/offline, latency).
  - Metadata freshness and discovery results.
- Data structures:
  - ListenersInfo for listener-related stats.
  - HealthInfo for operational health signals.
  - MetadataInfo for track and stream metadata.
  - DiscoveryResult for external discovery outcomes.

Example usage:
- Monitoring system: Alert when latency exceeds thresholds or listeners drop below expected levels.

**Section sources**
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)

### Real-Time Data Updates (SSE)
- Purpose: Stream live events to partner dashboards without polling.
- Implementation:
  - SSE composable manages connection lifecycle and event handling.
  - Events may include listener updates, metadata changes, and health status transitions.
- Usage pattern:
  - Initialize SSE connection on dashboard load.
  - Handle incoming events to update UI components reactively.
  - Implement reconnection logic for resilience.

Example usage:
- Live dashboard widget: Display current listeners and now-playing metadata in real time.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [PartnerLayout.vue](file://resources/js/layouts/PartnerLayout.vue)

### Webhook Integrations
- Purpose: Notify external systems about partner-relevant events (e.g., station offline, promotion scheduled).
- Configuration:
  - Register webhook endpoints in partner settings.
  - Secure payloads with signatures or tokens as configured.
- Event types:
  - Station health changes.
  - Promotion lifecycle events.
  - Significant listener anomalies.

Example usage:
- Automated alerting: Trigger incident tickets when stations go offline.

[No sources needed since this section provides general guidance]

### Partner-Specific Business Logic
- Ownership scoping: Ensure partners can only access their own stations and promotions.
- Rate limiting: Apply throttling to protect backend resources during heavy analytics queries.
- Caching: Cache frequently accessed metrics to reduce database load.
- Audit logging: Record critical actions for compliance and troubleshooting.

[No sources needed since this section provides general guidance]

## Dependency Analysis
The partner API depends on models, DTOs, and resources to deliver consistent and typed responses. The controller orchestrates these dependencies to implement business logic.

```mermaid
classDiagram
class PartnerDashboardController {
+getOverview()
+getAnalytics(params)
+managePromotions(request)
+getPerformanceMetrics(stationId)
}
class RadioStationPromotion {
+id
+title
+description
+media_url
+starts_at
+ends_at
+status
}
class PromotionResource {
+serialize(promise)
}
class RadioStationAnalytics {
+metrics
+time_bucket
}
class ListenersInfo {
+current
+peak
+average
}
class HealthInfo {
+status
+latency_ms
+uptime_pct
}
class MetadataInfo {
+track_title
+artist
+artwork_url
}
class DiscoveryResult {
+source
+success
+details
}
PartnerDashboardController --> RadioStationPromotion : "uses"
PartnerDashboardController --> PromotionResource : "serializes"
PartnerDashboardController --> RadioStationAnalytics : "reads"
PartnerDashboardController --> ListenersInfo : "aggregates"
PartnerDashboardController --> HealthInfo : "monitors"
PartnerDashboardController --> MetadataInfo : "retrieves"
PartnerDashboardController --> DiscoveryResult : "consumes"
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)

## Performance Considerations
- Pagination and filtering: Always apply pagination and filter parameters for large datasets.
- Caching strategies: Cache analytics summaries and promotion lists where appropriate.
- Query optimization: Use indexes on commonly filtered fields (timestamps, station IDs).
- SSE efficiency: Throttle event emission and batch updates to avoid overwhelming clients.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Authentication failures: Verify credentials and ensure requests target the correct partner route group.
- Missing permissions: Confirm the user has partner scope and ownership of requested resources.
- Empty analytics: Check time range filters and ensure data exists for the specified period.
- SSE disconnections: Implement exponential backoff and automatic reconnection; verify server-side event streams are enabled.
- Promotion validation errors: Validate required fields and date ordering; check media URL formats.

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Conclusion
Stream XLocal’s partner API provides a robust foundation for building partner dashboards, analytics tools, and automation systems. By leveraging well-defined endpoints, standardized resources, and real-time updates, partners can integrate seamlessly and deliver value to their audiences. Follow best practices for authentication, caching, and error handling to ensure reliable and performant integrations.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### API Endpoint Reference
- Base path: Defined in partner routes.
- Authentication: Required for all partner endpoints.
- Common headers: Content-Type, Authorization.

[No sources needed since this section provides general guidance]

### Example Integration Scenarios
- Dashboard widget: Fetch overview and subscribe to SSE for live updates.
- Reporting tool: Query analytics with time-range filters and export CSV.
- Automated monitoring: Listen to webhooks and trigger alerts on station health changes.

[No sources needed since this section provides general guidance]