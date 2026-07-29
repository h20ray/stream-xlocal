# REST API Endpoints

<cite>
**Referenced Files in This Document**
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
- [modules/Radio/Http/Controllers/Admin/StationCategoryController.php](file://modules/Radio/Http/Controllers/Admin/StationCategoryController.php)
- [modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [modules/Radio/Http/Controllers/Admin/StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [modules/Radio/Http/Controllers/Admin/StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)
- [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/RouteAliasController.php](file://app/Http/Controllers/RouteAliasController.php)
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Models/RouteAlias.php](file://app/Models/RouteAlias.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [lang/en/validation.php](file://lang/en/validation.php)
- [lang/en/pagination.php](file://lang/en/pagination.php)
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
This document provides comprehensive REST API documentation for Stream XLocal’s HTTP endpoints. It covers station management, user administration, settings configuration, and public data access. Authentication is implemented using Laravel Fortify sessions and supports API tokens via Sanctum where applicable. The documentation includes route definitions, request/response schemas, validation rules, pagination, filtering, sorting, rate limiting, CORS, and security considerations.

## Project Structure
The application uses a modular architecture with feature modules (e.g., Radio, Banner) that register their own routes and controllers. Core web routes are defined under the routes directory, while module-specific API routes are registered within each module. Controllers are organized by domain and role (Admin, Front, Partner). Middleware enforces installation state, authentication, and authorization policies.

```mermaid
graph TB
subgraph "Routes"
RWeb["routes/web.php"]
RAdmin["routes/admin.php"]
RSettings["routes/settings.php"]
RApiRadio["modules/Radio/Routes/api.php"]
end
subgraph "Controllers"
CPublic["PublicApiController"]
CFrontRadio["Front/RadioController"]
CFrontMeta["Front/MetadataController"]
CFrontLyrics["Front/LyricsController"]
CFrontArtwork["Front/ArtworkProxyController"]
CFrontSongReq["Front/SongRequestController"]
CAdminRadio["Admin/RadioController"]
CAdminRadioSet["Admin/RadioSettingsController"]
CAdminCat["Admin/StationCategoryController"]
CAdminDisc["Admin/StationDiscoveryController"]
CAdminIE["Admin/StationImportExportController"]
CAdminLyrics["Admin/StationLyricsController"]
CAdminMon["Admin/StationMonitoringController"]
CInstall["InstallController"]
CPWA["PwaController"]
CRAS["RouteAliasController"]
end
subgraph "Middleware"
MAdmin["EnsureUserIsAdmin"]
MStaff["EnsureUserIsStaff"]
MRadioMgr["EnsureUserIsRadioManager"]
MInstalled["RedirectIfNotInstalled"]
MHInertia["HandleInertiaRequests"]
end
subgraph "Auth & Config"
CFGFortify["config/fortify.php"]
CFGSession["config/session.php"]
CFGAuth["config/auth.php"]
FSP["app/Providers/FortifyServiceProvider.php"]
end
RWeb --> CFrontRadio
RWeb --> CFrontMeta
RWeb --> CFrontLyrics
RWeb --> CFrontArtwork
RWeb --> CFrontSongReq
RWeb --> CInstall
RWeb --> CPWA
RWeb --> CRAS
RAdmin --> CAdminRadio
RAdmin --> CAdminRadioSet
RAdmin --> CAdminCat
RAdmin --> CAdminDisc
RAdmin --> CAdminIE
RAdmin --> CAdminLyrics
RAdmin --> CAdminMon
RApiRadio --> CPublic
RWeb --> MHInertia
RAdmin --> MAdmin
RAdmin --> MStaff
RAdmin --> MRadioMgr
RWeb --> MInstalled
CFGFortify --> FSP
CFGSession --> FSP
CFGAuth --> FSP
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
- [modules/Radio/Http/Controllers/Admin/StationCategoryController.php](file://modules/Radio/Http/Controllers/Admin/StationCategoryController.php)
- [modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [modules/Radio/Http/Controllers/Admin/StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [modules/Radio/Http/Controllers/Admin/StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)
- [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/RouteAliasController.php](file://app/Http/Controllers/RouteAliasController.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)

**Section sources**
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)

## Core Components
- Authentication: Laravel Fortify provides session-based authentication flows (login, logout, registration, password reset, two-factor). API token support is available through Sanctum if enabled in configuration.
- Authorization: Role-based middleware guards admin-only routes and radio management capabilities.
- Modules: The Radio module exposes both front-facing public endpoints and admin endpoints for station management.
- Settings: Global and theme-related settings are managed via dedicated controllers and models.

Key implementation references:
- Fortify configuration and service provider setup
- Session configuration for cookie-based auth
- Auth guard configuration
- Admin and staff middleware for authorization

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)

## Architecture Overview
The API follows a layered approach:
- Routes define URL patterns and map to controllers.
- Controllers handle requests, validate inputs, and delegate to services/models.
- Models represent entities such as User, Setting, and RouteAlias.
- Middleware enforces installation checks, authentication, and authorization.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Router as "Laravel Router"
participant MW as "Middleware"
participant Controller as "Controller"
participant Service as "Service/Model"
participant DB as "Database"
Client->>Router : "HTTP Request"
Router->>MW : "Apply Middleware (auth, roles)"
MW-->>Router : "Authenticated/Authorized"
Router->>Controller : "Dispatch Action"
Controller->>Service : "Business Logic"
Service->>DB : "Query/Write"
DB-->>Service : "Data"
Service-->>Controller : "Result DTO/Resource"
Controller-->>Client : "JSON Response"
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Detailed Component Analysis

### Authentication and Sessions (Fortify)
- Login/logout, registration, password reset, and two-factor challenge flows are provided by Fortify.
- Session-based authentication uses cookies configured in session settings.
- API token usage can be supported via Sanctum; ensure it is enabled and configured.

Typical behaviors:
- POST /api/login or /login (depending on Fortify configuration) returns JSON when requested via XHR/AJAX.
- POST /logout clears the session.
- Password reset flow involves email verification and token exchange.

Headers and payloads:
- Content-Type: application/json for AJAX requests.
- CSRF protection applies to session-based requests.

Status codes:
- 200 OK on success.
- 422 Unprocessable Entity for validation errors.
- 401 Unauthorized for invalid credentials.

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)

### Public Data Access (Radio Module - Front)
Endpoints exposed to the public for radio operations:
- GET /api/radio/stations — List stations with optional filters and pagination.
- GET /api/radio/stations/{id} — Retrieve a specific station.
- GET /api/radio/stations/{id}/metadata — Get current metadata for a station.
- GET /api/radio/stations/{id}/lyrics — Fetch lyrics for the current track.
- GET /api/radio/artwork/{hash} — Proxy artwork by hash.
- POST /api/radio/stations/{id}/requests — Submit a song request.

Authentication:
- No authentication required for read endpoints.
- Song requests may require rate limiting and optional CAPTCHA depending on configuration.

Request parameters:
- Pagination: page, per_page.
- Filtering: category, city, status.
- Sorting: sort_by, sort_order.

Response format:
- Paginated list responses include data array and meta information.
- Single resource responses return a JSON object representing the entity.

Example response fields:
- id, name, url, logo_url, category, city, status, listeners, now_playing.

Error handling:
- 404 Not Found for missing resources.
- 422 Unprocessable Entity for invalid input.

**Section sources**
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [modules/Radio/Http/Controllers/Front/LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [modules/Radio/Http/Controllers/Front/SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)

### Station Management (Admin)
Admin endpoints for managing radio stations and related resources:
- GET /admin/api/stations — List all stations (paginated).
- POST /admin/api/stations — Create a new station.
- GET /admin/api/stations/{id} — Show station details.
- PUT /admin/api/stations/{id} — Update station.
- DELETE /admin/api/stations/{id} — Delete station.
- GET /admin/api/stations/{id}/categories — List categories for a station.
- POST /admin/api/stations/{id}/categories — Add category.
- PUT /admin/api/stations/{id}/categories/{catId} — Update category.
- DELETE /admin/api/stations/{id}/categories/{catId} — Remove category.
- POST /admin/api/stations/discover — Discover stations from external sources.
- POST /admin/api/stations/import — Import stations from file or feed.
- GET /admin/api/stations/{id}/lyrics — Manage lyrics cache.
- GET /admin/api/stations/{id}/monitoring — Health and monitoring info.

Authorization:
- Requires authenticated user with admin or radio manager role.
- Enforced via middleware EnsureUserIsAdmin and EnsureUserIsRadioManager.

Validation:
- Input validated via Form Requests (e.g., CreateStationRequest, UpdateStationRequest).
- Common constraints: non-empty strings, valid URLs, numeric IDs, enum values.

Pagination and filtering:
- Supports page, per_page, search, status, category_id, city.

Sorting:
- sort_by: name, created_at, updated_at, listeners.
- sort_order: asc, desc.

Responses:
- Standard paginated lists with data and meta.
- Resource objects include full station attributes and relationships.

Errors:
- 403 Forbidden for unauthorized access.
- 422 Unprocessable Entity for validation failures.
- 404 Not Found for missing resources.

**Section sources**
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/StationCategoryController.php](file://modules/Radio/Http/Controllers/Admin/StationCategoryController.php)
- [modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [modules/Radio/Http/Controllers/Admin/StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [modules/Radio/Http/Controllers/Admin/StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)
- [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)

### User Administration (Admin)
Endpoints for managing users:
- GET /admin/api/users — List users (paginated).
- POST /admin/api/users — Create a new user.
- GET /admin/api/users/{id} — Show user details.
- PUT /admin/api/users/{id} — Update user profile and roles.
- DELETE /admin/api/users/{id} — Delete user.

Authorization:
- Requires admin role.

Validation:
- Email uniqueness, password strength, role enums.

Pagination and filtering:
- page, per_page, search by name/email, role filter.

Sorting:
- sort_by: name, email, created_at.
- sort_order: asc, desc.

**Section sources**
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)

### Settings Configuration
Global and theme settings endpoints:
- GET /admin/api/settings/general — Get general settings.
- PUT /admin/api/settings/general — Update general settings.
- GET /admin/api/settings/theme — Get theme settings.
- PUT /admin/api/settings/theme — Update theme settings.
- GET /admin/api/settings/pwa — Get PWA settings.
- PUT /admin/api/settings/pwa — Update PWA settings.

Authorization:
- Requires admin role.

Validation:
- Keys and values validated against allowed config schema.

**Section sources**
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

### Public API Entry Point
A centralized public API controller may expose additional endpoints or act as a facade for cross-cutting concerns:
- GET /api/public/info — System info and capabilities.
- GET /api/public/version — Application version.

Authentication:
- Public access without credentials.

**Section sources**
- [modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)

### Installation and PWA Utilities
- GET /install — Installation wizard entry point.
- GET /pwa/sw.js — Service worker for PWA.
- GET /route-alias/{alias} — Resolve route alias to target URL.

These endpoints are typically used during setup and client-side integration.

**Section sources**
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/RouteAliasController.php](file://app/Http/Controllers/RouteAliasController.php)

### Conceptual Overview
The following diagram illustrates a typical request lifecycle for listing stations with filtering and pagination:

```mermaid
flowchart TD
Start(["Client Request"]) --> Parse["Parse Query Params<br/>page, per_page, filters, sort"]
Parse --> Validate{"Valid Input?"}
Validate --> |No| Err422["Return 422 Validation Errors"]
Validate --> |Yes| LoadStations["Load Stations with Filters"]
LoadStations --> ApplySort["Apply Sorting"]
ApplySort --> Paginate["Paginate Results"]
Paginate --> BuildResponse["Build JSON Response"]
BuildResponse --> End(["Return 200 OK"])
Err422 --> End
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Dependency Analysis
The API depends on several core components:
- Fortify for authentication flows.
- Session configuration for cookie-based auth.
- Auth guards for role-based authorization.
- Middleware for installation checks and role enforcement.
- Models for data persistence (User, Setting, RouteAlias).

```mermaid
graph LR
Fortify["Fortify Provider"] --> Auth["Auth Guards"]
Session["Session Config"] --> Fortify
Auth --> MWAdmin["EnsureUserIsAdmin"]
Auth --> MWStaff["EnsureUserIsStaff"]
Auth --> MWRadioMgr["EnsureUserIsRadioManager"]
MWAdmin --> AdminRoutes["Admin Routes"]
MWStaff --> AdminRoutes
MWRadioMgr --> AdminRoutes
Models["Models (User, Setting, RouteAlias)"] --> Controllers["Controllers"]
Controllers --> Responses["JSON Responses"]
```

**Diagram sources**
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Models/RouteAlias.php](file://app/Models/RouteAlias.php)

**Section sources**
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Models/RouteAlias.php](file://app/Models/RouteAlias.php)

## Performance Considerations
- Use pagination for list endpoints to limit payload size.
- Cache frequently accessed metadata and artwork proxies.
- Optimize database queries with selective columns and indexes.
- Enable compression at the reverse proxy level.
- Avoid heavy computations in request handlers; offload to jobs where possible.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- 401 Unauthorized: Ensure session is active or provide valid API token. Check CSRF headers for session-based requests.
- 403 Forbidden: Verify user roles and middleware assignments. Confirm admin or radio manager permissions.
- 422 Unprocessable Entity: Inspect validation error messages returned in the response body.
- 404 Not Found: Confirm resource existence and correct ID formatting.
- Rate Limiting: If encountering 429 Too Many Requests, reduce request frequency or adjust limits in configuration.

Validation messages and pagination language are localized; check language files for custom messages.

**Section sources**
- [lang/en/validation.php](file://lang/en/validation.php)
- [lang/en/pagination.php](file://lang/en/pagination.php)

## Conclusion
Stream XLocal’s REST API provides robust endpoints for station management, user administration, settings configuration, and public data access. Authentication relies on Fortify sessions with optional API token support. Authorization is enforced via role-based middleware. The API supports pagination, filtering, and sorting for efficient data retrieval. Proper configuration of rate limiting, CORS, and security headers is recommended for production deployments.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Authentication Requirements
- Session-based login/logout via Fortify.
- API tokens via Sanctum (if enabled).
- CSRF protection for session-based requests.

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)

### CORS Configuration
- Configure allowed origins, methods, and headers in application configuration.
- Ensure preflight requests are handled correctly for cross-origin clients.

[No sources needed since this section provides general guidance]

### Rate Limiting Policies
- Default rate limits apply to unauthenticated and authenticated requests.
- Adjust limits per endpoint as needed for public vs admin APIs.

[No sources needed since this section provides general guidance]

### Security Considerations
- Enforce HTTPS in production.
- Use strong password policies and two-factor authentication.
- Restrict admin endpoints to trusted IPs if necessary.
- Regularly update dependencies and monitor for vulnerabilities.

[No sources needed since this section provides general guidance]