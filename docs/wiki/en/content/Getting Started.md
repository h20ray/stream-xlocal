# Getting Started

<cite>
**Referenced Files in This Document**
- [composer.json](file://composer.json)
- [package.json](file://package.json)
- [vite.config.ts](file://vite.config.ts)
- [bootstrap/app.php](file://bootstrap/app.php)
- [config/app.php](file://config/app.php)
- [config/database.php](file://config/database.php)
- [config/queue.php](file://config/queue.php)
- [config/services.php](file://config/services.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [resources/views/install.blade.php](file://resources/views/install.blade.php)
- [modules/Radio/Config/radio.php](file://modules/Radio/Config/radio.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/XLocalSettingsController.php](file://modules/Radio/Http/Controllers/Admin/XLocalSettingsController.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Providers/Icecast/IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [modules/Radio/Providers/Shoutcast/ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [modules/Radio/Providers/AzuraCast/AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Actions/ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php](file://modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [resources/js/pages/radio/CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [resources/js/components/FrontHeader.vue](file://resources/js/components/FrontHeader.vue)
- [resources/js/layouts/front/RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [public/index.php](file://public/index.php)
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

## Introduction
Stream XLocal is a complete radio broadcasting management platform that centralizes multi-protocol streaming server management, automated station discovery, and real-time monitoring. It provides an administrative dashboard for managing stations, configuring providers (Icecast, Shoutcast, AzuraCast, Revma, RadioJar, or manual entry), and monitoring health and listeners. The frontend is built with Vue.js and Inertia, while the backend runs on PHP/Laravel.

This guide helps you install, configure, and run Stream XLocal, add your first station, and access the admin dashboard.

## Project Structure
At a high level:
- Backend: Laravel application with modular Radio feature under modules/Radio.
- Frontend: Vue.js pages and components compiled via Vite.
- Entry point: public/index.php serves the Laravel app.
- Installation flow: middleware redirects to installation view if not installed; InstallController handles setup.

```mermaid
graph TB
Client["Browser"] --> PublicIndex["public/index.php"]
PublicIndex --> BootstrapApp["bootstrap/app.php"]
BootstrapApp --> RoutesWeb["routes/web.php"]
RoutesWeb --> AdminRoutes["routes/admin.php"]
AdminRoutes --> InstallMW["RedirectIfNotInstalled middleware"]
InstallMW --> |Not Installed| InstallView["resources/views/install.blade.php"]
InstallMW --> |Installed| Controllers["Laravel Controllers"]
Controllers --> RadioModule["modules/Radio/*"]
RadioModule --> DB["Database"]
RadioModule --> Providers["Streaming Providers<br/>Icecast / Shoutcast / AzuraCast / Revma / RadioJar / Manual"]
```

**Diagram sources**
- [public/index.php](file://public/index.php)
- [bootstrap/app.php](file://bootstrap/app.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [resources/views/install.blade.php](file://resources/views/install.blade.php)
- [modules/Radio/Providers/Icecast/IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [modules/Radio/Providers/Shoutcast/ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [modules/Radio/Providers/AzuraCast/AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)

**Section sources**
- [public/index.php](file://public/index.php)
- [bootstrap/app.php](file://bootstrap/app.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [resources/views/install.blade.php](file://resources/views/install.blade.php)

## Core Components
- Installation controller and middleware handle initial setup and redirect logic.
- Radio module provides controllers, models, services, actions, migrations, seeders, and provider integrations.
- Frontend pages include station listing, creation wizard, and real-time updates via Server-Sent Events.

Key responsibilities:
- InstallController: orchestrates environment checks and database migration during installation.
- RedirectIfNotInstalled: ensures first-run experience by directing users to the installer.
- Radio controllers and actions: manage station lifecycle, validation, and provider interactions.
- ProviderManager and concrete providers: abstract Icecast, Shoutcast, AzuraCast, Revma, RadioJar, and manual-entry connectivity.
- Database migrations and seeders: create schema and reference data for categories, genres, etc.

**Section sources**
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Admin/XLocalSettingsController.php](file://modules/Radio/Http/Controllers/Admin/XLocalSettingsController.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Actions/ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Providers/Icecast/IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [modules/Radio/Providers/Shoutcast/ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [modules/Radio/Providers/AzuraCast/AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php](file://modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php)

## Architecture Overview
The system follows a layered architecture:
- HTTP layer: Laravel routes and controllers.
- Domain layer: Radio module actions, services, models, and events.
- Integration layer: ProviderManager and protocol-specific providers.
- Persistence layer: Eloquent models backed by migrations and seeders.
- Presentation layer: Vue.js pages and components rendered via Inertia.

```mermaid
sequenceDiagram
participant U as "User"
participant FE as "Vue Pages<br/>Stations.vue / CreateWizard.vue"
participant API as "Admin RadioController"
participant Action as "CreateStationAction"
participant ProvMgr as "ProviderManager"
participant Prov as "Icecast/Shoutcast/AzuraCast Provider"
participant DB as "Database"
U->>FE : Open Admin Dashboard
FE->>API : POST /admin/stations (create)
API->>Action : validateAndCreate(data)
Action->>DB : persist station record
Action->>ProvMgr : resolve provider by type
ProvMgr-->>Action : provider instance
Action->>Prov : connect() / test()
Prov-->>Action : status + metadata
Action-->>API : result
API-->>FE : success or errors
FE->>FE : render updated list
```

**Diagram sources**
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [resources/js/pages/radio/CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Providers/Icecast/IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [modules/Radio/Providers/Shoutcast/ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [modules/Radio/Providers/AzuraCast/AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Detailed Component Analysis

### Installation Flow
- On first run, RedirectIfNotInstalled detects missing installation state and forwards to InstallController.
- InstallController performs environment checks, runs migrations, seeds default data, and marks the app as installed.
- After installation, normal routing proceeds to admin and front pages.

```mermaid
flowchart TD
Start(["Request"]) --> CheckInstall["Check installed flag"]
CheckInstall --> |No| ToInstaller["Redirect to InstallController"]
ToInstaller --> RunMigrations["Run migrations & seeders"]
RunMigrations --> MarkInstalled["Mark app as installed"]
MarkInstalled --> Done(["Serve App"])
CheckInstall --> |Yes| ServeApp["Serve App"]
```

**Diagram sources**
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [resources/views/install.blade.php](file://resources/views/install.blade.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php](file://modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

**Section sources**
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [resources/views/install.blade.php](file://resources/views/install.blade.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php](file://modules/Radio/Database/Seeders/RadioReferenceDataSeeder.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

### Station Creation and Validation
- CreateStationAction encapsulates creating a new station record and performing provider connectivity tests.
- ValidateStationAction validates inputs and provider credentials before persistence.
- Admin RadioController exposes endpoints used by the Vue frontend.

```mermaid
classDiagram
class RadioController {
+create(request)
+store(request)
+edit(id)
+update(id, request)
+delete(id)
}
class CreateStationAction {
+execute(data)
}
class ValidateStationAction {
+validate(data)
}
class ProviderManager {
+resolve(type)
}
class IcecastProvider
class ShoutcastProvider
class AzuraCastProvider
RadioController --> CreateStationAction : "uses"
RadioController --> ValidateStationAction : "uses"
CreateStationAction --> ProviderManager : "resolves"
ProviderManager <|-- IcecastProvider
ProviderManager <|-- ShoutcastProvider
ProviderManager <|-- AzuraCastProvider
```

**Diagram sources**
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Actions/ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Providers/Icecast/IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [modules/Radio/Providers/Shoutcast/ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [modules/Radio/Providers/AzuraCast/AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)

**Section sources**
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Actions/ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [modules/Radio/Providers/Icecast/IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [modules/Radio/Providers/Shoutcast/ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [modules/Radio/Providers/AzuraCast/AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)

### Real-Time Monitoring and SSE
- useRadioSSE composable subscribes to server-sent events for live updates.
- Frontend components like FrontHeader and RadioPlayer consume these updates to reflect current track and listener counts.

```mermaid
sequenceDiagram
participant FE as "Frontend"
participant SSE as "useRadioSSE"
participant BE as "Backend Endpoint"
FE->>SSE : Initialize SSE connection
SSE->>BE : Connect to stream endpoint
BE-->>SSE : Event stream (now playing, listeners)
SSE-->>FE : Emit events
FE->>FE : Update UI (player, header)
```

**Diagram sources**
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [resources/js/components/FrontHeader.vue](file://resources/js/components/FrontHeader.vue)
- [resources/js/layouts/front/RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

**Section sources**
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [resources/js/components/FrontHeader.vue](file://resources/js/components/FrontHeader.vue)
- [resources/js/layouts/front/RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

## Dependency Analysis
Runtime dependencies are defined in package managers and configuration files:
- PHP/Laravel runtime and extensions are declared in composer.json.
- Node/Vue tooling and build pipeline are declared in package.json and vite.config.ts.
- Queue configuration supports background jobs for health checks and discovery.
- Services configuration includes external integrations (e.g., artwork, lyrics).

```mermaid
graph LR
Composer["composer.json"] --> Laravel["Laravel Framework"]
PackageJSON["package.json"] --> Vite["Vite Build"]
Vite --> VueJS["Vue.js Frontend"]
ConfigQueue["config/queue.php"] --> Jobs["Background Jobs"]
ConfigServices["config/services.php"] --> External["External APIs"]
```

**Diagram sources**
- [composer.json](file://composer.json)
- [package.json](file://package.json)
- [vite.config.ts](file://vite.config.ts)
- [config/queue.php](file://config/queue.php)
- [config/services.php](file://config/services.php)

**Section sources**
- [composer.json](file://composer.json)
- [package.json](file://package.json)
- [vite.config.ts](file://vite.config.ts)
- [config/queue.php](file://config/queue.php)
- [config/services.php](file://config/services.php)

## Performance Considerations
- Use a production-grade web server (Nginx/Apache) with proper caching and OPcache enabled.
- Configure queues to run workers for health checks, discovery, and metadata fetching.
- Enable asset optimization in Vite for production builds.
- Cache frequently accessed settings and reference data where appropriate.

## Troubleshooting Guide
Common issues and resolutions:
- Installation loop or redirect to installer:
  - Ensure the application is marked as installed after running migrations and seeders.
  - Verify file permissions for storage and bootstrap/cache directories.
- Database connection errors:
  - Confirm database credentials in environment configuration.
  - Ensure the database exists and user has privileges.
- Asset compilation failures:
  - Install Node dependencies and rebuild assets using the configured build tool.
  - Check Vite configuration for correct paths and output directories.
- Queue jobs not processing:
  - Start queue workers and ensure the queue driver is correctly configured.
- Provider connectivity issues:
  - Validate URLs, ports, and credentials for Icecast/Shoutcast/AzuraCast.
  - Check firewall rules and network reachability from the server.

**Section sources**
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [config/database.php](file://config/database.php)
- [config/queue.php](file://config/queue.php)
- [vite.config.ts](file://vite.config.ts)
- [modules/Radio/Providers/Icecast/IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [modules/Radio/Providers/Shoutcast/ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [modules/Radio/Providers/AzuraCast/AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)

## Conclusion
You now have the essentials to install Stream XLocal, configure streaming providers, add your first station, and monitor it in real time. For advanced usage, explore the Radio module’s settings, analytics, and integration features. If you encounter issues, consult the troubleshooting guide and verify environment, database, queue, and provider configurations.