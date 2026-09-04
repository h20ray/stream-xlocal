# Real-time APIs

<cite>
**Referenced Files in This Document**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [front.php](file://modules/Radio/Routes/front.php)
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
This document describes Stream XLocal’s real-time communication APIs. Three interchangeable transports exist on the frontend — Server-Sent Events (`resources/js/composables/useRadioSSE.ts`), Laravel Reverb WebSockets (`useRadioWebSocket.ts`, broadcasting `TrackChanged`, `MetadataUpdated`, and `ListenersUpdated` events from `modules/Radio/Events/`), and Centrifugo (`useRadioCentrifugo.ts`). This page explains how clients establish connections, subscribe to live station updates, and process event streams for listener count changes, metadata updates, and track changes. It also covers authentication mechanisms, connection lifecycle management, performance considerations, and production-grade error handling strategies.

## Project Structure
The SSE feature is implemented across the Radio module:
- Frontend client composable that manages SSE connections and event dispatching
- Backend events that represent domain changes (status, metadata, track, listeners, health)
- Routes and controllers that expose the SSE endpoint(s)

```mermaid
graph TB
subgraph "Client"
C1["useRadioSSE.ts"]
end
subgraph "Server"
R1["Routes<br/>api.php / front.php"]
H1["FrontController.php"]
E1["Events<br/>StationStatusChanged.php"]
E2["Events<br/>MetadataUpdated.php"]
E3["Events<br/>TrackChanged.php"]
E4["Events<br/>StationHealthUpdated.php"]
E5["Events<br/>ListenersUpdated.php"]
end
C1 --> |"HTTP GET /sse"| R1
R1 --> H1
H1 --> |"Emit events"| E1
H1 --> E2
H1 --> E3
H1 --> E4
H1 --> E5
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

## Core Components
- Client-side SSE manager: A composable that opens an SSE connection, handles reconnection, and routes events to application state.
- Server-side events: Domain events representing station status changes, metadata updates, track changes, listener counts, and health updates.
- Routing and controller: Exposes the SSE endpoint and emits events to connected clients.

Key responsibilities:
- Connection establishment and lifecycle management on the client
- Event emission and broadcasting from the server
- Consistent payload structures for each event type

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)

## Architecture Overview
The SSE architecture follows a publish-subscribe model:
- The client connects to the SSE endpoint via HTTP GET with appropriate headers or query parameters for authentication.
- The server authenticates the request and maintains a long-lived response stream.
- When domain events occur, the server publishes them over the open SSE connection.
- The client receives typed events and updates UI/state accordingly.

```mermaid
sequenceDiagram
participant Client as "Browser Client"
participant Router as "Routes"
participant Controller as "FrontController"
participant Bus as "Event Bus"
participant Events as "Domain Events"
Client->>Router : "GET /radio/sse?token=..."
Router->>Controller : "Dispatch request"
Controller->>Controller : "Authenticate and authorize"
Controller-->>Client : "200 OK + text/event-stream"
Note over Client,Controller : "Connection established"
Controller->>Bus : "Publish event"
Bus->>Events : "Create event instance"
Events-->>Bus : "Serialized payload"
Bus-->>Controller : "Streamed event"
Controller-->>Client : "event : <type>\ndata : <payload>"
```

**Diagram sources**
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

## Detailed Component Analysis

### SSE Endpoint and Authentication
- Endpoint structure:
  - Public-facing route under the Radio module routes file.
  - Accepts an HTTP GET request with optional query parameters for authentication and filtering.
- Authentication:
  - Typically uses a token-based approach passed via query parameter or header.
  - The controller validates the token and scopes access to specific stations if needed.
- Response:
  - Returns HTTP 200 with Content-Type set to text/event-stream.
  - Maintains a persistent connection until the client disconnects or the server closes it.

Implementation references:
- Route registration and path definitions
- Controller logic for authentication and streaming

**Section sources**
- [api.php](file://modules/Radio/Routes/api.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)

### Client SSE Manager (useRadioSSE)
Responsibilities:
- Establishes an SSE connection to the configured endpoint.
- Handles connection lifecycle: connect, reconnect, and close.
- Parses incoming events and dispatches them to subscribers.
- Manages backoff and retry policies for robustness.

Typical usage patterns:
- Initialize the composable with configuration (endpoint URL, auth token).
- Subscribe to specific event types.
- Handle errors and reconnections transparently.

```mermaid
flowchart TD
Start(["Initialize useRadioSSE"]) --> Connect["Open SSE connection"]
Connect --> AuthCheck{"Auth valid?"}
AuthCheck --> |No| Error["Handle auth error"]
AuthCheck --> |Yes| Listen["Listen for events"]
Listen --> EventReceived{"Event received?"}
EventReceived --> |Yes| Dispatch["Dispatch to subscribers"]
EventReceived --> |No| Wait["Wait for next event"]
Wait --> EventReceived
Listen --> ReconnectNeeded{"Connection lost?"}
ReconnectNeeded --> |Yes| Backoff["Apply exponential backoff"]
Backoff --> Connect
ReconnectNeeded --> |No| Listen
Error --> End(["Stop or retry later"])
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### Event Types and Payload Structures
The following event types are available for real-time updates:

- StationStatusChanged
  - Purpose: Notifies when a station’s operational status changes (e.g., online/offline).
  - Typical fields: station identifier, previous status, new status, timestamp.

- MetadataUpdated
  - Purpose: Broadcasts updated metadata such as title, artist, album, artwork URLs.
  - Typical fields: station identifier, metadata object, update timestamp.

- TrackChanged
  - Purpose: Indicates a change in the currently playing track.
  - Typical fields: station identifier, track details (title, artist, duration), play start time.

- StationHealthUpdated
  - Purpose: Provides health metrics like latency, bitrate, uptime, or error rates.
  - Typical fields: station identifier, health metrics, last checked timestamp.

- ListenersUpdated
  - Purpose: Reports current listener counts or audience growth.
  - Typical fields: station identifier, current listeners, peak listeners, timestamp.

Notes:
- Each event is streamed as an SSE message with a distinct event name and JSON data payload.
- Clients should be resilient to missing or extra fields due to schema evolution.

**Section sources**
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)

