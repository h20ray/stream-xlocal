# Testing Guide

<cite>
**Referenced Files in This Document**
- [phpunit.xml](file://phpunit.xml)
- [tests/TestCase.php](file://tests/TestCase.php)
- [tests/Feature/Auth/AuthenticationTest.php](file://tests/Feature/Auth/AuthenticationTest.php)
- [tests/Feature/Banner/BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
- [tests/Feature/Radio/RadioCMSTest.php](file://tests/Feature/Radio/RadioCMSTest.php)
- [database/factories/UserFactory.php](file://database/factories/UserFactory.php)
- [database/factories/SettingFactory.php](file://database/factories/SettingFactory.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [config/database.php](file://config/database.php)
- [config/filesystems.php](file://config/filesystems.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Services/Lyrics/LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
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
This guide explains the testing strategy for Stream XLocal, covering unit tests, feature tests, and browser tests. It documents how to set up and run tests using PHPUnit and Laravel’s testing utilities, and provides patterns for API endpoints, database operations, file uploads, and real-time features. Practical examples focus on radio station operations, user authentication flows, and banner management. It also covers mocking external services, asynchronous operations, performance testing, continuous integration setup, and coverage requirements.

## Project Structure
The test suite is organized by feature area under tests/Feature and unit tests under tests/Unit. Factories are provided for common models to simplify data creation. The project uses Laravel’s testing framework with a custom base TestCase and configuration via phpunit.xml.

```mermaid
graph TB
subgraph "Tests"
TCase["tests/TestCase.php"]
FAuth["tests/Feature/Auth/*"]
FBanner["tests/Feature/Banner/*"]
FRadio["tests/Feature/Radio/*"]
UEx["tests/Unit/ExampleTest.php"]
end
subgraph "Factories"
UF["database/factories/UserFactory.php"]
USF["database/factories/SettingFactory.php"]
end
subgraph "Config"
PXML["phpunit.xml"]
CDB["config/database.php"]
CFs["config/filesystems.php"]
end
TCase --> PXML
FAuth --> UF
FBanner --> UF
FRadio --> UF
UEx --> UF
TCase --> CDB
TCase --> CFs
```

**Diagram sources**
- [phpunit.xml](file://phpunit.xml)
- [tests/TestCase.php](file://tests/TestCase.php)
- [database/factories/UserFactory.php](file://database/factories/UserFactory.php)
- [database/factories/SettingFactory.php](file://database/factories/SettingFactory.php)
- [config/database.php](file://config/database.php)
- [config/filesystems.php](file://config/filesystems.php)

**Section sources**
- [phpunit.xml](file://phpunit.xml)
- [tests/TestCase.php](file://tests/TestCase.php)
- [database/factories/UserFactory.php](file://database/factories/UserFactory.php)
- [database/factories/SettingFactory.php](file://database/factories/SettingFactory.php)
- [config/database.php](file://config/database.php)
- [config/filesystems.php](file://config/filesystems.php)

## Core Components
- Test base class: A custom TestCase extends Laravel’s base test case and centralizes bootstrapping, environment setup, and shared helpers.
- Feature tests: Organized by domain (Auth, Banner, Radio). They exercise HTTP routes, controllers, middleware, and persistence.
- Unit tests: Isolated logic verification for small components or pure functions.
- Factories: Provide deterministic seed data for users and settings to reduce boilerplate in tests.

Key responsibilities:
- TestCase: Configure databases, queues, events, and filesystems for tests; provide helper methods.
- Feature tests: Assert status codes, JSON payloads, redirects, session state, and side effects like notifications or jobs.
- Factories: Create realistic model instances with relationships and attributes.

**Section sources**
- [tests/TestCase.php](file://tests/TestCase.php)
- [database/factories/UserFactory.php](file://database/factories/UserFactory.php)
- [database/factories/SettingFactory.php](file://database/factories/SettingFactory.php)

## Architecture Overview
The testing architecture mirrors the application’s layered design:
- Tests call into HTTP routes defined in web/admin/API route files.
- Controllers orchestrate business logic via services and actions.
- Models persist data through Eloquent migrations.
- External integrations (artwork, lyrics, discovery) are abstracted behind contracts and managers, enabling robust mocking.

```mermaid
graph TB
Client["PHPUnit Test Case"]
RoutesWeb["routes/web.php"]
RoutesAdmin["routes/admin.php"]
RoutesAPI["modules/*/Routes/api.php"]
Controllers["Controllers (Admin/Front/Public)"]
Services["Services & Actions"]
Models["Eloquent Models"]
DB[(Database)]
Queue["Queue / Jobs"]
Storage["Filesystem"]
Client --> RoutesWeb
Client --> RoutesAdmin
Client --> RoutesAPI
RoutesWeb --> Controllers
RoutesAdmin --> Controllers
RoutesAPI --> Controllers
Controllers --> Services
Services --> Models
Models --> DB
Services --> Queue
Services --> Storage
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)

## Detailed Component Analysis

### Authentication Flow Testing
Focus areas:
- Login/logout, password reset, email verification, two-factor challenge, force password change.
- Session handling, authorization middleware, and redirect behavior.

Recommended approach:
- Use factories to create users with roles and credentials.
- Assert response status, redirection, and session state.
- For two-factor and email verification, assert that expected notifications or tokens are created.

```mermaid
sequenceDiagram
participant T as "Test"
participant R as "Auth Routes"
participant C as "Auth Controller"
participant S as "Auth Service"
participant DB as "Database"
T->>R : POST "/login"
R->>C : handleLogin()
C->>S : authenticate(credentials)
S->>DB : findUserByEmail()
DB-->>S : User record
S-->>C : AuthResult
C-->>T : Redirect or JSON response
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [tests/Feature/Auth/AuthenticationTest.php](file://tests/Feature/Auth/AuthenticationTest.php)

**Section sources**
- [tests/Feature/Auth/AuthenticationTest.php](file://tests/Feature/Auth/AuthenticationTest.php)
- [database/factories/UserFactory.php](file://database/factories/UserFactory.php)

### Banner Management Testing
Focus areas:
- CRUD operations for banners, image upload, listing, filtering, and analytics endpoints.
- Authorization checks for admin-only endpoints.

Recommended approach:
- Use factories to create banners and associated images.
- Assert file storage writes and database records.
- Validate pagination and resource shape.

```mermaid
flowchart TD
Start(["Start Test"]) --> CreateBanner["Create Banner via Factory"]
CreateBanner --> UploadImage["Upload Image File"]
UploadImage --> StoreCheck{"Stored on Disk?"}
StoreCheck --> |Yes| ListBanners["List Banners Endpoint"]
StoreCheck --> |No| Fail["Fail Test"]
ListBanners --> AssertResponse["Assert Response Shape"]
AssertResponse --> End(["End Test"])
Fail --> End
```

**Diagram sources**
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [tests/Feature/Banner/BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
- [config/filesystems.php](file://config/filesystems.php)

**Section sources**
- [tests/Feature/Banner/BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [config/filesystems.php](file://config/filesystems.php)

### Radio Station Operations Testing
Focus areas:
- Creating, updating, discovering, validating, and monitoring stations.
- Metadata fetching, artwork resolution, and health checks.
- Asynchronous jobs for background tasks.

Recommended approach:
- Use factories to create categories, genres, and stations.
- Mock external providers (artwork, lyrics, discovery) via their managers/interfaces.
- Assert job dispatching and queue processing.

```mermaid
classDiagram
class RadioStation {
+id
+name
+url
+status
+save()
+update(data)
}
class MetadataService {
+fetch(station) MetadataInfo
+refresh(station) void
}
class ArtworkResolverManager {
+resolve(track) string
}
class LyricsProviderManager {
+fetchLyrics(track) string
}
class HealthCheckJob {
+handle() void
}
RadioStation --> MetadataService : "uses"
MetadataService --> ArtworkResolverManager : "delegates"
MetadataService --> LyricsProviderManager : "delegates"
HealthCheckJob --> RadioStation : "reads/writes"
```

**Diagram sources**
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Services/Lyrics/LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)

**Section sources**
- [tests/Feature/Radio/RadioCMSTest.php](file://tests/Feature/Radio/RadioCMSTest.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)

### API Endpoints Testing Patterns
Patterns:
- Use json() or postJson() to send requests and assert JSON responses.
- Verify headers, cookies, and CSRF behavior for non-API routes.
- For module APIs, ensure routes are registered and accessible in tests.

Examples:
- Radio API endpoints under modules/Radio/Routes/api.php.
- Banner API endpoints under modules/Banner/Routes/api.php.

**Section sources**
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)

### Database Operations Testing Patterns
Patterns:
- Use factories to create related entities.
- Refresh models after assertions to avoid stale state.
- Use database transactions per test to keep isolation.

Best practices:
- Prefer factory states and relationships over manual attribute setting.
- Assert counts and existence rather than exact IDs where possible.

**Section sources**
- [database/factories/UserFactory.php](file://database/factories/UserFactory.php)
- [database/factories/SettingFactory.php](file://database/factories/SettingFactory.php)

### File Uploads Testing Patterns
Patterns:
- Use UploadedFile::fake()->create() to simulate uploads.
- Assert storage disk writes and URLs returned by controllers.
- Ensure test filesystem disk is configured appropriately.

**Section sources**
- [config/filesystems.php](file://config/filesystems.php)

### Real-Time Features Testing Patterns
Patterns:
- For server-sent events or WebSockets, assert event emission and client-side consumption indirectly via controller responses or queued jobs.
- Use fake channels/events to verify broadcasting without running a real server.

[No sources needed since this section provides general guidance]

### Mocking External Services
Patterns:
- Bind interfaces or managers to fakes/mocks in setUp or beforeEach.
- Assert that service methods were called with expected parameters.
- Return deterministic results from mocks to stabilize tests.

Relevant managers:
- ArtworkResolverManager
- LyricsProviderManager
- Discovery and metadata services

**Section sources**
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Services/Lyrics/LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)

### Asynchronous Operations Testing
Patterns:
- Dispatch jobs in tests and use expectQueued() or assertPushedOn().
- Process queue synchronously when necessary using runAllQueuesNow() or similar helpers.
- Assert side effects such as logs, cache updates, or notifications.

**Section sources**
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)

### Performance Testing Approaches
Recommendations:
- Use lightweight in-memory or SQLite database for fast iteration.
- Avoid heavy I/O and network calls; mock external services.
- Profile critical paths with dedicated benchmarks outside PHPUnit if needed.
- Keep test datasets minimal but representative.

[No sources needed since this section provides general guidance]

## Dependency Analysis
The following diagram shows key dependencies between test files, controllers, services, models, and configuration used during testing.

```mermaid
graph LR
TC["tests/TestCase.php"]
FA["tests/Feature/Auth/AuthenticationTest.php"]
FB["tests/Feature/Banner/BannerTest.php"]
FR["tests/Feature/Radio/RadioCMSTest.php"]
UC["app/Http/Controllers/Admin/UserController.php"]
RC["modules/Radio/Http/Controllers/Admin/RadioController.php"]
BC["modules/Banner/Http/Controllers/Admin/BannerController.php"]
RS["modules/Radio/Models/RadioStation.php"]
BM["modules/Banner/Models/Banner.php"]
MS["modules/Radio/Services/MetadataService.php"]
ARM["modules/Radio/Services/Artwork/ArtworkResolverManager.php"]
LPM["modules/Radio/Services/Lyrics/LyricsProviderManager.php"]
HCJ["modules/Radio/Jobs/HealthCheckJob.php"]
DB["config/database.php"]
FS["config/filesystems.php"]
TC --> DB
TC --> FS
FA --> UC
FB --> BC
FR --> RC
RC --> RS
RC --> MS
MS --> ARM
MS --> LPM
RC --> HCJ
FB --> BM
```

**Diagram sources**
- [tests/TestCase.php](file://tests/TestCase.php)
- [tests/Feature/Auth/AuthenticationTest.php](file://tests/Feature/Auth/AuthenticationTest.php)
- [tests/Feature/Banner/BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
- [tests/Feature/Radio/RadioCMSTest.php](file://tests/Feature/Radio/RadioCMSTest.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [modules/Radio/Services/Lyrics/LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [config/database.php](file://config/database.php)
- [config/filesystems.php](file://config/filesystems.php)

**Section sources**
- [tests/TestCase.php](file://tests/TestCase.php)
- [tests/Feature/Auth/AuthenticationTest.php](file://tests/Feature/Auth/AuthenticationTest.php)
- [tests/Feature/Banner/BannerTest.php](file://tests/Feature/Banner/BannerTest.php)
- [tests/Feature/Radio/RadioCMSTest.php](file://tests/Feature/Radio/RadioCMSTest.php)
- [config/database.php](file://config/database.php)
- [config/filesystems.php](file://config/filesystems.php)

## Performance Considerations
- Prefer SQLite in-memory for fastest test execution.
- Minimize number of external calls by mocking services.
- Use factories efficiently; avoid unnecessary relationships.
- Batch assertions to reduce round-trips.
- Separate slow integration tests from fast unit tests.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Database not configured for tests: Ensure phpunit.xml and config/database.php point to an appropriate test database (e.g., SQLite in-memory).
- File uploads failing: Verify config/filesystems.php disk configuration and that tests write to the correct temporary directory.
- Queues not processed: Enable queue testing helpers and process jobs synchronously within tests.
- Route not found: Confirm routes are registered in web/admin/API files and that module routes are loaded in the test environment.

**Section sources**
- [phpunit.xml](file://phpunit.xml)
- [config/database.php](file://config/database.php)
- [config/filesystems.php](file://config/filesystems.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)

## Conclusion
Stream XLocal’s test suite leverages Laravel’s testing framework to validate authentication, banner management, and radio station workflows. By organizing tests by feature, using factories, and mocking external services, the suite remains fast, reliable, and maintainable. Following the patterns outlined here will help you extend coverage confidently and integrate automated quality gates into your CI pipeline.

## Appendices

### Continuous Integration Setup
- Run PHPUnit with coverage enabled in CI.
- Cache vendor dependencies and build artifacts to speed up pipelines.
- Parallelize tests across multiple workers where supported.
- Enforce minimum coverage thresholds and fail builds below targets.

[No sources needed since this section provides general guidance]

### Coverage Requirements
- Set minimum coverage thresholds in phpunit.xml.
- Exclude generated code and third-party packages.
- Report coverage in CI artifacts for review.

[No sources needed since this section provides general guidance]