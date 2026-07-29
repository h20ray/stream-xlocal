# Module Structure & Organization

<cite>
**Referenced Files in This Document**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Core/module.json](file://modules/Core/module.json)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Models/BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Models/RadioCategory.php](file://modules/Radio/Models/RadioCategory.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [modules/Banner/Config/banner.php](file://modules/Banner/Config/banner.php)
- [modules/Radio/Config/radio.php](file://modules/Radio/Config/radio.php)
- [modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [modules/Banner/Services/BannerService.php](file://modules/Banner/Services/BannerService.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Radio/Routes/web.php](file://modules/Radio/Routes/web.php)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Module Architecture Overview](#module-architecture-overview)
3. [Standard Module Directory Layout](#standard-module-directory-layout)
4. [Module Configuration System](#module-configuration-system)
5. [Business Domain Encapsulation](#business-domain-encapsulation)
6. [Radio Module Analysis](#radio-module-analysis)
7. [Banner Module Analysis](#banner-module-analysis)
8. [Naming Conventions and Patterns](#naming-conventions-and-patterns)
9. [Module Dependencies and Relationships](#module-dependencies-and-relationships)
10. [Best Practices for Module Development](#best-practices-for-module-development)

## Introduction

Stream XLocal implements a sophisticated modular architecture that enables business domains to be encapsulated in separate directories with isolated concerns. This approach promotes maintainability, scalability, and clear separation of responsibilities across different functional areas of the application. The module system follows Laravel conventions while extending them to support complex business logic organization.

The modular design ensures that each business domain (such as Radio broadcasting and Banner management) maintains its own Models, Controllers, Services, Routes, and Configuration files, creating self-contained units of functionality that can be developed, tested, and maintained independently.

## Module Architecture Overview

Stream XLocal's module architecture is built around the principle of domain-driven design, where each module represents a cohesive business capability. The architecture provides clear boundaries between modules while allowing controlled communication through well-defined interfaces and service contracts.

```mermaid
graph TB
subgraph "Application Core"
App[Application Bootstrap]
Router[Route Registration]
Provider[Service Providers]
end
subgraph "Module Layer"
CoreMod[Core Module]
RadioMod[Radio Module]
BannerMod[Banner Module]
end
subgraph "Module Components"
Models[Models]
Controllers[Controllers]
Services[Services]
Routes[Routes]
Config[Configuration]
Migrations[Migrations]
end
App --> Router
Router --> Provider
Provider --> CoreMod
Provider --> RadioMod
Provider --> BannerMod
CoreMod --> Models
CoreMod --> Controllers
CoreMod --> Services
CoreMod --> Routes
CoreMod --> Config
CoreMod --> Migrations
RadioMod --> Models
RadioMod --> Controllers
RadioMod --> Services
RadioMod --> Routes
RadioMod --> Config
RadioMod --> Migrations
BannerMod --> Models
BannerMod --> Controllers
BannerMod --> Services
BannerMod --> Routes
BannerMod --> Config
BannerMod --> Migrations
```

**Diagram sources**
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)

## Standard Module Directory Layout

Each module in Stream XLocal follows a consistent directory structure that encapsulates all aspects of a business domain:

```
modules/
├── ModuleName/
│   ├── Actions/           # Action classes for complex operations
│   ├── Config/            # Module-specific configuration files
│   ├── Contracts/         # Interface definitions
│   ├── DTO/               # Data Transfer Objects
│   ├── Database/
│   │   ├── Migrations/    # Database migrations
│   │   ├── Seeders/       # Database seeders
│   │   └── Seeds/assets/  # Seed data assets
│   ├── Events/            # Event classes
│   ├── Http/
│   │   ├── Controllers/   # HTTP controllers
│   │   │   ├── Admin/     # Admin panel controllers
│   │   │   ├── Front/     # Public-facing controllers
│   │   │   └── Partner/   # Partner portal controllers
│   │   ├── Requests/      # Form request validation
│   │   └── Resources/     # API resource transformers
│   ├── Jobs/              # Queue job classes
│   ├── Models/            # Eloquent models
│   ├── Notifications/     # Notification classes
│   ├── Providers/         # Service providers
│   ├── Routes/            # Route definitions
│   ├── Services/          # Business logic services
│   └── module.json        # Module metadata and configuration
```

This standardized layout ensures consistency across modules and makes it easy for developers to locate specific components regardless of which module they're working with.

## Module Configuration System

The `module.json` file serves as the central configuration point for each module, defining metadata, dependencies, and module-specific settings. This configuration file plays a crucial role in module registration, dependency resolution, and runtime behavior.

### Module Metadata Structure

The module configuration typically includes:

- **Module identification**: Name, version, and description
- **Dependencies**: Other modules this module requires
- **Service provider registration**: Automatic loading of module services
- **Feature flags**: Enable/disable specific module features
- **Version information**: For upgrade and compatibility management

### Dependency Management

Modules can declare dependencies on other modules, ensuring proper initialization order and availability of shared functionality. The dependency system prevents circular dependencies and provides clear module relationships.

**Section sources**
- [modules/Banner/module.json](file://modules/Banner/module.json)
- [modules/Radio/module.json](file://modules/Radio/module.json)
- [modules/Core/module.json](file://modules/Core/module.json)

## Business Domain Encapsulation

Stream XLocal enforces strict business domain encapsulation by organizing code into logical groupings within each module. This approach ensures that related functionality stays together while maintaining clear boundaries between different business capabilities.

### Core Principles

1. **Single Responsibility**: Each module focuses on one primary business domain
2. **Encapsulation**: All related code (models, controllers, services) lives within the module
3. **Isolation**: Modules communicate through well-defined interfaces
4. **Reusability**: Common functionality is extracted to shared modules when appropriate

### Domain Boundaries

The architecture clearly separates concerns:
- **Data Access**: Handled through Eloquent models within each module
- **Business Logic**: Implemented in service classes within each module  
- **HTTP Layer**: Controllers handle request/response within module boundaries
- **Routing**: Module-specific routes are defined and registered separately
- **Configuration**: Module-specific settings are isolated in config files

**Section sources**
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Banner/Services/BannerService.php](file://modules/Banner/Services/BannerService.php)

## Radio Module Analysis

The Radio module represents a complex business domain handling radio station management, streaming integration, and broadcast operations. It demonstrates advanced module patterns with extensive service layer implementation and multiple controller types.

### Module Structure

```mermaid
classDiagram
class RadioModule {
+Models
+Services
+Controllers
+Actions
+Jobs
+Events
+DTOs
+Contracts
}
class RadioStation {
+id : integer
+name : string
+url : string
+status : enum
+listeners : integer
+getMetadata()
+updateStatus()
}
class StationService {
+createStation(data)
+updateStation(id, data)
+deleteStation(id)
+getStationStats(id)
+validateStation(url)
}
class RadioController {
+index()
+create()
+store(request)
+edit(id)
+update(request, id)
+destroy(id)
}
class DiscoveryService {
+discoverStations(query)
+validateStationHealth(url)
+fetchStationMetadata(url)
}
RadioModule --> RadioStation : contains
RadioModule --> StationService : uses
RadioModule --> DiscoveryService : uses
RadioController --> StationService : depends on
StationService --> RadioStation : manages
```

**Diagram sources**
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)

### Key Components

#### Models Layer
The Radio module includes comprehensive Eloquent models for managing stations, categories, analytics, and metadata:

- **RadioStation**: Core model for radio station entities
- **RadioCategory**: Category management for station classification
- **RadioSongHistory**: Track history and listening statistics
- **RadioMetadataCache**: Cached metadata for performance optimization

#### Service Layer
Extensive service layer implementing complex business logic:

- **StationService**: Primary station management operations
- **DiscoveryService**: External station discovery and validation
- **HealthService**: Station health monitoring and status tracking
- **MetadataService**: Music metadata extraction and caching

#### Controller Organization
Multiple controller types serve different user roles:

- **Admin Controllers**: Backend management interface
- **Front Controllers**: Public-facing API endpoints
- **Partner Controllers**: Partner portal functionality

**Section sources**
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)

## Banner Module Analysis

The Banner module provides advertising and promotional banner management functionality. While simpler than the Radio module, it demonstrates clean module organization and proper separation of concerns.

### Module Structure

```mermaid
classDiagram
class BannerModule {
+Models
+Controllers
+Resources
+Config
+Routes
}
class Banner {
+id : integer
+title : string
+imageUrl : string
+linkUrl : string
+isActive : boolean
+clickCount : integer
+displayOrder : integer
}
class BannerClickLog {
+id : integer
+bannerId : integer
+userId : integer
+clickedAt : timestamp
+ipAddress : string
}
class BannerController {
+index()
+store(request)
+update(request, id)
+destroy(id)
+toggleStatus(id)
}
class BannerResource {
+toArray(request)
+transform(banner)
}
BannerModule --> Banner : contains
BannerModule --> BannerClickLog : tracks
BannerController --> Banner : manages
BannerController --> BannerResource : transforms
```

**Diagram sources**
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Models/BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

### Key Features

#### Model Design
Clean, focused models with appropriate relationships:

- **Banner**: Main entity with display properties and tracking
- **BannerClickLog**: Analytics tracking for banner performance

#### Controller Separation
Clear separation between administrative and public interfaces:

- **Admin/BannerController**: Full CRUD operations for banner management
- **Front/BannerController**: Public API for displaying active banners

#### Resource Transformation
API resources provide consistent data formatting for external consumers.

**Section sources**
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Banner/Models/BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [modules/Banner/Http/Resources/BannerResource.php](file://modules/Banner/Http/Resources/BannerResource.php)

## Naming Conventions and Patterns

Stream XLocal follows consistent naming conventions that enhance code readability and maintainability:

### File Naming
- **Models**: PascalCase singular nouns (e.g., `RadioStation.php`, `Banner.php`)
- **Controllers**: PascalCase with descriptive suffixes (e.g., `RadioController.php`, `BannerController.php`)
- **Services**: PascalCase with descriptive names (e.g., `StationService.php`, `DiscoveryService.php`)
- **Migrations**: Timestamp-based with descriptive names (e.g., `2026_07_15_150000_create_radio_tables.php`)

### Class Organization
- **Action Classes**: Single responsibility verbs (e.g., `CreateStationAction.php`, `UpdateStationAction.php`)
- **DTO Classes**: Data-focused objects (e.g., `DiscoveryResult.php`, `MetadataInfo.php`)
- **Event Classes**: Past tense events (e.g., `StationCreated.php`, `MetadataUpdated.php`)
- **Job Classes**: Action-oriented (e.g., `DiscoverStationJob.php`, `FetchMetadataJob.php`)

### Directory Structure
- **HTTP Controllers**: Grouped by audience (`Admin/`, `Front/`, `Partner/`)
- **Database**: Organized by type (`Migrations/`, `Seeders/`)
- **Services**: Grouped by functionality or domain area

**Section sources**
- [modules/Radio/Actions/CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [modules/Radio/DTO/DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)

## Module Dependencies and Relationships

The module system supports controlled dependencies between modules while maintaining isolation:

```mermaid
graph TD
Core[Core Module] --> |Provides| Shared[Shared Services]
Radio[Radio Module] --> |Uses| Core
Banner[Banner Module] --> |Uses| Core
Radio -.->|Optional| Banner
Core --> MenuRegistry
Core --> AuthIntegration
Core --> CacheService
Radio --> StationService
Radio --> DiscoveryService
Radio --> HealthService
Banner --> BannerService
Banner --> AnalyticsService
```

**Diagram sources**
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)

### Dependency Injection
Modules leverage Laravel's service container for dependency injection, enabling loose coupling and testability. Service providers register module-specific services and configure bindings.

### Cross-Module Communication
Modules communicate through:
- **Service Interfaces**: Well-defined contracts for inter-module communication
- **Events**: Decoupled communication through event dispatching
- **API Endpoints**: RESTful APIs for external module interaction

**Section sources**
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)

## Best Practices for Module Development

### Module Design Principles
1. **High Cohesion**: Keep related functionality together within modules
2. **Low Coupling**: Minimize dependencies between modules
3. **Clear Boundaries**: Define explicit interfaces for module communication
4. **Self-Containment**: Include all necessary resources within the module

### Code Organization
- Use consistent directory structures across all modules
- Follow established naming conventions for files and classes
- Implement proper error handling and logging within modules
- Write comprehensive tests for module functionality

### Performance Considerations
- Implement caching strategies at the service layer
- Use database indexing appropriately for frequently queried fields
- Optimize queries and avoid N+1 query problems
- Consider lazy loading for large datasets

### Testing Strategy
- Unit test individual services and actions
- Integration test module interactions
- Feature test complete user workflows
- Mock external dependencies for isolated testing

### Documentation Requirements
- Maintain module README files with setup instructions
- Document API endpoints and data structures
- Provide migration guides for module updates
- Include troubleshooting guides for common issues