# Inter-Module Communication

<cite>
**Referenced Files in This Document**
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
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

## Introduction
This document explains how modules in Stream XLocal communicate with each other while remaining loosely coupled. It focuses on three primary mechanisms:
- Event-driven communication using Laravel’s event system for decoupled, asynchronous interactions between modules.
- Service interfaces and managers that define contracts and resolve implementations at runtime.
- Shared core services such as MenuRegistry to allow modules to contribute navigation items dynamically.

The goal is to provide clear patterns for publishing events, registering listeners, defining interface contracts, and contributing to shared features without creating tight coupling between modules.

## Project Structure
Stream XLocal organizes functionality into modules under the modules directory. Each module typically includes its own service providers, routes, models, controllers, and domain-specific services. The Core module provides shared infrastructure used by other modules.

```mermaid
graph TB
subgraph "Core"
CoreProv["CoreServiceProvider"]
MenuReg["MenuRegistry"]
end
subgraph "Banner Module"
BannerProv["BannerServiceProvider"]
end
subgraph "Radio Module"
RadioProv["RadioServiceProvider"]
Events["Domain Events"]
Contracts["Service Contracts"]
Managers["Resolver/Provider Managers"]
end
AppProv["AppServiceProvider"]
Middleware["HandleAppearance (Middleware)"]
AppProv --> CoreProv
AppProv --> BannerProv
AppProv --> RadioProv
CoreProv --> MenuReg
RadioProv --> Events
RadioProv --> Contracts
RadioProv --> Managers
Middleware --> MenuReg
```

