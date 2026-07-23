# Module Structure & Conventions

<cite>
**Referenced Files in This Document**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Core/module.json](file://modules/Core/module.json)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Banner/Config/banner.php](file://modules/Banner/Config/banner.php)
- [modules/Radio/Config/radio.php](file://modules/Radio/Config/radio.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [resources/js/locales/en/banner.json](file://resources/js/locales/en/banner.json)
- [resources/js/locales/en/radio.json](file://resources/js/locales/en/radio.json)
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
This document defines the module structure and conventions used by Stream XLocal. It explains the standard directory layout for modules, the module.json configuration schema (metadata, dependencies, versioning), naming conventions aligned with Laravel standards, and best practices to maintain clean separation of concerns and avoid tight coupling between modules. Examples are drawn from existing modules such as Banner and Radio to illustrate proper organization patterns.

## Project Structure
Stream XLocal organizes features into modules under a shared modules directory. Each module is self-contained and follows a consistent internal layout:

- Config: module-specific configuration files
- Database: migrations, seeders, and related assets
- Http: controllers, requests, resources, and middleware scoped to the module
- Models: Eloquent models representing domain entities
- Providers: service providers that register bindings, routes, views, and other services
- Routes: route definitions grouped by area (web, api, front, partner)
- Services: business logic encapsulated in service classes
- Actions: single-purpose action classes for complex operations
- Contracts: interfaces defining provider or strategy contracts
- DTOs: data transfer objects for structured payloads
- Events and Jobs: event-driven and asynchronous processing components
- Notifications: user-facing notifications triggered by domain events
- Views and Resources: Blade views and frontend assets when needed

```mermaid
graph TB
subgraph "Modules"
B["Banner"]
R["Radio"]
C["Core"]
end
subgraph "Shared Application"
A["app/"]
RJS["resources/js/"]
RV["resources/views/"]
end
B --> A
R --> A
C --> A
B --> RJS
R --> RJS
B --> RV
R --> RV
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Core/module.json](file://modules/Core/module.json)

## Core Components
The following core components define how modules are declared and bootstrapped:

- module.json: declares metadata (name, description, version), dependencies on other modules, and optional registration hooks
- Service Provider: registers routes, config, views, policies, and binds interfaces to implementations within the module’s namespace
- Config: exposes module settings via a dedicated config file loaded by the provider
- Routing: groups endpoints per area (web, api, front, partner) to keep boundaries clear
- Controllers: split by audience (Admin, Front, Partner) to separate concerns
- Models: represent domain entities and encapsulate relationships and accessors/mutators
- Services: contain business logic and orchestrate actions across models and external integrations
- Actions: implement single-responsibility operations (create, update, delete, validate)
- Contracts: define interfaces for pluggable providers (e.g., station providers)
- DTOs: carry structured data between layers without leaking implementation details
- Events and Jobs: decouple side effects and background work
- Notifications: deliver messages to users based on domain events

Examples of these components can be found in the Banner and Radio modules.

**Section sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Banner/Config/banner.php](file://modules/Banner/Config/banner.php)
- [modules/Radio/Config/radio.php](file://modules/Radio/Config/radio.php)

## Architecture Overview
At runtime, each module is discovered and registered through its service provider. The provider loads configuration, registers routes, binds contracts to implementations, and publishes assets or views if required. Controllers delegate to services and actions, which interact with models and external systems. Asynchronous tasks and notifications are dispatched via events and jobs.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Router as "Module Routes"
participant Controller as "Module Controller"
participant Service as "Module Service"
participant Action as "Module Action"
participant Model as "Eloquent Model"
participant Job as "Queue Job"
participant Notify as "Notification"
Client->>Router : HTTP Request
Router->>Controller : Dispatch to controller
Controller->>Service : Call service method
Service->>Action : Execute action (create/update/validate)
Action->>Model : Persist or query data
Model-->>Action : Entity instance
Action-->>Service : Result DTO
Service-->>Controller : Response payload
Controller-->>Client : JSON/View response
Note over Service,Notify : Side effects via events/jobs
Service->>Job : Dispatch background job
Job->>Notify : Send notification
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Detailed Component Analysis

### Module Declaration and Registration
- module.json contains metadata and dependency declarations. Use semantic versioning for versions and list dependent modules explicitly to enforce load order and availability.
- Service providers bootstrap module functionality: register config, routes, views, policies, and bind contracts to concrete implementations.

Best practices:
- Keep module.json minimal and declarative; avoid imperative logic there.
- Centralize all registrations in the module’s provider to ensure consistency.
- Use dependency names defined in module.json to gate feature flags or conditional loading.

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Core/module.json](file://modules/Core/module.json)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)

### Directory Layout and Naming Conventions
Follow Laravel conventions to ensure discoverability and testability:

- Directories
  - Config: snake_case filenames (e.g., banner.php, radio.php)
  - Database/Migrations: timestamped migration files with descriptive names
  - Http/Controllers: PascalCase class names, grouped by audience (Admin, Front, Partner)
  - Models: PascalCase singular nouns (e.g., Banner, RadioStation)
  - Services: PascalCase nouns describing responsibility (e.g., StationService)
  - Actions: PascalCase verbs describing operation (e.g., CreateStationAction)
  - Contracts: PascalCase nouns ending with Contract (e.g., ProviderContract)
  - DTOs: PascalCase nouns describing payload (e.g., MetadataInfo)
  - Events: PascalCase past tense (e.g., StationCreated)
  - Jobs: PascalCase verb phrases (e.g., HealthCheckJob)
  - Notifications: PascalCase noun phrases (e.g., StationOfflineNotification)
  - Routes: web.php, api.php, front.php, partner.php

- Classes and files
  - One class per file, matching the class name exactly
  - Namespace should mirror directory structure under the module root
  - Avoid abbreviations; prefer clarity over brevity

- Example references
  - Admin and Front controllers for Banner
  - Admin and Front controllers for Radio
  - Models for Banner and Radio
  - Migrations for Banner

**Section sources**
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Configuration Management
- Place module-specific settings in Config/<module>.php
- Load config in the module provider using the module’s namespace prefix
- Provide sensible defaults and allow overrides via environment variables

Example references:
- Banner config
- Radio config

**Section sources**
- [modules/Banner/Config/banner.php](file://modules/Banner/Config/banner.php)
- [modules/Radio/Config/radio.php](file://modules/Radio/Config/radio.php)

### Routing and Access Control
- Group routes by area:
  - web.php for admin and general web routes
  - api.php for API endpoints
  - front.php for public-facing pages
  - partner.php for partner dashboards
- Prefix routes by module and area to avoid collisions
- Apply middleware and authorization policies at the route group level

Example references:
- Banner web and api routes
- Radio web, api, front, and partner routes

**Section sources**
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)

### Business Logic Organization
- Controllers remain thin: validate input, call services/actions, return responses
- Services orchestrate workflows and coordinate multiple actions/models
- Actions encapsulate single responsibilities (create, update, validate, import/export)
- Contracts define pluggable strategies (e.g., station providers); bind implementations in the provider

Example references:
- Radio StationService
- Radio CreateStationAction
- Radio ProviderContract and provider implementations

**Section sources**
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/Contracts/ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

### Data Transfer Objects and Domain Modeling
- Use DTOs to pass structured data between layers and APIs
- Keep models focused on persistence and domain behavior
- Prefer explicit types and validation rules in requests/resources

Example references:
- Radio MetadataInfo DTO
- Radio RadioStation model

**Section sources**
- [modules/Radio/DTO/MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Event-Driven Processing and Background Jobs
- Emit domain events when significant state changes occur
- Dispatch jobs for long-running or I/O-bound tasks
- Send notifications based on events or job outcomes

Example references:
- Radio StationCreated event
- Radio HealthCheckJob
- Radio StationOfflineNotification

**Section sources**
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Notifications/StationOfflineNotification.php](file://modules/Radio/Notifications/StationOfflineNotification.php)

### Resource Management, Asset Bundling, and View Organization
- Organize Blade views under resources/views with module-scoped directories when appropriate
- Place frontend assets and Vue pages under resources/js with feature-based folders
- Localize strings using JSON locale files organized by language and feature
- Bundle assets via the application build pipeline; avoid direct public asset duplication

Example references:
- Banner page component
- Radio stations page component
- Locale files for Banner and Radio

**Section sources**
- [resources/js/pages/banner/Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [resources/js/locales/en/banner.json](file://resources/js/locales/en/banner.json)
- [resources/js/locales/en/radio.json](file://resources/js/locales/en/radio.json)

### Best Practices for Separation of Concerns and Decoupling
- Favor composition over inheritance; use contracts and dependency injection
- Keep cross-module interactions minimal; rely on events, queues, and well-defined APIs
- Version your module interface (contracts and DTOs) to support evolution
- Gate optional features behind feature flags and module dependencies
- Validate inputs early and fail fast; centralize error handling in services or exceptions

[No sources needed since this section provides general guidance]

## Dependency Analysis
Modules may depend on one another. Dependencies are declared in module.json and enforced during discovery and registration. Strongly coupled modules should be refactored toward contracts and events to reduce churn.

```mermaid
graph LR
Core["Core Module"] --> Banner["Banner Module"]
Core --> Radio["Radio Module"]
Banner -.optional.-> Core
Radio -.optional.-> Core
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Core/module.json](file://modules/Core/module.json)

## Performance Considerations
- Defer heavy initialization to lazy providers or request-time resolution
- Cache expensive lookups and configuration where safe
- Use database indexes and eager loading to minimize N+1 queries
- Offload non-critical work to jobs and queues
- Minimize view rendering overhead by avoiding heavy computations in Blade

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Missing module dependencies: verify module.json dependencies and load order
- Route conflicts: ensure unique prefixes and areas per module
- Config not loading: confirm provider registers config under the correct namespace
- Tight coupling symptoms: extract contracts and introduce events/jobs to decouple modules
- Asset/view not found: check resource paths and published assets

**Section sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)

## Conclusion
Adhering to the module structure and conventions outlined here ensures predictable organization, clear ownership, and maintainable growth. By leveraging contracts, DTOs, events, and jobs, modules remain loosely coupled and independently testable. Consistent naming and routing further improve developer productivity and system reliability.

## Appendices

### Standard Module Directory Layout
- Config: module configuration files
- Database/Migrations: schema changes
- Http/Controllers: request handlers grouped by audience
- Http/Resources: API resource transformers
- Models: domain entities
- Providers: registration and binding logic
- Routes: endpoint definitions by area
- Services: business logic orchestration
- Actions: single-purpose operations
- Contracts: interfaces for pluggable components
- DTOs: structured data payloads
- Events: domain change signals
- Jobs: background tasks
- Notifications: user messaging
- Views and Resources: UI artifacts scoped to the module

[No sources needed since this section provides general guidance]