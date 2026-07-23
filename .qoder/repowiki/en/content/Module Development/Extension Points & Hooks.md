# Extension Points & Hooks

<cite>
**Referenced Files in This Document**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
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
This document explains the extension points and hooks in Stream XLocal with a focus on:
- Contract-based architecture using interfaces for pluggable components
- Strategy pattern implementations in ArtworkResolverManager and LyricsProviderManager
- Event-driven patterns for decoupled communication between modules
- Practical examples for implementing custom providers, listeners, and subscribers
- Hook registration, priority handling, and error isolation
- Best practices for maintaining backward compatibility when extending core functionality

The goal is to help developers extend Stream XLocal safely and predictably while preserving stability and performance.

## Project Structure
Stream XLocal organizes extensibility primarily under the Radio module:
- Contracts define stable interfaces for providers and resolvers
- Managers implement strategy orchestration and selection logic
- Concrete providers/resolvers implement domain-specific strategies
- Service Providers register bindings and services
- Events enable decoupled communication across modules

```mermaid
graph TB
subgraph "Contracts"
C1["ProviderContract"]
C2["ArtworkResolverContract"]
C3["LyricsProviderContract"]
end
subgraph "Managers (Strategy Orchestration)"
M1["ArtworkResolverManager"]
M2["LyricsProviderManager"]
end
subgraph "Artwork Resolvers"
R1["ItunesArtworkResolver"]
R2["LastfmArtworkResolver"]
R3["SpotifyArtworkResolver"]
end
subgraph "Lyrics Providers"
L1["ChartlyricsProvider"]
L2["GeniusLyricsProvider"]
L3["MusixmatchProvider"]
L4["XLocalProvider"]
end
subgraph "Services"
S1["MetadataService"]
S2["LyricsService"]
S3["RadioServiceProvider"]
end
subgraph "Events"
E1["StationCreated"]
E2["TrackChanged"]
E3["ListenersUpdated"]
end
C1 --> M1
C2 --> M1
C3 --> M2
M1 --> R1
M1 --> R2
M1 --> R3
M2 --> L1
M2 --> L2
M2 --> L3
M2 --> L4
S1 --> M1
S2 --> M2
S3 --> M1
S3 --> M2
E1 --> S1
E2 --> S1
E3 --> S2
```

**Diagram sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

## Core Components
- ProviderContract defines the base contract for all providers, ensuring consistent lifecycle and capability checks.
- ArtworkResolverContract specifies how artwork resolvers should resolve cover images given track metadata.
- LyricsProviderContract defines the interface for lyrics providers, including search and retrieval methods.
- ArtworkResolverManager implements the strategy pattern to select and execute an appropriate artwork resolver based on configuration or heuristics.
- LyricsProviderManager implements the strategy pattern to choose and invoke a lyrics provider according to availability and priority.
- MetadataService and LyricsService orchestrate business workflows by delegating to managers and providers.
- RadioServiceProvider registers contracts, managers, and concrete providers into the service container.

Key responsibilities:
- Contracts provide stable APIs that implementations must honor.
- Managers encapsulate selection logic and error isolation across strategies.
- Services coordinate higher-level flows and expose clean APIs to controllers and jobs.

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

## Architecture Overview
The system uses three complementary patterns:
- Contract-based design for pluggability
- Strategy pattern for interchangeable algorithms
- Event-driven communication for decoupling

```mermaid
classDiagram
class ProviderContract {
+supports() bool
+getCapabilities() array
}
class ArtworkResolverContract {
+resolve(trackMeta) Result
+getName() string
}
class LyricsProviderContract {
+search(query) Results
+fetch(id) Result
+getName() string
}
class ArtworkResolverManager {
-strategies map
+register(name, strategy) void
+resolve(trackMeta) Result
}
class LyricsProviderManager {
-providers map
+register(name, provider) void
+search(query) Results
}
class ItunesArtworkResolver
class LastfmArtworkResolver
class SpotifyArtworkResolver
class ChartlyricsProvider
class GeniusLyricsProvider
class MusixmatchProvider
class XLocalProvider
ProviderContract <|.. ArtworkResolverContract
ProviderContract <|.. LyricsProviderContract
ArtworkResolverManager --> ArtworkResolverContract : "uses"
LyricsProviderManager --> LyricsProviderContract : "uses"
ArtworkResolverContract <|-- ItunesArtworkResolver
ArtworkResolverContract <|-- LastfmArtworkResolver
ArtworkResolverContract <|-- SpotifyArtworkResolver
LyricsProviderContract <|-- ChartlyricsProvider
LyricsProviderContract <|-- GeniusLyricsProvider
LyricsProviderContract <|-- MusixmatchProvider
LyricsProviderContract <|-- XLocalProvider
```