**Diagram sources**
- [CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

**Section sources**
- [CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

## Core Components
- MenuRegistry: A shared core service enabling modules to register navigation entries dynamically. It centralizes menu contributions and exposes a stable API for rendering UI components.
- Service Contracts: Interfaces defined in the Radio module (e.g., artwork resolution, lyrics provision, provider abstraction) that enforce consistent behavior across multiple implementations.
- Manager Classes: Orchestrators that resolve concrete implementations based on configuration or runtime context, allowing modules to plug in new strategies without changing consumers.
- Domain Events: Business events emitted by the Radio module (e.g., station lifecycle changes, metadata updates) that other modules can listen to asynchronously.

These components collectively enable decoupled communication and extensibility across modules.

**Section sources**
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

## Architecture Overview
The architecture emphasizes loose coupling through well-defined boundaries:
- Modules publish events when significant state changes occur.
- Consumers subscribe to these events without knowing the publisher’s implementation details.
- Shared contracts and managers abstract implementation choices, enabling pluggable strategies.
- Core services like MenuRegistry aggregate contributions from multiple modules for unified UI rendering.

```mermaid
sequenceDiagram
participant Publisher as "Publisher Module"
participant Bus as "Laravel Event Bus"
participant Listener as "Listener Module"
participant Core as "Core Services"
Publisher->>Bus : "Publish Domain Event"
Bus-->>Listener : "Dispatch to Registered Listeners"
Listener->>Core : "Use Shared Services (e.g., MenuRegistry)"
Core-->>Listener : "Return Aggregated Data"
Listener-->>Publisher : "Side Effects Completed (Async)"
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Detailed Component Analysis

### Event-Driven Communication
Stream XLocal uses Laravel’s event system to decouple modules. The Radio module emits domain events for key business actions. Other modules can subscribe to these events to perform side effects such as updating caches, sending notifications, or enriching menus.

Key domain events include:
- Station lifecycle events: creation, update, deletion
- Playback and metadata events: track changes, metadata updates, listener count updates
- Health and status events: station health updates, status changes

Typical flow:
- A controller or service publishes an event after performing a mutation.
- The event bus dispatches the event to all registered listeners.
- Listeners execute independent logic (e.g., indexing, analytics, notifications).
- If needed, listeners interact with core services (like MenuRegistry) to reflect changes in the UI.

```mermaid
sequenceDiagram
participant Controller as "Controller/Service"
participant Bus as "Event Bus"
participant Listener as "Event Listener"
participant Core as "MenuRegistry"
Controller->>Bus : "Publish 'StationCreated'"
Bus-->>Listener : "Invoke 'OnStationCreated' handler"
Listener->>Core : "Register dynamic menu item"
Core-->>Listener : "Acknowledged"
Listener-->>Controller : "Handler completed"
```

**Diagram sources**
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)

**Section sources**
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)

### Service Interfaces and Managers
The Radio module defines contracts for pluggable strategies:
- ArtworkResolverContract: Defines how artwork is resolved for tracks.
- LyricsProviderContract: Defines how lyrics are fetched from different providers.
- ProviderContract: Abstracts provider behavior for stations.

Managers orchestrate strategy selection:
- ArtworkResolverManager: Chooses the appropriate artwork resolver based on configuration or context.
- LyricsProviderManager: Selects a lyrics provider implementation.

This pattern allows modules to extend capabilities by implementing contracts and registering them with managers, without modifying existing consumers.

```mermaid
classDiagram
class ArtworkResolverContract {
+resolve(trackInfo) string
}
class LyricsProviderContract {
+fetchLyrics(trackInfo) string
}
class ProviderContract {
+status() string
+metadata() object
}
class ArtworkResolverManager {
+setStrategy(contract) void
+resolve(trackInfo) string
}
class LyricsProviderManager {
+setProvider(contract) void
+fetchLyrics(trackInfo) string
}
ArtworkResolverManager --> ArtworkResolverContract : "uses"
LyricsProviderManager --> LyricsProviderContract : "uses"
```

**Diagram sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

### MenuRegistry Contribution Pattern
Modules can contribute navigation items via MenuRegistry. The typical flow:
- A module’s service provider registers a listener or bootstraps during application startup.
- The listener/provider calls MenuRegistry to add menu entries (e.g., admin links, settings pages).
- The UI layer queries MenuRegistry to render navigation consistently across modules.

```mermaid
flowchart TD
Start(["Application Boot"]) --> Register["Module Provider Boots"]
Register --> Contribute["Contribute Menu Items via MenuRegistry"]
Contribute --> Render["UI Queries MenuRegistry"]
Render --> End(["Navigation Rendered"])
```

**Diagram sources**
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

**Section sources**
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

### Dependency Management and Interface Contracts
- Use service providers to bind contracts to implementations. Providers encapsulate wiring logic and keep modules self-contained.
- Prefer manager classes to select strategies at runtime, reducing conditional logic in consumers.
- Keep event payloads minimal and stable; evolve payloads carefully to avoid breaking listeners.
- Avoid direct cross-module imports where possible; rely on contracts and managers to maintain loose coupling.

```mermaid
graph TB
ContractA["ArtworkResolverContract"]
ImplA["Concrete Resolver A"]
ImplB["Concrete Resolver B"]
ManagerA["ArtworkResolverManager"]
ContractA --> ImplA
ContractA --> ImplB
ManagerA --> ContractA
```

**Diagram sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)

## Dependency Analysis
Inter-module dependencies are minimized through contracts and managers. The following diagram highlights key relationships:

```mermaid
graph TB
CoreProv["CoreServiceProvider"]
MenuReg["MenuRegistry"]
RadioProv["RadioServiceProvider"]
Contracts["Contracts"]
Managers["Managers"]
Events["Domain Events"]
AppProv["AppServiceProvider"]
Middleware["HandleAppearance"]
AppProv --> CoreProv
AppProv --> RadioProv
CoreProv --> MenuReg
RadioProv --> Contracts
RadioProv --> Managers
RadioProv --> Events
Middleware --> MenuReg
```

**Diagram sources**
- [CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

**Section sources**
- [CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

## Performance Considerations
- Prefer async listeners for heavy operations (indexing, external API calls) to keep request latency low.
- Cache menu contributions where appropriate to reduce repeated aggregation overhead.
- Limit event payload size; pass identifiers and fetch additional data in listeners if necessary.
- Use managers to avoid repeated strategy resolution; cache strategy instances per request when safe.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and remedies:
- Missing listeners: Ensure listeners are registered in the appropriate service provider or event map. Verify that the event name matches exactly what publishers emit.
- Circular dependencies: If a listener depends on a module that also listens to its events, refactor to break cycles (e.g., use queues or split responsibilities).
- MenuRegistry conflicts: Multiple modules may attempt to register duplicate keys. Enforce unique identifiers and merge strategies within MenuRegistry.
- Contract mismatches: Implementations must adhere strictly to contract signatures. Use static analysis and tests to catch deviations early.

**Section sources**
- [MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

## Conclusion
Stream XLocal achieves robust inter-module communication by combining:
- Decoupled event-driven interactions for domain changes
- Clear interface contracts and manager-based strategy resolution
- Shared core services like MenuRegistry for dynamic UI contributions

These patterns minimize tight coupling, improve testability, and support modular growth. By adhering to contracts, managing dependencies via providers, and leveraging events judiciously, modules can evolve independently while maintaining a cohesive system.