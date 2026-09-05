# API Reference

<cite>
**Referenced Files in This Document**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [modules/Radio/Http/Resources/StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [modules/Radio/DTO/ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [modules/Radio/Events/MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [modules/Radio/Events/ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [config/app.php](file://config/app.php)
- [routes/web.php](file://routes/web.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Radio/Routes/front.php](file://modules/Radio/Routes/front.php)
- [modules/Radio/Routes/partner.php](file://modules/Radio/Routes/partner.php)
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
This document provides a comprehensive API reference for Stream XLocal’s RESTful endpoints and real-time APIs. It covers station management, public data access, partner operations, Server-Sent Events (SSE) for live updates, and guidance for WebSocket integration patterns where applicable. It also includes authentication requirements, error handling strategies, rate limiting policies, versioning information, security considerations, client implementation guidelines, and debugging approaches for third-party integrations.

## Project Structure
Stream XLocal organizes its API surface across modular routes and controllers:
- Public-facing endpoints are exposed via the Radio module’s front and API routes.
- Admin endpoints manage stations, discovery, and monitoring.
- Partner endpoints expose dashboard analytics and partner-specific data.
- Real-time updates use events and SSE on the frontend; backend services publish metadata and listener changes.

```mermaid
graph TB
subgraph "Routes"
R_API["modules/Radio/Routes/api.php"]
R_FRONT["modules/Radio/Routes/front.php"]
R_PARTNER["modules/Radio/Routes/partner.php"]
R_WEB["routes/web.php"]
end
subgraph "Controllers"
C_PUBLIC["PublicApiController"]
C_METADATA["Front/MetadataController"]
C_STATION["Front/StationController"]
C_ADMIN["Admin/RadioController"]
C_DISCOVERY["Admin/StationDiscoveryController"]
C_PARTNER["Partner/PartnerDashboardController"]
end
subgraph "Services & DTOs"
S_META["MetadataService"]
S_HEALTH["HealthService"]
D_META["MetadataInfo"]
D_LISTENERS["ListenersInfo"]
end
subgraph "Events"
E_META["MetadataUpdated"]
E_LISTENERS["ListenersUpdated"]
end
R_API --> C_PUBLIC
R_FRONT --> C_METADATA
R_FRONT --> C_STATION
R_API --> C_ADMIN
R_API --> C_DISCOVERY
R_PARTNER --> C_PARTNER
C_PUBLIC --> S_META
C_METADATA --> S_META
C_STATION --> S_HEALTH
C_ADMIN --> S_META
C_DISCOVERY --> S_META
C_PARTNER --> S_HEALTH
S_META --> D_META
S_HEALTH --> D_LISTENERS
E_META --> C_METADATA
E_LISTENERS --> C_STATION
```

**Diagram sources**
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Radio/Routes/front.php](file://modules/Radio/Routes/front.php)
- [modules/Radio/Routes/partner.php](file://modules/Radio/Routes/partner.php)
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [modules/Radio/DTO/ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [modules/Radio/Events/MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [modules/Radio/Events/ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

**Section sources**
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Radio/Routes/front.php](file://modules/Radio/Routes/front.php)
- [modules/Radio/Routes/partner.php](file://modules/Radio/Routes/partner.php)
- [routes/web.php](file://routes/web.php)

## Core Components
- Public API Controller: Exposes general public endpoints for station discovery and health.
- Frontend Controllers: Provide metadata and station details for public consumption.
- Admin Controllers: Manage station lifecycle, discovery jobs, and monitoring.
- Partner Dashboard Controller: Delivers partner analytics and metrics.
- Services: MetadataService and HealthService encapsulate business logic and data retrieval.
- DTOs: Standardized response shapes for metadata and listeners info.
- Events: Emit real-time signals for metadata and listener count changes.

Key responsibilities:
- Request validation and authorization at controller boundaries.
- Data transformation via resources and DTOs.
- Event-driven updates to clients using SSE or WebSockets.

**Section sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [modules/Radio/DTO/ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [modules/Radio/Events/MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [modules/Radio/Events/ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

## Architecture Overview
The API architecture follows a layered pattern:
- Routes define HTTP endpoints grouped by domain (public, admin, partner).
- Controllers handle request/response, validation, and authorization.
- Services implement core logic (metadata fetching, health checks).
- DTOs standardize payloads returned to clients.
- Events broadcast state changes for real-time features.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Route as "API Route"
participant Controller as "PublicApiController"
participant Service as "MetadataService"
participant DTO as "MetadataInfo"
participant Response as "HTTP Response"
Client->>Route : GET /api/stations/{id}/metadata
Route->>Controller : Dispatch request
Controller->>Service : fetchMetadata(stationId)
Service-->>Controller : MetadataInfo
Controller->>Response : JSON(MetadataInfo)
Response-->>Client : 200 OK + payload
```

**Diagram sources**
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)

## Detailed Component Analysis

### Public API Endpoints
- Purpose: Provide read-only access to station metadata and health status.
- Authentication: Typically anonymous unless specified otherwise.
- Rate Limiting: Apply per-IP throttling at gateway or middleware level.
- Versioning: Prefix with /api/v1 if configured.

Common endpoints:
- GET /api/stations/{id}/metadata
  - Returns current metadata for a station.
  - Response schema uses MetadataInfo fields.
- GET /api/stations/{id}/health
  - Returns health and connectivity status.
  - Response schema uses health-related fields.

Error handling:
- 404 when station not found.
- 429 on rate limit exceeded.
- 500 for internal server errors.

**Section sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)

### Frontend Metadata and Station Endpoints
- Purpose: Serve metadata and station details for public pages.
- Authentication: Anonymous.
- Caching: Consider caching responses for performance.

Endpoints:
- GET /front/metadata/{stationId}
  - Returns formatted metadata for UI display.
- GET /front/station/{stationId}
  - Returns station profile and basic info.

Real-time updates:
- Clients can subscribe to SSE channels for live metadata and listener counts.

**Section sources**
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)

### Admin Station Management
- Purpose: Create, update, delete, and monitor stations.
- Authentication: Requires admin role or API key with appropriate scopes.
- Validation: Strict input validation via requests.

Endpoints:
- POST /admin/stations
  - Create a new station.
- PUT /admin/stations/{id}
  - Update station details.
- DELETE /admin/stations/{id}
  - Remove a station.
- GET /admin/stations
  - List all stations with filters.

Monitoring:
- GET /admin/stations/{id}/monitoring
  - Returns health logs and latency metrics.

**Section sources**
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)

### Station Discovery
- Purpose: Discover and validate external radio streams.
- Authentication: Admin only.

Endpoints:
- POST /admin/discover
  - Trigger discovery job for a given URL.
- GET /admin/discover/{jobId}
  - Check discovery job status and results.

**Section sources**
- [modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)

### Partner Operations
- Purpose: Provide partner dashboards and analytics.
- Authentication: Partner token or scoped API key.

Endpoints:
- GET /partner/dashboard
  - Returns overview metrics.
- GET /partner/analytics
  - Returns aggregated listener and metadata trends.

**Section sources**
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)

### Real-Time APIs with Server-Sent Events (SSE)
- Purpose: Push live metadata updates and listener counts to clients.
- Implementation: Backend emits events; frontend subscribes via SSE.

Event flow:
- Metadata changes trigger MetadataUpdated event.
- Listener count changes trigger ListenersUpdated event.
- Clients receive incremental updates without polling.

Client integration:
- Use an SSE client to connect to /sse/stations/{id}/updates.
- Handle events to update UI in real time.

**Section sources**
- [modules/Radio/Events/MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [modules/Radio/Events/ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### WebSocket Integration Patterns
- Purpose: Bidirectional communication for advanced scenarios (e.g., chat, remote control).
- Recommendation: Implement a WebSocket endpoint under /ws with authentication and channel subscriptions.
- Pattern: Authenticate connection, subscribe to channels, send/receive messages.

Note: If not implemented, use SSE for one-way updates and REST for commands.

### Additional Endpoint Groups

Beyond the groups above, the codebase exposes these endpoint groups (verify prefixes in `modules/*/Routes/` before consuming):

| Group | Controller(s) | Notes |
| --- | --- | --- |
| Stream proxy | `Radio\Http\Controllers\Front\StreamProxyController` | `radio/{id}/stream` — HMAC-signed, URL-cloaking audio proxy with SSRF protection |
| Top Chart | `Radio\Http\Controllers\Front\TopChartController` | Chart aggregation honoring `radio_tracks.is_chart_excluded` admin exclusions |
| Lyrics | `Radio\Http\Controllers\Front\LyricsController` | Accepts `force=1` to bypass the lyrics cache |
| Sanitization rules | `Radio\Http\Controllers\Admin\SanitizationRuleController` | Metadata sanitization rule CRUD (`radio_sanitization_rules`) |
| Station networks | `Radio\Http\Controllers\Admin\StationNetworkController` | Radio network/syndication management (`radio_networks`) |
| Station import/export | `Radio\Http\Controllers\Admin\StationImportExportController` | Bulk station catalog import and export |
| Station harvester | `Radio\Http\Controllers\Admin\StationHarvesterController` | Metadata harvesting control (`radio_harvester_logs`) |
| GeoIP admin | `Radio\Http\Controllers\Admin\GeoIpAdminController` | MaxMind database status/refresh (`radio:update-geoip` schedule) |
| XPet | `XPet\Http\Controllers\*` + `Admin\XPetAdminController` | Web + `api/v1` routes for pet, gacha, items, quests |
| Ptcg | `Ptcg\Http\Controllers\{Pack,Binder,Currency}Controller` | Web routes `ptcg.packs.*`, `ptcg.binder`, `ptcg.currency.claim-daily` |
| Reward | `Reward\Http\Controllers\XLocalListeningSessionController` etc. | `api/v1` (session-auth) listening session APIs + admin ledger/levels/sessions/settings |
| Profile | `Profile\Http\Controllers\XLocalProfile{,Settings}Controller` | Web routes for unified profile and profile settings |

## Dependency Analysis
The API components depend on services and DTOs to ensure separation of concerns and consistent payloads.

```mermaid
classDiagram
class PublicApiController {
+getMetadata(stationId)
+getHealth(stationId)
}
class MetadataService {
+fetchMetadata(stationId)
+refreshMetadata(stationId)
}
class HealthService {
+checkHealth(stationId)
+getLatency(stationId)
}
class MetadataInfo {
+title
+artist
+album
+artworkUrl
+updatedAt
}
class ListenersInfo {
+currentListeners
+peakListeners
+avgListeners
+timestamp
}
PublicApiController --> MetadataService : "uses"
PublicApiController --> HealthService : "uses"
MetadataService --> MetadataInfo : "returns"
HealthService --> ListenersInfo : "returns"
```

**Diagram sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [modules/Radio/DTO/ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)

**Section sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [modules/Radio/DTO/ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)

## Performance Considerations
- Cache metadata responses where possible to reduce load.
- Use background jobs for heavy operations like discovery and metadata refresh.
- Implement pagination and filtering for list endpoints.
- Monitor latency and health metrics to detect bottlenecks.
- Configure rate limiting to protect against abuse.

## Troubleshooting Guide
Common issues and resolutions:
- 404 Not Found: Verify station ID and route correctness.
- 401 Unauthorized: Ensure proper API key or session is provided.
- 403 Forbidden: Check permissions and roles.
- 429 Too Many Requests: Reduce request frequency or adjust rate limits.
- 500 Internal Server Error: Inspect logs and service health.

Debugging steps:
- Enable detailed logging for API requests.
- Validate inputs using request validators.
- Test endpoints with curl or Postman.
- Monitor SSE connections for dropped events.

**Section sources**
- [config/app.php](file://config/app.php)

## Conclusion
Stream XLocal’s API provides robust endpoints for station management, public data access, and partner analytics. Real-time updates via SSE enable responsive UIs, while structured DTOs and services ensure consistency and maintainability. Follow the authentication, rate limiting, and security guidelines to integrate safely and efficiently.

## Appendices

### Authentication and Authorization
- API Keys: Include in headers for authenticated endpoints.
- Roles: Admin and Partner roles restrict access to specific routes.
- CORS: Configure allowed origins and methods for browser clients.

**Section sources**
- [config/app.php](file://config/app.php)

### Versioning Strategy
- Use URL prefixes like /api/v1 for major versions.
- Deprecate old versions with clear migration guides.

**Section sources**
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)

### Input Validation and Error Responses
- Validate all inputs at controller boundaries.
- Return standardized error objects with codes and messages.

**Section sources**
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)

### Client Implementation Guidelines
- Use SSE for live updates; reconnect on disconnect.
- Implement retry logic with exponential backoff.
- Cache static data locally to reduce network calls.

**Section sources**
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)