**Diagram sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)

## Detailed Component Analysis

### Contract-Based Architecture
- ProviderContract establishes baseline capabilities such as support checks and capability enumeration. Implementations can signal readiness and features via these methods.
- ArtworkResolverContract standardizes artwork resolution inputs and outputs, enabling multiple resolvers to be swapped without changing consumers.
- LyricsProviderContract standardizes lyrics search and fetch operations, allowing multiple external sources to be used interchangeably.

Best practices:
- Keep contracts minimal and stable; avoid breaking changes to method signatures.
- Use descriptive return types and clear error semantics.
- Provide default behaviors where possible to ease implementation.

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)

### Strategy Pattern in ArtworkResolverManager
ArtworkResolverManager selects and executes artwork resolvers based on configuration or runtime conditions. It maintains a registry of strategies keyed by name and delegates resolution calls to the chosen strategy.

```mermaid
sequenceDiagram
participant Caller as "MetadataService"
participant Manager as "ArtworkResolverManager"
participant Strategy as "ArtworkResolverContract"
participant Resolver as "Concrete Resolver"
Caller->>Manager : "resolve(trackMeta)"
Manager->>Manager : "selectStrategy(trackMeta)"
Manager->>Strategy : "resolve(trackMeta)"
Strategy-->>Manager : "Result or null"
Manager-->>Caller : "Result or fallback"
```

Implementation notes:
- Registration occurs during service provider bootstrapping.
- Selection may consider availability, configuration, and heuristics.
- Error isolation ensures one failing strategy does not break others.

**Diagram sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)

### Strategy Pattern in LyricsProviderManager
LyricsProviderManager orchestrates multiple lyrics providers, selecting the best candidate based on configuration, availability, and priority. It exposes search and fetch operations that delegate to the selected provider.

```mermaid
sequenceDiagram
participant Caller as "LyricsService"
participant Manager as "LyricsProviderManager"
participant Provider as "LyricsProviderContract"
participant Impl as "Concrete Provider"
Caller->>Manager : "search(query)"
Manager->>Manager : "pickProvider(query)"
Manager->>Provider : "search(query)"
Provider-->>Manager : "Results or empty"
Manager-->>Caller : "Results or next provider"
```

Implementation notes:
- Providers are registered with names and optional priorities.
- The manager attempts providers in order until results are found or all are exhausted.
- Errors from one provider do not propagate to others unless configured to fail fast.

**Diagram sources**
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)

**Section sources**
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)

### Event-Driven Communication
Stream XLocal emits events to decouple modules and allow side effects without tight coupling. Examples include station lifecycle and playback updates.

```mermaid
sequenceDiagram
participant Domain as "Domain Logic"
participant Bus as "Event Dispatcher"
participant ListenerA as "Listener A"
participant ListenerB as "Listener B"
Domain->>Bus : "emit(StationCreated)"
Bus->>ListenerA : "handle(event)"
Bus->>ListenerB : "handle(event)"
Note over ListenerA,ListenerB : "Independent side effects<br/>e.g., notifications, analytics"
```

Common events:
- StationCreated: emitted when a new station is created
- TrackChanged: emitted when the current track changes
- ListenersUpdated: emitted when listener counts change

Listeners can perform tasks like sending notifications, updating dashboards, or logging metrics.

**Diagram sources**
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

**Section sources**
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

### Practical Examples

#### Implementing a Custom Artwork Resolver
Steps:
- Create a class implementing ArtworkResolverContract
- Implement resolve to return image data or null if unavailable
- Register the resolver with ArtworkResolverManager in a service provider
- Optionally configure priority or conditional activation

Registration example path:
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)

**Section sources**
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)