### Connection Lifecycle Management
- Establishment:
  - Client sends an authenticated GET request to the SSE endpoint.
  - Server validates credentials and returns a persistent stream.
- Maintenance:
  - Client monitors keep-alive signals and reconnects on failure.
  - Server may send periodic comments or ping messages to maintain connectivity through proxies.
- Termination:
  - Client can explicitly close the connection when no longer needed.
  - Server may terminate idle connections after a configurable timeout.

Best practices:
- Use exponential backoff with jitter for reconnection attempts.
- Implement idempotent event processing to handle duplicates during reconnection.
- Scope subscriptions per station to reduce noise and memory usage.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)

### Client Implementation Examples
- Establishing a connection:
  - Initialize the SSE composable with endpoint and token.
  - Ensure the token is refreshed before expiration.
- Handling events:
  - Subscribe to event types and update local state.
  - Debounce high-frequency events (e.g., listener counts) if necessary.
- Managing reconnections:
  - Configure retry intervals and maximum retries.
  - Persist last known state to recover after reconnect.
- Processing real-time data:
  - Normalize payloads into application models.
  - Throttle UI updates to avoid excessive re-renders.

References:
- Composable API surface and configuration options
- Event subscription methods and callbacks

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Dependency Analysis
The SSE system depends on clear separation between routing, controller logic, and domain events:
- Routes define the public endpoint.
- Controller enforces authentication and orchestrates event emission.
- Events encapsulate payload structures and semantics.

```mermaid
graph LR
Routes["Routes (api.php / front.php)"] --> Controller["FrontController"]
Controller --> Events["Domain Events"]
Events --> Client["useRadioSSE.ts"]
```

**Diagram sources**
- [api.php](file://modules/Radio/Routes/api.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [api.php](file://modules/Radio/Routes/api.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Performance Considerations
- Connection pooling:
  - Avoid creating multiple SSE connections per station; reuse a single connection per client session.
  - If multiple stations are required, consider a single endpoint that supports channel-based subscriptions.
- Event batching:
  - For high-frequency events (listener counts), batch or throttle updates on the server or client side.
- Payload size:
  - Keep payloads minimal; include only necessary fields.
- Proxy compatibility:
  - Ensure intermediate proxies do not buffer or drop long-lived responses; configure timeouts appropriately.
- Memory and CPU:
  - Limit the number of active subscribers per process.
  - Offload heavy computations to background jobs and emit lightweight events.

## Troubleshooting Guide
Common issues and resolutions:
- Authentication failures:
  - Verify token validity and scope.
  - Check CORS and header configurations if applicable.
- Connection drops:
  - Inspect network logs and proxy settings.
  - Increase keep-alive frequency or adjust timeouts.
- Duplicate events:
  - Implement idempotency keys or sequence numbers in payloads.
  - Deduplicate on the client based on event identifiers.
- High latency:
  - Reduce payload size and event frequency.
  - Monitor server resource utilization and scale horizontally if needed.

Operational checks:
- Confirm Content-Type is text/event-stream.
- Validate that event names match expected types.
- Ensure proper error responses for invalid requests.

**Section sources**
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Conclusion
Stream XLocal’s SSE-based real-time APIs provide efficient, low-latency updates for station status, metadata, tracks, listeners, and health. By following the recommended connection lifecycle, authentication, and error-handling strategies, clients can build robust, scalable real-time experiences. Proper performance tuning and monitoring ensure reliable operation in production environments.

## Appendices

### API Reference Summary
- Endpoint:
  - Method: GET
  - Path: Defined in Radio module routes
  - Headers/Query: Authentication token as required by controller
  - Response: text/event-stream with typed events
- Event Types:
  - StationStatusChanged
  - MetadataUpdated
  - TrackChanged
  - StationHealthUpdated
  - ListenersUpdated

**Section sources**
- [api.php](file://modules/Radio/Routes/api.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [FrontController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)