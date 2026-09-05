# Administrative Dashboard

<cite>
**Referenced Files in This Document**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [resources/js/pages/admin/users/Create.vue](file://resources/js/pages/admin/users/Create.vue)
- [resources/js/pages/admin/users/Edit.vue](file://resources/js/pages/admin/users/Edit.vue)
- [resources/js/pages/admin/users/Index.vue](file://resources/js/pages/admin/users/Index.vue)
- [routes/web.php](file://routes/web.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [modules/Radio/Http/Controllers/Admin/StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [modules/Radio/Http/Controllers/Admin/RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Models/RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [modules/Radio/Models/RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Actions/UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [modules/Radio/Actions/DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Events/StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [modules/Radio/Events/StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [modules/Radio/Events/StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [modules/Radio/Events/StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)
- [modules/Radio/Database/Migrations/2026_07_15_310000_seed_default_demo_station.php](file://modules/Radio/Database/Migrations/2026_07_15_310000_seed_default_demo_station.php)
- [modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php](file://modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php)
- [modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)
- [modules/Radio/Http/Resources/PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [modules/Radio/Models/RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [resources/js/pages/partner/Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [resources/js/pages/partner/Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [resources/js/pages/partner/Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [resources/js/pages/partner/Media.vue](file://resources/js/pages/partner/Media.vue)
- [resources/js/pages/partner/Team.vue](file://resources/js/pages/partner/Team.vue)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)
- [resources/js/pages/admin/settings/General.vue](file://resources/js/pages/admin/settings/General.vue)
- [resources/js/pages/admin/settings/Theme.vue](file://resources/js/pages/admin/settings/Theme.vue)
- [resources/js/pages/admin/settings/Pwa.vue](file://resources/js/pages/admin/settings/Pwa.vue)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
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
This document explains the administrative dashboard system with a focus on:
- User management for creating, editing, and monitoring accounts with role assignments and activity logging
- Radio station administration tools including bulk operations, health monitoring dashboards, and performance analytics
- Partner dashboard for station operators to manage branding, view analytics, and control promotional content
- System settings interface for global configuration, theme customization, and maintenance operations
- Practical examples for extending admin interfaces, creating custom reports, and implementing automated workflows
- Security considerations for administrative access, audit logging, and data export capabilities

## Project Structure
The administrative dashboard spans multiple modules and layers:
- Admin routes and controllers under app/Http/Controllers/Admin and routes/admin.php
- Radio module under modules/Radio with its own controllers, services, models, jobs, events, and migrations
- Partner dashboard under modules/Radio/Http/Controllers/Partner and resources/js/pages/partner
- Settings controllers and views under app/Http/Controllers/Admin and resources/js/pages/admin/settings
- Middleware enforcing admin roles and installation state

```mermaid
graph TB
subgraph "Admin"
AR["routes/admin.php"]
AC["Admin Controllers<br/>UserController, GeneralSettingsController,<br/>ThemeSettingsController, PwaSettingsController"]
AMW["Middleware<br/>EnsureUserIsAdmin, EnsureUserIsStaff,<br/>EnsureUserIsRadioManager"]
end
subgraph "Radio Module"
RR["modules/Radio/Http/Controllers/Admin/*"]
RS["services: HealthService, StationService"]
RM["models: RadioStation, HealthLog, Analytics"]
RJ["jobs: HealthCheckJob, DiscoverStationJob"]
RE["events: StationCreated/Updated/Deleted,<br/>StationStatusChanged, StationHealthUpdated"]
end
subgraph "Partner"
PC["modules/Radio/Http/Controllers/Partner/PartnerDashboardController"]
PV["resources/js/pages/partner/*"]
end
subgraph "Settings"
SC["Admin Settings Controllers"]
SV["resources/js/pages/admin/settings/*"]
SM["Models/Setting, Services/ThemeService"]
end
AR --> AC
AC --> AMW
AC --> RR
RR --> RS
RS --> RM
RR --> RJ
RJ --> RE
PC --> PV
SC --> SM
SC --> SV
```

**Diagram sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

**Section sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

## Core Components
- User Management
  - Admin controller and requests handle creation, updates, and validation for users.
  - Role-based middleware restricts access to admin-only areas.
  - Frontend pages provide create, edit, and index views for user administration.
- Radio Administration
  - Controllers orchestrate CRUD, discovery, monitoring, import/export, and settings.
  - Services encapsulate business logic (health checks, station lifecycle).
  - Jobs perform background tasks like health checks and metadata discovery.
  - Events capture key lifecycle moments for notifications and auditing.
- Partner Dashboard
  - Dedicated controller serves partner-specific endpoints.
  - Pages cover overview, branding, analytics, media, and team management.
- System Settings
  - Controllers manage general, theme, and PWA settings.
  - Models and services persist and apply configuration changes.
  - Frontend pages render forms and previews for settings.

**Section sources**
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

## Architecture Overview
The admin dashboard follows a layered architecture:
- Routing layer defines admin, radio, and partner routes.
- Controllers coordinate requests, validate inputs, and delegate to services/actions.
- Services implement domain logic; actions encapsulate complex operations.
- Jobs run asynchronous tasks (health checks, discovery).
- Events emit lifecycle signals consumed by listeners and notifications.
- Models represent persistent entities; migrations define schema evolution.
- Inertia-powered Vue pages render interactive UIs.

```mermaid
sequenceDiagram
participant U as "Admin User"
participant R as "routes/admin.php"
participant C as "UserController"
participant M as "EnsureUserIsAdmin"
participant S as "User Model"
participant V as "Vue Page (Create/Edit)"
U->>R : GET /admin/users/create
R->>M : Apply middleware
M-->>R : Allow if admin
R-->>V : Render Create page
U->>R : POST /admin/users/store
R->>C : store(request)
C->>S : create(validatedData)
S-->>C : persisted user
C-->>U : Redirect with success
```

**Diagram sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Models/User.php](file://app/Models/User.php)
- [resources/js/pages/admin/users/Create.vue](file://resources/js/pages/admin/users/Create.vue)
- [resources/js/pages/admin/users/Edit.vue](file://resources/js/pages/admin/users/Edit.vue)

## Detailed Component Analysis

### User Management Interface
- Responsibilities
  - Create new users with validated input.
  - Edit existing users and update attributes.
  - List and monitor user accounts.
  - Enforce role-based access via middleware.
- Key files
  - Controller: [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
  - Requests: [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php), [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
  - Models: [app/Models/User.php](file://app/Models/User.php), [app/UserRole.php](file://app/UserRole.php)
  - Middleware: [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php), [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php), [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
  - Routes: [routes/admin.php](file://routes/admin.php)
  - Views: [resources/js/pages/admin/users/Index.vue](file://resources/js/pages/admin/users/Index.vue), [resources/js/pages/admin/users/Create.vue](file://resources/js/pages/admin/users/Create.vue), [resources/js/pages/admin/users/Edit.vue](file://resources/js/pages/admin/users/Edit.vue)

```mermaid
classDiagram
class UserController {
+index()
+create()
+store(request)
+edit(user)
+update(request, user)
+destroy(user)
}
class UserStoreRequest {
+rules()
+messages()
}
class UserUpdateRequest {
+rules()
+messages()
}
class User {
+id
+name
+email
+role
+password_changed_at
}
class UserRole {
<<enum>>
}
class EnsureUserIsAdmin
class EnsureUserIsStaff
class EnsureUserIsRadioManager
UserController --> User : "persists"
UserController --> UserStoreRequest : "validates"
UserController --> UserUpdateRequest : "validates"
UserController --> EnsureUserIsAdmin : "protected by"
UserController --> EnsureUserIsStaff : "optional scope"
UserController --> EnsureUserIsRadioManager : "optional scope"
User --> UserRole : "uses"
```

**Diagram sources**
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)

**Section sources**
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [routes/admin.php](file://routes/admin.php)
- [resources/js/pages/admin/users/Index.vue](file://resources/js/pages/admin/users/Index.vue)
- [resources/js/pages/admin/users/Create.vue](file://resources/js/pages/admin/users/Create.vue)
- [resources/js/pages/admin/users/Edit.vue](file://resources/js/pages/admin/users/Edit.vue)

### Radio Station Administration Tools
- Capabilities
  - Bulk operations: discover stations, import/export, batch updates.
  - Health monitoring: periodic checks, latency tracking, status logs.
  - Performance analytics: metrics storage and retrieval.
  - Station lifecycle: create, update, delete via actions.
- Key files
  - Controllers: [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php), [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php), [modules/Radio/Http/Controllers/Admin/StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php), [modules/Radio/Http/Controllers/Admin/RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
  - Services: [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php), [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
  - Models: [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php), [modules/Radio/Models/RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php), [modules/Radio/Models/RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
  - Actions: [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php), [modules/Radio/Actions/UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php), [modules/Radio/Actions/DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
  - Jobs: [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php), [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
  - Events: [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php), [modules/Radio/Events/StationUpdated.php](file://modules/Radio/Events/StationUpdated.php), [modules/Radio/Events/StationDeleted.php](file://modules/Radio/Events/StationDeleted.php), [modules/Radio/Events/StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php), [modules/Radio/Events/StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
  - Notifications: [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
  - Migrations: see Appendix for schema details

```mermaid
flowchart TD
Start(["Admin triggers 'Discover'"]) --> Job["DiscoverStationJob dispatched"]
Job --> Service["StationService::discover(...)"]
Service --> Validate["ValidateStationAction"]
Validate --> Persist["CreateStationAction or UpdateStationAction"]
Persist --> Event["StationCreated/Updated event"]
Event --> Notify["Listeners/Notifications"]
Event --> Log["Audit/Logs"]
Start2(["Scheduled Health Check"]) --> HJob["HealthCheckJob"]
HJob --> HService["HealthService::check(...)"]
HService --> Save["Save RadioStationHealthLog"]
HService --> Status["Emit StationStatusChanged"]
Status --> Notify2["StationOfflineNotification if offline"]
```

**Diagram sources**
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Actions/ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Actions/UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Events/StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [modules/Radio/Events/StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Models/RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

**Section sources**
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [modules/Radio/Http/Controllers/Admin/StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [modules/Radio/Http/Controllers/Admin/RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Models/RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [modules/Radio/Models/RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Actions/UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [modules/Radio/Actions/DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Events/StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [modules/Radio/Events/StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [modules/Radio/Events/StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [modules/Radio/Events/StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

### Partner Dashboard
- Purpose
  - Provide station operators with branding management, analytics viewing, and promotional content controls.
- Key files
  - Controller: [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
  - Pages: [resources/js/pages/partner/Overview.vue](file://resources/js/pages/partner/Overview.vue), [resources/js/pages/partner/Branding.vue](file://resources/js/pages/partner/Branding.vue), [resources/js/pages/partner/Analytics.vue](file://resources/js/pages/partner/Analytics.vue), [resources/js/pages/partner/Media.vue](file://resources/js/pages/partner/Media.vue), [resources/js/pages/partner/Team.vue](file://resources/js/pages/partner/Team.vue)
  - Promotion resource and model: [modules/Radio/Http/Resources/PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php), [modules/Radio/Models/RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)

```mermaid
sequenceDiagram
participant P as "Partner Operator"
participant PR as "PartnerDashboardController"
participant PS as "StationService"
participant PM as "RadioStationPromotion"
participant PV as "Partner Pages (Branding/Analytics/Media)"
P->>PR : GET /partner/dashboard
PR-->>PV : Render Overview
P->>PR : PUT /partner/branding
PR->>PS : updateBrand(data)
PS-->>PR : updated branding
PR-->>P : Success response
P->>PR : GET /partner/analytics
PR->>PS : fetchMetrics()
PS-->>PR : analytics data
PR-->>PV : Render Analytics
P->>PR : PATCH /partner/promotions
PR->>PM : savePromotion(payload)
PM-->>PR : persisted promotion
PR-->>P : Success response
```

**Diagram sources**
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Models/RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [modules/Radio/Http/Resources/PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [resources/js/pages/partner/Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [resources/js/pages/partner/Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [resources/js/pages/partner/Media.vue](file://resources/js/pages/partner/Media.vue)

**Section sources**
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [resources/js/pages/partner/Overview.vue](file://resources/js/pages/partner/Overview.vue)
- [resources/js/pages/partner/Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [resources/js/pages/partner/Analytics.vue](file://resources/js/pages/partner/Analytics.vue)
- [resources/js/pages/partner/Media.vue](file://resources/js/pages/partner/Media.vue)
- [resources/js/pages/partner/Team.vue](file://resources/js/pages/partner/Team.vue)
- [modules/Radio/Http/Resources/PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [modules/Radio/Models/RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)

### System Settings Interface
- Scope
  - Global configuration, theme customization, and PWA settings.
- Key files
  - Controllers: [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php), [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php), [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
  - Request: [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
  - Models and Services: [app/Models/Setting.php](file://app/Models/Setting.php), [app/Services/ThemeService.php](file://app/Services/ThemeService.php)
  - Views: [resources/js/pages/admin/settings/General.vue](file://resources/js/pages/admin/settings/General.vue), [resources/js/pages/admin/settings/Theme.vue](file://resources/js/pages/admin/settings/Theme.vue), [resources/js/pages/admin/settings/Pwa.vue](file://resources/js/pages/admin/settings/Pwa.vue)
  - Migration: [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

```mermaid
flowchart TD
A["Admin opens Settings"] --> B["GET /admin/settings/general|theme|pwa"]
B --> C["Render Vue Page (General/Theme/Pwa)"]
D["Submit form"] --> E["POST/PUT /admin/settings/*"]
E --> F["Settings Controller validates"]
F --> G["Persist Setting or apply ThemeService"]
G --> H["Return success and re-render"]
```

**Diagram sources**
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)
- [resources/js/pages/admin/settings/General.vue](file://resources/js/pages/admin/settings/General.vue)
- [resources/js/pages/admin/settings/Theme.vue](file://resources/js/pages/admin/settings/Theme.vue)
- [resources/js/pages/admin/settings/Pwa.vue](file://resources/js/pages/admin/settings/Pwa.vue)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

**Section sources**
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)
- [resources/js/pages/admin/settings/General.vue](file://resources/js/pages/admin/settings/General.vue)
- [resources/js/pages/admin/settings/Theme.vue](file://resources/js/pages/admin/settings/Theme.vue)
- [resources/js/pages/admin/settings/Pwa.vue](file://resources/js/pages/admin/settings/Pwa.vue)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

### Bento Cross-Module Analytics Dashboard (September 2026)

The authenticated `dashboard` route (middleware `auth`, `verified`, `dashboard.access`) renders a bento-style cross-module analytics dashboard implemented in `app/Http/Controllers/DashboardController.php` and `resources/js/pages/Dashboard.vue` with six bento cards under `resources/js/pages/dashboard/components/`:

| Card | Focus |
| --- | --- |
| `BentoPerformanceGrowth.vue` | Radio performance and growth trends |
| `BentoProductReach.vue` | Station/product reach (listeners, genres, categories) |
| `BentoActivityLedger.vue` | Recent reward ledger activity |
| `BentoGoalsTargets.vue` | Goals and targets |
| `BentoTargetedVisibility.vue` | Banner visibility/placement metrics |
| `BentoRealtimeUpdates.vue` | Live update feed |

Data flow and rules:

- `DashboardController` caches the Radio/Banner core payload under a shared cache key with a 30-second TTL; a `Cache::forget` hook flushes it when underlying data changes.
- Reward-facing stats and activity come from `Modules\Reward\Services\XLocalRewardAnalyticsService` (`getQuickStats()`, `getRecentActivity(int $limit = 8)`).
- Access control: `dashboard.access` is aliased to `App\Http\Middleware\EnsureCanAccessDashboard` (`bootstrap/app.php`), which uses `User::canAccessDashboard()`. Regular listeners are smoothly redirected to their listener profile (`profile.me`) instead of receiving a 403.
- The Top Chart powering the visibility/product cards is cache-warmed by the `radio:warm-top-chart` console command (`{--limit=40}` `{--force}`), which skips warming when the Top Chart plugin is disabled.

## Dependency Analysis
- Routing and Access Control
  - Admin routes are protected by middleware ensuring only authorized users can access sensitive features.
  - Staff and radio manager scopes further refine permissions for radio-related operations.
- Module Coupling
  - Radio module is cohesive around station operations, health, analytics, and promotions.
  - Partner dashboard depends on radio services and models for operator-facing functionality.
  - Settings subsystem is decoupled and reusable across admin and partner contexts.

```mermaid
graph LR
AR["routes/admin.php"] --> UM["UserController"]
UM --> MW1["EnsureUserIsAdmin"]
UM --> MW2["EnsureUserIsStaff"]
UM --> MW3["EnsureUserIsRadioManager"]
RC["RadioController"] --> HS["HealthService"]
RC --> SS["StationService"]
RC --> DSJ["DiscoverStationJob"]
RC --> HCJ["HealthCheckJob"]
PD["PartnerDashboardController"] --> SS
PD --> PR["PromotionResource"]
PD --> PM["RadioStationPromotion"]
GS["GeneralSettingsController"] --> SET["Setting"]
TS["ThemeSettingsController"] --> THS["ThemeService"]
```

**Diagram sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [modules/Radio/Http/Resources/PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [modules/Radio/Models/RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

**Section sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [modules/Radio/Http/Resources/PromotionResource.php](file://modules/Radio/Http/Resources/PromotionResource.php)
- [modules/Radio/Models/RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

## Performance Considerations
- Use queued jobs for heavy operations such as health checks and metadata discovery to avoid blocking request cycles.
- Cache frequently accessed settings and analytics summaries where appropriate.
- Paginate large lists (users, stations) to reduce payload sizes.
- Index database columns used in frequent queries (e.g., station identifiers, timestamps).
- Monitor job queue throughput and scale workers based on load.

## Troubleshooting Guide
- Installation State
  - If the application is not installed, middleware redirects to the installer.
  - Verify installation completion and ensure required tables exist.
- Authentication and Authorization
  - Confirm middleware is applied to admin routes.
  - Validate user roles and password change enforcement.
- Radio Health Monitoring
  - Inspect health logs and latency fields for anomalies.
  - Review offline notifications and status change events.
- Audit and Logs
  - Use audit log tables to trace critical operations.
  - Correlate events with controller actions for debugging.

**Section sources**
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [modules/Radio/Models/RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [modules/Radio/Events/StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [modules/Radio/Events/StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

## Conclusion
The administrative dashboard integrates robust user management, comprehensive radio station administration, partner-facing tools, and flexible system settings. It leverages middleware for security, services and actions for clear separation of concerns, jobs for background processing, and events for extensibility. With audit logging and analytics, it supports operational visibility and compliance needs.

## Appendices

### Data Models and Schema Highlights
- Users and Roles
  - Role column added to users table.
  - Password changed timestamp for policy enforcement.
- Settings
  - Centralized settings table for global configuration.
- Radio Domain
  - Stations, collections, song history, lyrics cache, analytics, audit logs, revisions, and phase 3 tables.
  - Latency field added to health logs.
  - Promotions timestamps normalized to datetimes.
  - City field added to stations.

**Section sources**
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)
- [modules/Radio/Database/Migrations/2026_07_15_310000_seed_default_demo_station.php](file://modules/Radio/Database/Migrations/2026_07_15_310000_seed_default_demo_station.php)
- [modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php](file://modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php)
- [modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)

### Extending Admin Interfaces
- Add a new admin feature:
  - Define routes in [routes/admin.php](file://routes/admin.php).
  - Implement controller methods in [app/Http/Controllers/Admin](file://app/Http/Controllers/Admin).
  - Create Vue pages under [resources/js/pages/admin](file://resources/js/pages/admin).
  - Apply middleware for authorization.
- Create custom reports:
  - Build service methods to aggregate analytics from [modules/Radio/Models/RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php).
  - Expose endpoints via controllers and render charts in Vue.
- Implement automated workflows:
  - Dispatch jobs like [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php) or [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php).
  - Listen to events such as [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php) and [modules/Radio/Events/StationUpdated.php](file://modules/Radio/Events/StationUpdated.php).

**Section sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Controllers/Admin](file://app/Http/Controllers/Admin)
- [resources/js/pages/admin](file://resources/js/pages/admin)
- [modules/Radio/Models/RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Events/StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)

### Security Considerations
- Enforce admin-only access using middleware ([EnsureUserIsAdmin](file://app/Http/Middleware/EnsureUserIsAdmin.php), [EnsureUserIsStaff](file://app/Http/Middleware/EnsureUserIsStaff.php), [EnsureUserIsRadioManager](file://app/Http/Middleware/EnsureUserIsRadioManager.php)).
- Validate all inputs via dedicated request classes ([UserStoreRequest](file://app/Http/Requests/Admin/UserStoreRequest.php), [UserUpdateRequest](file://app/Http/Requests/Admin/UserUpdateRequest.php), [GeneralSettingsUpdateRequest](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)).
- Maintain audit trails using audit log tables ([2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)).
- Enable two-factor authentication and passkeys through auth flows and related migrations.

**Section sources**
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

### Data Export Capabilities
- Use import/export controllers to support CSV/JSON exports for stations and related entities.
- Integrate with queues for large dataset exports to prevent timeouts.
- Secure exports with role-based access and optional signed URLs.

**Section sources**
- [modules/Radio/Http/Controllers/Admin/StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)