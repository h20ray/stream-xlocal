# Streaming Protocol Configuration

<cite>
**Referenced Files in This Document**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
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
This document explains how streaming protocol configuration and management work in the Radio module. It covers the pluggable provider architecture for Icecast, Shoutcast, AzuraCast, and manual streaming sources; provider registration and discovery; authentication methods; connection parameters; capability detection; dynamic loading via a provider manager; fallback mechanisms; and a unified API abstraction used by controllers and services. Practical examples are provided for configuring each protocol, setting credentials, testing connections, and troubleshooting connectivity issues. Finally, it details how to develop custom providers using the ProviderContract interface and register them.

## Project Structure
The streaming subsystem is implemented under modules/Radio with clear separation between contracts, providers, services, actions, HTTP requests, and controllers:
- Contracts define the provider interface.
- Providers implement protocol-specific logic for Icecast, Shoutcast, AzuraCast, and Manual streams.
- Services orchestrate health checks, metadata retrieval, and station operations.
- Actions encapsulate discrete workflows like discovery, validation, and metadata refresh.
- HTTP requests validate inputs from admin UIs.
- Controllers expose endpoints that use services and actions.

```mermaid
graph TB
subgraph "Radio Module"
C["Contracts<br/>ProviderContract"]
Pm["Services<br/>ProviderManager"]
Svc["Services<br/>HealthService / MetadataService / StationService"]
Act["Actions<br/>Discover / Validate / RefreshMetadata"]
ProvI["Providers<br/>IcecastProvider"]
ProvS["Providers<br/>ShoutcastProvider"]
ProvA["Providers<br/>AzuraCastProvider"]
ProvM["Providers<br/>ManualProvider"]
Req["HTTP Requests<br/>CreateStationRequest / UpdateStationRequest"]
Ctrl["Controllers<br/>RadioController / RadioSettingsController"]
Conf["Config<br/>radio.php"]
end
C --> ProvI
C --> ProvS
C --> ProvA
C --> ProvM
Pm --> ProvI
Pm --> ProvS
Pm --> ProvA
Pm --> ProvM
Svc --> Pm
Act --> Svc
Req --> Ctrl
Ctrl --> Svc
Conf --> Pm
```

**Diagram sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- ProviderContract: Defines the required methods every streaming provider must implement (e.g., connection test, metadata fetch, capability flags).
- ProviderManager: Registers providers, resolves them by type, and provides a unified facade for services and actions.
- Built-in Providers:
  - IcecastProvider: Implements Icecast-specific connection and metadata handling.
  - ShoutcastProvider: Implements Shoutcast-specific connection and metadata handling.
  - AzuraCastProvider: Integrates with AzuraCast APIs for stream status and metadata.
  - ManualProvider: Represents manually configured direct stream URLs without server-side probing.
- Services:
  - HealthService: Uses providers to check reachability and latency.
  - MetadataService: Uses providers to retrieve current track info and artwork.
  - StationService: Coordinates creation, updates, and lifecycle of stations across providers.
- Actions:
  - DiscoverStationAction: Discovers stations from known registries or APIs.
  - ValidateStationAction: Validates configuration and connectivity before saving.
  - RefreshMetadataAction: Triggers metadata refresh jobs and caches results.
- HTTP Layer:
  - CreateStationRequest / UpdateStationRequest: Validate user input for station configuration.
  - RadioController / RadioSettingsController: Expose endpoints to manage stations and settings.

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)

## Architecture Overview
The system uses a provider-based architecture where each streaming protocol is encapsulated in its own provider class implementing a common contract. The ProviderManager centralizes registration and resolution, enabling dynamic loading and consistent behavior across protocols. Services and actions depend on the contract rather than concrete implementations, allowing easy extension and replacement.

```mermaid
classDiagram
class ProviderContract {
+identify() string
+capabilities() array
+testConnection(params) bool
+fetchMetadata(params) MetadataInfo
+getListeners(params) ListenersInfo
}
class ProviderManager {
+register(type, providerClass) void
+resolve(type) ProviderContract
+listTypes() array
}
class IcecastProvider
class ShoutcastProvider
class AzuraCastProvider
class ManualProvider
class HealthService
class MetadataService
class StationService
ProviderContract <|.. IcecastProvider
ProviderContract <|.. ShoutcastProvider
ProviderContract <|.. AzuraCastProvider
ProviderContract <|.. ManualProvider
ProviderManager --> ProviderContract : "resolves"
HealthService --> ProviderManager : "uses"
MetadataService --> ProviderManager : "uses"
StationService --> ProviderManager : "uses"
```

**Diagram sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

## Detailed Component Analysis

### Provider Contract and Manager
- ProviderContract defines the minimal set of methods all providers must implement:
  - Identification and capabilities enumeration.
  - Connection testing against remote servers.
  - Metadata fetching and listener count retrieval.
