# Provider System

<cite>
**Referenced Files in This Document**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)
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
This document explains the pluggable provider system used to integrate and manage different streaming server implementations within the Radio module. It focuses on:
- The standard contract that all providers must implement
- The service responsible for registering, instantiating, and managing provider lifecycles
- Existing provider implementations (Icecast, Shoutcast, AzuraCast, Manual)
- Service provider registration and dependency injection setup
- Practical guidance for creating custom providers, handling authentication and connections, and testing implementations
- Provider discovery mechanisms, configuration management, and error handling patterns

## Project Structure
The provider system is implemented under the Radio module with a clear separation between contracts, services, providers, configuration, and the module’s service provider.

```mermaid
graph TB
subgraph "Radio Module"
Contracts["Contracts<br/>ProviderContract"]
Services["Services<br/>ProviderManager"]
Providers["Providers<br/>Icecast / Shoutcast / AzuraCast / Manual"]
Config["Config<br/>radio.php"]
ServiceProvider["Service Provider<br/>RadioServiceProvider"]
end
ServiceProvider --> Providers
ServiceProvider --> Config
ServiceProvider --> Services
Services --> Providers
Providers --> Contracts
```

**Diagram sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- ProviderContract: Defines the standard interface that every streaming protocol provider must implement. It establishes the common methods for connection, metadata retrieval, health checks, and lifecycle operations.
- ProviderManager: Central service that registers providers, resolves them by type, instantiates them with configuration, and manages their lifecycle. It also provides discovery helpers and standardized error handling.
- RadioServiceProvider: Registers the ProviderManager and binds provider types to their concrete implementations. It loads configuration from radio.php and wires dependencies via the container.
- Concrete Providers: Icecast, Shoutcast, AzuraCast, and Manual implement the ProviderContract to support specific streaming protocols or manual entry modes.

Key responsibilities:
- Contract enforcement through a single interface
- Centralized instantiation and resolution
- Configuration-driven behavior
- Consistent error handling and diagnostics

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Architecture Overview
The provider architecture follows a contract-first design with a manager service orchestrating provider instances. The service provider bootstraps the system and binds configurations to providers.

```mermaid
classDiagram
class ProviderContract {
+ "connectionStatus()"
+ "getMetadata()"
+ "healthCheck()"
+ "configure(options)"
+ "disconnect()"
}
class ProviderManager {
- "registry : map"
- "config : array"
+ "register(type, implementation)"
+ "resolve(type)"
+ "listTypes()"
+ "create(type, options)"
}
class IcecastProvider
class ShoutcastProvider
class AzuraCastProvider
class ManualProvider
ProviderManager --> ProviderContract : "creates & uses"
IcecastProvider ..|> ProviderContract
ShoutcastProvider ..|> ProviderContract
AzuraCastProvider ..|> ProviderContract
ManualProvider ..|> ProviderContract
```

**Diagram sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

## Detailed Component Analysis

### ProviderContract Interface
The ProviderContract defines the standard contract for streaming protocol implementations. Implementers must provide consistent methods for:
- Connection status reporting
- Metadata retrieval
- Health checking
- Configuration application
- Lifecycle control (e.g., disconnect)

Design considerations:
- Methods should be idempotent where possible
- Errors should be normalized into consistent exceptions or result objects
- Timeouts and retries are left to the implementation but should respect global settings when available

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

### ProviderManager Service
The ProviderManager centralizes provider registration, resolution, and lifecycle management. Responsibilities include:
- Registering provider types to concrete classes
- Resolving providers by type
- Creating configured instances using configuration arrays
- Listing available provider types
- Providing helper utilities for discovery and validation

Lifecycle flow:
- Registration occurs during application bootstrap via the service provider
- Resolution returns a fully instantiated provider bound to its configuration
- Creation allows dynamic instantiation with runtime options

Error handling:
- Unregistered types raise explicit errors
- Invalid configuration raises validation errors
- Network failures are wrapped in domain-specific exceptions

**Section sources**
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)

### RadioServiceProvider and Dependency Injection
The RadioServiceProvider wires the provider system into the application container:
- Binds the ProviderManager as a singleton
- Registers each provider type with its concrete implementation
- Loads configuration from radio.php and injects it into the manager
- Exposes helper bindings for discovery and validation

Registration pattern:
- Use the container to bind interfaces to implementations
- Provide default configuration values
- Ensure providers are resolvable by string keys (e.g., icecast, shoutcast, azuracast, manual)

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Icecast Provider
Implements the ProviderContract for Icecast servers. Typical capabilities:
- Connect to Icecast mount points
- Retrieve current track metadata
- Check server health and listener counts
- Handle authentication if required by the server

Configuration options commonly include:
- Host and port
- Mount point path
- Authentication credentials (if applicable)
- Timeout and retry settings

Connection handling:
- Establishes HTTP requests to Icecast admin/status endpoints
- Parses responses into structured data
- Implements reconnection logic on transient failures

**Section sources**
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Shoutcast Provider
Implements the ProviderContract for Shoutcast servers. Typical capabilities:
- Query Shoutcast status endpoints
- Extract metadata and listener information
- Validate server availability