#### Implementing a Custom Lyrics Provider
Steps:
- Create a class implementing LyricsProviderContract
- Implement search and fetch methods with robust error handling
- Register the provider with LyricsProviderManager in a service provider
- Set priority to control selection order

Registration example path:
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

**Section sources**
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

#### Creating a Listener for Events
Steps:
- Create a listener class with a handle method accepting the event
- Subscribe the listener to relevant events in a service provider
- Ensure idempotency and graceful degradation on failures

Example event paths:
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

**Section sources**
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

### Hook Registration, Priority Handling, and Error Isolation
- Registration: Providers and resolvers are registered through managers within service providers. This centralizes configuration and allows dynamic discovery.
- Priority: Managers typically maintain ordered registries. Higher-priority strategies are attempted first. Adjust priorities to influence selection behavior.
- Error Isolation: Managers should catch exceptions per strategy/provider and continue with alternatives. Failures must not crash the caller; instead, they should fall back or return partial results.

Operational guidance:
- Always validate provider support before invoking heavy operations.
- Wrap external calls in try/catch blocks and log errors without surfacing them to callers.
- Prefer short-circuiting on success to minimize latency.

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

### Backward Compatibility Best Practices
- Evolve contracts conservatively: add optional parameters with defaults rather than changing existing signatures.
- Introduce new strategies/providers without removing old ones; deprecate gradually.
- Use feature flags or capability checks to gate new behavior behind configuration.
- Maintain versioned endpoints or adapters when integrating with external APIs.
- Write tests for both old and new behaviors to ensure no regressions.

[No sources needed since this section provides general guidance]

## Dependency Analysis
The following diagram shows key dependencies among contracts, managers, and concrete implementations.

```mermaid
graph LR
C1["ProviderContract"] --> C2["ArtworkResolverContract"]
C1 --> C3["LyricsProviderContract"]
M1["ArtworkResolverManager"] --> C2
M2["LyricsProviderManager"] --> C3
R1["ItunesArtworkResolver"] --> C2
R2["LastfmArtworkResolver"] --> C2
R3["SpotifyArtworkResolver"] --> C2
L1["ChartlyricsProvider"] --> C3
L2["GeniusLyricsProvider"] --> C3
L3["MusixmatchProvider"] --> C3
L4["XLocalProvider"] --> C3
S1["MetadataService"] --> M1
S2["LyricsService"] --> M2
SP["RadioServiceProvider"] --> M1
SP --> M2
```

**Diagram sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ArtworkResolverContract.php](file://modules/Radio/Contracts/ArtworkResolverContract.php)
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

## Performance Considerations
- Prefer lightweight capability checks before expensive network calls.
- Cache results at the service layer when appropriate to reduce repeated work.
- Use timeouts and retries with exponential backoff for external API calls.
- Avoid blocking operations in event listeners; offload to queues if necessary.
- Profile strategy selection paths to minimize overhead in hot loops.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Provider not invoked: verify registration in the service provider and correct naming/priority.
- Empty results: check provider availability and credentials; inspect logs for transient errors.
- High latency: measure per-provider response times; adjust priority or disable slow providers.
- Event side effects: ensure listeners are idempotent and handle missing data gracefully.

Diagnostic steps:
- Enable detailed logging around manager selection and provider invocation.
- Validate contracts with unit tests covering happy and failure paths.
- Use feature flags to toggle experimental providers during rollout.

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

## Conclusion
Stream XLocal’s extension model combines contracts, strategy managers, and events to deliver a flexible and resilient platform. By adhering to stable interfaces, registering providers with clear priorities, isolating errors, and leveraging events for decoupling, you can extend functionality safely while maintaining backward compatibility and strong performance characteristics.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Quick Start: Adding a New Lyrics Provider
- Implement LyricsProviderContract
- Register with LyricsProviderManager in a service provider
- Configure priority and credentials
- Test search and fetch flows

Reference paths:
- [LyricsProviderContract.php](file://modules/Radio/Contracts/LyricsProviderContract.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)

### Quick Start: Subscribing to Events
- Create a listener class with a handle method
- Subscribe to events in a service provider
- Handle edge cases and avoid long-running tasks in synchronous handlers

Reference paths:
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)