- ProviderManager:
  - Registers providers by type during service bootstrapping.
  - Resolves a provider instance given a type string.
  - Provides a list of available types for UI selection.

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant Controller as "RadioController"
participant Service as "StationService"
participant Manager as "ProviderManager"
participant Provider as "Concrete Provider"
Admin->>Controller : "POST /admin/stations"
Controller->>Service : "createStation(request)"
Service->>Manager : "resolve(type)"
Manager-->>Service : "Provider instance"
Service->>Provider : "testConnection(params)"
Provider-->>Service : "bool"
Service->>Provider : "fetchMetadata(params)"
Provider-->>Service : "MetadataInfo"
Service-->>Controller : "Station created"
Controller-->>Admin : "Success response"
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)

### Icecast Provider
- Purpose: Connect to Icecast servers, verify mountpoint availability, and retrieve metadata and listener counts.
- Authentication: Typically uses mountpoint URL and optional password if required by the server.
- Capabilities: Supports metadata broadcasting and listener counting when enabled on the server.
- Connection Parameters: Host, port, mountpoint, protocol (http/https), optional auth token/password.

```mermaid
flowchart TD
Start(["Start"]) --> BuildUrl["Build Mountpoint URL"]
BuildUrl --> TestConn["Test HTTP HEAD/GET to Mountpoint"]
TestConn --> ConnOk{"Connection OK?"}
ConnOk --> |No| Fail["Return failure"]
ConnOk --> |Yes| FetchMeta["Fetch Metadata Endpoint"]
FetchMeta --> MetaOk{"Metadata Available?"}
MetaOk --> |No| Fallback["Use last known metadata"]
MetaOk --> |Yes| ParseMeta["Parse Metadata"]
ParseMeta --> Return(["Return MetadataInfo"])
Fallback --> Return
Fail --> End(["End"])
Return --> End
```

**Diagram sources**
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)

**Section sources**
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)

### Shoutcast Provider
- Purpose: Interact with Shoutcast servers to check stream status and metadata.
- Authentication: May require admin credentials for certain endpoints; public endpoints may be accessible without auth.
- Capabilities: Stream status, basic metadata, listener counts depending on server version.
- Connection Parameters: Host, port, stream path, optional admin credentials.

```mermaid
sequenceDiagram
participant Service as "HealthService"
participant Manager as "ProviderManager"
participant Provider as "ShoutcastProvider"
Service->>Manager : "resolve('shoutcast')"
Manager-->>Service : "ShoutcastProvider"
Service->>Provider : "testConnection(params)"
Provider-->>Service : "bool"
Service->>Provider : "fetchMetadata(params)"
Provider-->>Service : "MetadataInfo"
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)

**Section sources**
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### AzuraCast Provider
- Purpose: Integrate with AzuraCast instances via their API to obtain stream status, metadata, and administrative functions.
- Authentication: Requires API key or token configured per AzuraCast instance.
- Capabilities: Full metadata, listeners, and administrative controls depending on permissions.
- Connection Parameters: Base URL, API key, station ID, endpoint paths.

```mermaid
flowchart TD
Start(["Start"]) --> Auth["Authenticate with API Key"]
Auth --> CallAPI["Call AzuraCast API Endpoints"]
CallAPI --> Status{"Status OK?"}
Status --> |No| Error["Handle API Error"]
Status --> |Yes| GetMeta["Get Current Track Metadata"]
GetMeta --> Cache["Cache Metadata"]
Cache --> Return(["Return MetadataInfo"])
Error --> Return
```

**Diagram sources**
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)

**Section sources**
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)

### Manual Provider
- Purpose: Represent a direct stream URL without server-side probing. Useful for generic HLS/DASH or raw audio streams.
- Authentication: Not applicable; relies on the URL itself (may include tokens in query strings).
- Capabilities: Limited to playback; no metadata or listener counts unless embedded in the stream.
- Connection Parameters: Direct URL, optional headers or tokens embedded in URL.

```mermaid
flowchart TD
Start(["Start"]) --> ValidateUrl["Validate URL Format"]
ValidateUrl --> UrlOk{"URL Valid?"}
UrlOk --> |No| Fail["Return validation error"]
UrlOk --> |Yes| UseDirect["Use Direct URL for Playback"]
UseDirect --> NoMeta["No Server-Side Metadata"]
NoMeta --> Return(["Return Minimal Info"])
Fail --> End(["End"])
Return --> End
```

**Diagram sources**
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

**Section sources**
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

### Provider Registration and Dynamic Loading
- Registration occurs during service bootstrapping, typically within the RadioServiceProvider.
- ProviderManager maintains a registry mapping type strings to provider classes.
- Resolution returns an instantiated provider ready for use by services and actions.

```mermaid
sequenceDiagram
participant Boot as "RadioServiceProvider"
participant Manager as "ProviderManager"
participant Registry as "Registry Map"
Boot->>Manager : "register('icecast', IcecastProvider)"
Boot->>Manager : "register('shoutcast', ShoutcastProvider)"
Boot->>Manager : "register('azuracast', AzuraCastProvider)"
Boot->>Manager : "register('manual', ManualProvider)"
Manager->>Registry : "Store mappings"
```

**Diagram sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)

### Validation and Discovery Workflows
- ValidateStationAction ensures configuration correctness and connectivity before persisting station data.
- DiscoverStationAction queries external registries or APIs to pre-populate station configurations.
- RefreshMetadataAction triggers background jobs to update cached metadata.

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant Controller as "RadioController"
participant Action as "ValidateStationAction"
participant Manager as "ProviderManager"
participant Provider as "Concrete Provider"
Admin->>Controller : "POST /admin/stations/validate"
Controller->>Action : "handle(request)"
Action->>Manager : "resolve(type)"
Manager-->>Action : "Provider instance"
Action->>Provider : "testConnection(params)"
Provider-->>Action : "bool"
Action-->>Controller : "Validation result"
Controller-->>Admin : "Response"
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

**Section sources**
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)

### Configuration Options
- radio.php contains module-level configuration such as default timeouts, retry policies, and feature toggles for metadata caching and health checks.
- These options influence provider behavior globally and can be overridden per-station where supported.

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)

## Dependency Analysis
The following diagram shows how components depend on each other:

```mermaid
graph TB
Ctrl["RadioController"] --> Svc["StationService"]
Svc --> PM["ProviderManager"]
PM --> PC["ProviderContract"]
PC --> PI["IcecastProvider"]
PC --> PS["ShoutcastProvider"]
PC --> PA["AzuraCastProvider"]
PC --> PMv["ManualProvider"]
Svc --> HS["HealthService"]
Svc --> MS["MetadataService"]
ActV["ValidateStationAction"] --> Svc
ActD["DiscoverStationAction"] --> Svc
ActR["RefreshMetadataAction"] --> MS
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)