Configuration options commonly include:
- Host and port
- Admin password or API key
- Request timeouts

Connection handling:
- Uses HTTP calls to Shoutcast status pages or APIs
- Normalizes response formats across versions
- Handles authentication headers or query parameters

**Section sources**
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### AzuraCast Provider
Implements the ProviderContract for AzuraCast-managed stations. Typical capabilities:
- Interact with AzuraCast API endpoints
- Fetch station metadata and health metrics
- Manage station state via authenticated API calls

Configuration options commonly include:
- Base URL of AzuraCast instance
- API key or token
- Station identifier
- Request timeouts and retry policies

Connection handling:
- Authenticates using API tokens
- Performs REST calls to AzuraCast endpoints
- Maps API responses to internal DTOs

**Section sources**
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Manual Provider
Implements the ProviderContract for manually configured streams without automated discovery. Typical capabilities:
- Accept static configuration for stream URLs and metadata
- Provide minimal health checks based on endpoint reachability
- Support fallback behaviors when remote endpoints are unavailable

Configuration options commonly include:
- Stream URL(s)
- Static metadata overrides
- Basic timeout settings

Connection handling:
- Validates provided URLs
- Performs lightweight connectivity checks
- Returns preconfigured metadata when live checks fail

**Section sources**
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Provider Discovery and Configuration Management
Discovery mechanism:
- ProviderManager maintains a registry of supported types
- RadioServiceProvider populates the registry at boot
- Consumers can list available types and resolve implementations dynamically

Configuration management:
- radio.php defines defaults and per-type options
- ProviderManager merges defaults with runtime options
- Validation ensures required fields are present before instantiation

```mermaid
sequenceDiagram
participant App as "Application"
participant SP as "RadioServiceProvider"
participant PM as "ProviderManager"
participant Cfg as "Config radio.php"
participant Prov as "Concrete Provider"
App->>SP : Bootstraps module
SP->>PM : register("icecast", IcecastProvider)
SP->>PM : register("shoutcast", ShoutcastProvider)
SP->>PM : register("azuracast", AzuraCastProvider)
SP->>PM : register("manual", ManualProvider)
SP->>PM : setConfig(Cfg.read())
App->>PM : resolve("icecast")
PM-->>App : Provider instance
App->>Prov : configure(options)
App->>Prov : healthCheck()
```

**Diagram sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Dependency Analysis
The provider system exhibits low coupling through the ProviderContract and centralized orchestration via ProviderManager. The service provider acts as the composition root, binding types to implementations and injecting configuration.

```mermaid
graph LR
RadioServiceProvider["RadioServiceProvider"] --> ProviderManager["ProviderManager"]
RadioServiceProvider --> Config["radio.php"]
ProviderManager --> IcecastProvider["IcecastProvider"]
ProviderManager --> ShoutcastProvider["ShoutcastProvider"]
ProviderManager --> AzuraCastProvider["AzuraCastProvider"]
ProviderManager --> ManualProvider["ManualProvider"]
IcecastProvider --> ProviderContract["ProviderContract"]
ShoutcastProvider --> ProviderContract
AzuraCastProvider --> ProviderContract
ManualProvider --> ProviderContract
```

**Diagram sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

## Performance Considerations
- Prefer lazy initialization for heavy network operations; only connect when needed
- Cache metadata and health results with short TTLs to reduce external calls
- Use connection pooling or persistent HTTP clients where appropriate
- Implement exponential backoff and jitter for retries
- Avoid synchronous blocking calls in request paths; offload to background jobs when feasible

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and strategies:
- Unregistered provider type: Ensure the provider is registered in the service provider and the type key matches configuration
- Missing configuration fields: Validate required options before instantiation; use radio.php defaults and runtime overrides
- Authentication failures: Verify credentials and scopes; log detailed error messages without exposing secrets
- Network timeouts: Increase timeouts cautiously; implement retries with backoff; check firewall and DNS resolution
- Inconsistent metadata formats: Normalize responses in the provider; add robust parsing and fallbacks

Diagnostic steps:
- List available provider types via the manager
- Resolve a provider and inspect its configuration
- Perform a health check and capture error details
- Review logs for HTTP status codes and exception traces

**Section sources**
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Conclusion
The pluggable provider system offers a clean, extensible architecture for integrating multiple streaming protocols. By adhering to the ProviderContract and leveraging ProviderManager and RadioServiceProvider, developers can add new providers with minimal friction while maintaining consistent behavior, configuration, and error handling.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Creating a Custom Streaming Protocol Provider
Steps:
- Implement the ProviderContract with methods for connection, metadata retrieval, health checks, configuration, and lifecycle control
- Create a dedicated class under modules/Radio/Providers/<YourProvider>/YourProviderProvider.php
- Register the provider in RadioServiceProvider using the manager’s registration method
- Add configuration keys and defaults in radio.php
- Wire any additional dependencies via constructor injection

Practical examples:
- Implementing authentication: Add credential handling in configure and apply headers or tokens in connection methods
- Managing connections: Use timeouts, retries, and graceful degradation when endpoints are unreachable
- Testing providers: Mock HTTP clients and configuration; assert metadata parsing and error paths

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)