# Partner API

<cite>
**Referenced Files in This Document**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [web.php](file://modules/Radio/Routes/web.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)
- [fortify.php](file://config/fortify.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [CategoryResource.php](file://modules/Radio/Http/Resources/CategoryResource.php)
- [CollectionResource.php](file://modules/Radio/Http/Resources/CollectionResource.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
</cite>

## Table of Contents
1. Introduction
2. Project Structure
3. Core Components
4. Architecture Overview
5. Detailed Component Analysis
6. Dependency Analysis
7. Performance Considerations
8. Troubleshooting Guide
9. Conclusion
10. Appendices

## Introduction
This document provides comprehensive Partner API documentation for station operators and partners accessing specialized endpoints. It covers partner-specific routes for dashboard data, analytics reporting, branding management, and station monitoring. Authentication methods using partner-specific tokens or session-based access are explained, along with endpoints for retrieving listener statistics, performance metrics, revenue reports, and operational insights. Request/response schemas for analytics queries, date range filtering, and data export formats are detailed. The document also explains partner role permissions, data isolation between partners, and access control mechanisms. Practical examples for common partner workflows like generating reports, monitoring station health, and managing partner-specific settings are included. Rate limiting, data retention policies, and partner-specific security considerations are addressed.

## Project Structure
The Partner API is implemented within the Radio module. Key areas include:
- Routes: partner-specific route definitions and shared API/web routes
- Controllers: partner-facing controllers (e.g., dashboard)
- Services: business logic for health checks, metadata, and provider integrations
- Models: analytics, health logs, song history, and station entities
- Resources: response shaping for consistent API payloads
- DTOs: structured data transfer objects for internal processing
- Jobs: background tasks for health checks and metadata updates

```mermaid
graph TB
subgraph "Radio Module"
R_Partner["Routes/partner.php"]
R_API["Routes/api.php"]
R_Web["Routes/web.php"]
R_Front["Routes/front.php"]
C_PartCtrl["Controllers/Partner/PartnerDashboardController.php"]
S_Health["Services/HealthService.php"]
S_Station["Services/StationService.php"]
S_Meta["Services/MetadataService.php"]
S_ProvMgr["Services/ProviderManager.php"]
M_Analytics["Models/RadioStationAnalytics.php"]
M_Health["Models/RadioStationHealthLog.php"]
M_History["Models/RadioSongHistory.php"]
J_HC["Jobs/HealthCheckJob.php"]
J_HCS["Jobs/HealthCheckStationJob.php"]
D_Listeners["DTO/ListenersInfo.php"]
D_Health["DTO/HealthInfo.php"]
Res_Stn["Resources/StationResource.php"]
Res_Hist["Resources/SongHistoryResource.php"]
Res_Cat["Resources/CategoryResource.php"]
Res_Coll["Resources/CollectionResource.php"]
Res_Promo["Resources/PromotionResource.php"]
Res_Image["Resources/ImageResource.php"]
end
R_Partner --> C_PartCtrl
C_PartCtrl --> S_Health
C_PartCtrl --> S_Station
C_PartCtrl --> S_Meta
C_PartCtrl --> S_ProvMgr
S_Health --> M_Health
S_Station --> M_Analytics
S_Station --> M_History
S_Meta --> M_Analytics
S_ProvMgr --> M_Analytics
S_Health --> J_HC
S_Health --> J_HCS
C_PartCtrl --> Res_Stn
C_PartCtrl --> Res_Hist
C_PartCtrl --> Res_Cat
C_PartCtrl --> Res_Coll
C_PartCtrl --> Res_Promo
C_PartCtrl --> Res_Image
C_PartCtrl --> D_Listeners
C_PartCtrl --> D_Health
```

**Diagram sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [CategoryResource.php](file://modules/Radio/Http/Resources/CategoryResource.php)
- [CollectionResource.php](file://modules/Radio/Http/Resources/CollectionResource.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [web.php](file://modules/Radio/Routes/web.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

## Core Components
- Partner Dashboard Controller: Provides partner-facing endpoints for dashboard data, analytics summaries, branding assets, and monitoring status.
- Health Service: Aggregates health information from providers and persists health logs; supports scheduled jobs for periodic checks.
- Station Service: Centralizes station operations including analytics retrieval, history queries, and resource formatting.
- Metadata Service: Manages metadata enrichment and caching to support analytics and branding resources.
- Provider Manager: Coordinates external provider integrations (e.g., streaming backends) used by health and metadata services.
- Analytics Model: Stores aggregated analytics metrics for stations over time.
- Health Log Model: Records health check results and latency measurements.
- Song History Model: Tracks played tracks for listener statistics and reporting.
- Resources: Shape responses consistently across endpoints (stations, history, categories, collections, promotions, images).
- DTOs: Structured data for listeners info and health info passed between components.

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [CategoryResource.php](file://modules/Radio/Http/Resources/CategoryResource.php)
- [CollectionResource.php](file://modules/Radio/Http/Resources/CollectionResource.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)

## Architecture Overview
The Partner API follows a layered architecture:
- Routing layer defines partner-specific routes under a dedicated namespace.
- Controllers handle HTTP requests, validate inputs, and orchestrate service calls.
- Services encapsulate business logic, interact with models, and coordinate jobs.
- Models represent persistent data (analytics, health logs, song history).
- Resources standardize response structures.
- DTOs carry structured data between layers.
- Middleware enforces authentication and authorization for partner access.

```mermaid
sequenceDiagram
participant Client as "Partner Client"
participant Router as "Routes/partner.php"
participant Ctrl as "PartnerDashboardController"
participant HSvc as "HealthService"
participant Svc as "StationService"
participant Meta as "MetadataService"
participant Prov as "ProviderManager"
participant Anl as "RadioStationAnalytics"
participant HLog as "RadioStationHealthLog"
participant Hist as "RadioSongHistory"
participant Res as "Resources/*"
Client->>Router : "GET /partner/dashboard/analytics?from=&to="
Router->>Ctrl : "Dispatch to controller"
Ctrl->>Svc : "fetch analytics(date_range)"
Svc->>Anl : "query aggregated metrics"
Anl-->>Svc : "metrics dataset"
Ctrl->>HSvc : "get health summary"
HSvc->>HLog : "read recent health logs"
HLog-->>HSvc : "health records"
Ctrl->>Meta : "resolve branding assets"
Meta->>Prov : "fetch provider metadata"
Prov-->>Meta : "metadata payload"
Ctrl->>Res : "shape response"
Res-->>Client : "JSON dashboard payload"
```

**Diagram sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [CategoryResource.php](file://modules/Radio/Http/Resources/CategoryResource.php)
- [CollectionResource.php](file://modules/Radio/Http/Resources/CollectionResource.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)

## Detailed Component Analysis

### Partner Dashboard Controller
Responsibilities:
- Expose partner dashboard endpoints for analytics, branding, and monitoring.
- Validate request parameters (date ranges, filters).
- Aggregate data via services and format responses using resources.
- Enforce partner-specific access controls.

Key behaviors:
- Date range filtering for analytics queries.
- Listener statistics retrieval from song history and analytics models.
- Health summary aggregation from health logs and provider checks.
- Branding asset resolution through metadata and provider manager.

```mermaid
classDiagram
class PartnerDashboardController {
+dashboard()
+analytics(from, to)
+monitoring()
+branding()
}
class HealthService {
+getSummary()
+checkStations()
}
class StationService {
+getAnalytics(from, to)
+getListenerStats(from, to)
}
class MetadataService {
+resolveAssets()
}
class ProviderManager {
+integrate()
}
class RadioStationAnalytics
class RadioStationHealthLog
class RadioSongHistory
class StationResource
class SongHistoryResource
class CategoryResource
class CollectionResource
class PromotionResource
class ImageResource
PartnerDashboardController --> HealthService : "uses"
PartnerDashboardController --> StationService : "uses"
PartnerDashboardController --> MetadataService : "uses"
PartnerDashboardController --> ProviderManager : "uses"
StationService --> RadioStationAnalytics : "reads"
StationService --> RadioSongHistory : "reads"
HealthService --> RadioStationHealthLog : "reads/writes"
PartnerDashboardController --> StationResource : "shapes"
PartnerDashboardController --> SongHistoryResource : "shapes"
PartnerDashboardController --> CategoryResource : "shapes"
PartnerDashboardController --> CollectionResource : "shapes"
PartnerDashboardController --> PromotionResource : "shapes"
PartnerDashboardController --> ImageResource : "shapes"
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [CategoryResource.php](file://modules/Radio/Http/Resources/CategoryResource.php)
- [CollectionResource.php](file://modules/Radio/Http/Resources/CollectionResource.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)

### Authentication and Authorization
Authentication:
- Session-based access via Laravel session configuration and Fortify integration.
- Token-based access can be configured through auth guard settings.

Authorization:
- Role-based middleware ensures only authorized users (staff/admin/partner roles) access partner endpoints.
- Data isolation is enforced at the service/model level by scoping queries to partner-owned stations.

Relevant configuration and middleware:
- Auth configuration and guards
- Session configuration
- Fortify settings for login flows
- Staff/admin middleware for access control

**Section sources**
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)
- [fortify.php](file://config/fortify.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)

### Analytics Reporting Endpoints
Endpoints:
- GET /partner/dashboard/analytics
  - Query parameters: from, to, granularity (day/hour), station_id (optional)
  - Response schema: aggregated metrics (listeners, plays, unique visitors), time series data, summary totals
- GET /partner/listener-stats
  - Query parameters: from, to, station_id, top_n
  - Response schema: listener counts, peak times, geographic distribution (if available)
- GET /partner/revenue-reports
  - Query parameters: from, to, currency, station_id
  - Response schema: revenue totals, breakdown by source, tax adjustments

Data sources:
- RadioStationAnalytics model for aggregated metrics
- RadioSongHistory model for play counts and listener patterns
- StationService for query orchestration and filtering

Export formats:
- JSON default
- CSV export via query parameter (format=csv)

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)

### Branding Management Endpoints
Endpoints:
- GET /partner/branding/assets
  - Response schema: logos, banners, cover images with URLs and metadata
- POST /partner/branding/assets
  - Payload: multipart/form-data with image files and metadata
  - Response schema: uploaded asset references and thumbnails
- PUT /partner/branding/assets/{id}
  - Payload: updated metadata (alt text, ordering)
  - Response schema: updated asset details

Data sources:
- MetadataService for asset resolution
- ProviderManager for external storage/backends
- ImageResource for consistent image metadata responses

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)

### Station Monitoring Endpoints
Endpoints:
- GET /partner/monitoring/status
  - Response schema: current health status, uptime indicators, provider connectivity
- GET /partner/monitoring/logs
  - Query parameters: from, to, severity
  - Response schema: health log entries with timestamps and latency metrics
- POST /partner/monitoring/check-now
  - Triggers immediate health checks across providers

Data sources:
- HealthService for aggregating health info
- RadioStationHealthLog model for persisted logs
- HealthCheckJob and HealthCheckStationJob for background checks

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)

### Operational Insights Endpoints
Endpoints:
- GET /partner/insights/trends
  - Query parameters: from, to, metric (listeners, plays, revenue)
  - Response schema: trend lines, anomalies, comparative periods
- GET /partner/insights/performance
  - Query parameters: station_id, window
  - Response schema: performance KPIs, error rates, latency percentiles

Data sources:
- StationService for KPI computation
- RadioStationAnalytics model for historical trends
- MetadataService for contextual enrichment

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

### Request/Response Schemas
Common query parameters:
- from: ISO 8601 datetime start
- to: ISO 8601 datetime end
- station_id: integer identifier for station scoping
- granularity: day|hour for time series aggregation
- format: json|csv for export

Response structure:
- data: primary payload object or array
- meta: pagination, filters applied, generation timestamp
- errors: validation or processing errors

Examples:
- Analytics query returns time series arrays and summary totals
- Monitoring logs return structured health events with severity levels
- Branding assets return image metadata and URLs

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [CategoryResource.php](file://modules/Radio/Http/Resources/CategoryResource.php)
- [CollectionResource.php](file://modules/Radio/Http/Resources/CollectionResource.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)

### Partner Role Permissions and Data Isolation
Permissions:
- Partner roles scoped to specific stations or station groups
- Staff/admin roles have broader access across all stations
- Middleware enforces role-based access before controller execution

Data isolation:
- Service-layer scoping ensures partners only see their own data
- Queries filter by partner_id or station ownership
- Audit logs track access for compliance

**Section sources**
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

### Practical Workflows
- Generating Reports:
  - Call analytics endpoint with date range and granularity
  - Export to CSV if needed
  - Parse response data for visualization
- Monitoring Station Health:
  - Retrieve current status and recent logs
  - Trigger immediate checks if anomalies detected
  - Review latency and provider connectivity
- Managing Partner Settings:
  - Update branding assets via upload endpoint
  - Verify changes reflected in asset listing
  - Ensure metadata consistency across platforms

[No sources needed since this section provides general guidance]

## Dependency Analysis
Component dependencies:
- PartnerDashboardController depends on HealthService, StationService, MetadataService, ProviderManager
- Services depend on Models (analytics, health logs, song history)
- Jobs invoked by services for asynchronous health checks
- Resources shape outputs for consistent API contracts

```mermaid
graph TB
Ctrl["PartnerDashboardController"] --> HSvc["HealthService"]
Ctrl --> Svc["StationService"]
Ctrl --> Meta["MetadataService"]
Ctrl --> Prov["ProviderManager"]
HSvc --> HLog["RadioStationHealthLog"]
Svc --> Anl["RadioStationAnalytics"]
Svc --> Hist["RadioSongHistory"]
Meta --> Prov
HSvc --> JHC["HealthCheckJob"]
HSvc --> JHCS["HealthCheckStationJob"]
Ctrl --> Res["Resources/*"]
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [SongHistoryResource.php](file://modules/Radio/Http/Resources/SongHistoryResource.php)
- [CategoryResource.php](file://modules/Radio/Http/Resources/CategoryResource.php)
- [CollectionResource.php](file://modules/Radio/Http/Resources/CollectionResource.php)
- [PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [ImageResource.php](file://modules/Radio/Http/Resources/ImageResource.php)

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [web.php](file://modules/Radio/Routes/web.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

## Performance Considerations
- Use date range filters to limit query scope and reduce payload size
- Prefer hourly granularity for large datasets; daily for long-term trends
- Cache frequently accessed branding assets and metadata where appropriate
- Offload heavy health checks to background jobs to avoid blocking requests
- Implement pagination for large result sets (logs, history)
- Monitor database query performance and add indexes for filtered columns

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues:
- Authentication failures: verify session/token validity and role permissions
- Unauthorized access: ensure partner role includes required scopes
- Missing data: confirm date range overlaps with stored analytics/history
- Health check timeouts: review provider connectivity and job queue status
- Asset upload errors: validate file types and sizes; check storage backend

Debugging steps:
- Inspect request parameters and response errors
- Check health logs for recent failures and latency spikes
- Review job queues for pending or failed health checks
- Validate middleware configuration for partner access

**Section sources**
- [partner.php](file://modules/Radio/Routes/partner.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)

## Conclusion
The Partner API provides a robust set of endpoints for station operators and partners to access dashboard data, analytics, branding assets, and monitoring information. With clear authentication and authorization mechanisms, well-defined request/response schemas, and scalable service-layer design, partners can efficiently generate reports, monitor station health, and manage branding. Adhering to best practices for rate limiting, data retention, and security ensures reliable and secure operations.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Rate Limiting
- Apply per-partner rate limits based on token or session identity
- Return standard rate limit headers and informative error responses when exceeded
- Consider adaptive throttling for heavy analytics exports

[No sources needed since this section provides general guidance]

### Data Retention Policies
- Analytics: retain daily aggregates for 12 months, hourly for 30 days
- Health logs: retain for 90 days with archival options
- Song history: retain for 12 months with anonymization after retention period

[No sources needed since this section provides general guidance]

### Security Considerations
- Enforce HTTPS for all partner endpoints
- Validate and sanitize all inputs
- Scope data access strictly by partner ownership
- Log access attempts and sensitive operations for auditability

[No sources needed since this section provides general guidance]