## Performance Considerations
- Prefer lightweight connection tests (HEAD requests) for health checks to reduce bandwidth.
- Cache metadata responses with short TTLs to avoid frequent remote calls.
- Use asynchronous jobs for metadata refresh to prevent blocking UI interactions.
- Limit retries and apply exponential backoff for network errors.
- For AzuraCast, batch API calls where possible and respect rate limits.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common connectivity issues and resolutions:
- DNS resolution failures: Verify hostnames and ensure internal DNS resolvers are reachable.
- TLS handshake errors: Confirm certificate validity and trust chain; adjust timeout settings if necessary.
- Authentication failures: Check API keys, passwords, and scopes; ensure correct endpoints are used.
- Mountpoint not found: Validate mountpoint paths and server configuration; confirm stream is active.
- CORS or proxy restrictions: Ensure reverse proxies allow required headers and methods.

Operational steps:
- Use the validation endpoint to test connections before saving station configurations.
- Inspect health logs and metadata cache entries for recent failures.
- Enable debug logging temporarily to capture detailed request/response traces.

**Section sources**
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)

## Conclusion
The Radio module’s streaming subsystem leverages a clean provider contract and manager to abstract multiple streaming protocols behind a unified API. This design enables flexible configuration, robust health and metadata operations, and straightforward extensibility for new protocols. By following the configuration and troubleshooting guidance herein, administrators can reliably integrate Icecast, Shoutcast, AzuraCast, and manual streams into the platform.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Configuration Examples
- Icecast:
  - Set host, port, mountpoint, and optional password.
  - Use validation endpoint to confirm connectivity.
  - Enable metadata broadcasting on the server side if desired.
- Shoutcast:
  - Provide host, port, and stream path.
  - If admin endpoints are required, configure credentials securely.
  - Test connection and review listener metrics.
- AzuraCast:
  - Configure base URL and API key.
  - Select station ID and verify permissions.
  - Use discovery to auto-populate fields where supported.
- Manual:
  - Enter a direct stream URL (HLS/DASH/raw).
  - Embed tokens in the URL if needed.
  - Expect limited metadata and listener information.

**Section sources**
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)

### Custom Provider Development
To add a new streaming protocol:
- Implement ProviderContract with required methods:
  - identify(): Return a stable type identifier.
  - capabilities(): Enumerate supported features (metadata, listeners, etc.).
  - testConnection(params): Validate connectivity and return a boolean.
  - fetchMetadata(params): Retrieve current track info and return MetadataInfo.
  - getListeners(params): Return listener count and related info.
- Register the provider in RadioServiceProvider:
  - Call ProviderManager::register with your type and provider class.
- Wire up any additional configuration in radio.php if needed.
- Test using the validation endpoint and monitor health/metadata services.

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)