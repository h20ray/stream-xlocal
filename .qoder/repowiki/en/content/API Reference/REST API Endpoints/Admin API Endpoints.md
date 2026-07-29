# Admin API Endpoints

<cite>
**Referenced Files in This Document**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [tests/Feature/Admin/UserManagementTest.php](file://tests/Feature/Admin/UserManagementTest.php)
- [tests/Feature/Admin/GeneralSettingsTest.php](file://tests/Feature/Admin/GeneralSettingsTest.php)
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
This document provides detailed API documentation for Stream XLocal’s administrative endpoints. It covers:
- User management operations (create, update, role assignment, delete)
- System settings management (general configuration, theme customization, PWA settings)
- Authentication requirements using Laravel Fortify sessions and admin middleware
- Request/response examples with validation rules, error messages, and status codes
- Permission-based access control, audit logging, and security considerations
- Examples for common administrative tasks such as user provisioning, system configuration, and bulk operations

The administrative routes are defined under the admin route group and protected by an admin-only middleware. Controllers implement request validation via Form Requests and interact with Eloquent models to persist data.

## Project Structure
Administrative functionality is organized into controllers, middleware, requests, models, migrations, and tests:
- Routes: admin route definitions
- Controllers: Admin controllers for users and settings
- Middleware: EnsureUserIsAdmin enforces admin-only access
- Requests: Validation rules for user and settings updates
- Models: User and Setting entities
- Migrations: Schema for roles and settings
- Tests: Feature tests demonstrating expected behaviors

```mermaid
graph TB
subgraph "Routes"
R["routes/admin.php"]
end
subgraph "Middleware"
M["EnsureUserIsAdmin"]
end
subgraph "Controllers"
CUsers["UserController"]
CGen["GeneralSettingsController"]
CTheme["ThemeSettingsController"]
CPwa["PwaSettingsController"]
end
subgraph "Requests"
RU["UserStoreRequest"]
RUU["UserUpdateRequest"]
RG["GeneralSettingsUpdateRequest"]
end
subgraph "Models"
MU["User"]
MS["Setting"]
end
subgraph "Services"
ST["ThemeService"]
end
R --> M
M --> CUsers
M --> CGen
M --> CTheme
M --> CPwa
CUsers --> RU
CUsers --> RUU
CGen --> RG
CUsers --> MU
CGen --> MS
CTheme --> ST
CPwa --> MS
```

**Diagram sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

**Section sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

## Core Components
- Admin route group: Defines all administrative endpoints and applies the admin middleware.
- EnsureUserIsAdmin middleware: Restricts access to authenticated users with an admin role.
- UserController: Handles user CRUD and role assignments.
- GeneralSettingsController: Manages general application settings.
- ThemeSettingsController: Manages theme-related settings.
- PwaSettingsController: Manages PWA-related settings.
- Form Requests: Validate incoming payloads for users and settings.
- Models: User and Setting represent core entities.
- ThemeService: Encapsulates theme logic used by ThemeSettingsController.

Key responsibilities:
- Enforce authentication via Fortify session state.
- Enforce authorization via admin role check.
- Validate inputs using dedicated Form Request classes.
- Persist changes to database through Eloquent models.
- Return consistent JSON responses with appropriate HTTP status codes.

**Section sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

## Architecture Overview
Administrative requests flow through the following layers:
- Client sends a request to an admin endpoint.
- The admin route group applies the EnsureUserIsAdmin middleware.
- The controller validates input using Form Requests.
- The controller interacts with models or services to perform business logic.
- The controller returns a JSON response with appropriate status codes.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Router as "Admin Router"
participant MW as "EnsureUserIsAdmin"
participant Ctrl as "AdminController"
participant Req as "Form Request"
participant Model as "Eloquent Model"
participant DB as "Database"
Client->>Router : "HTTP request to /admin/*"
Router->>MW : "Apply admin middleware"
MW-->>Router : "Allow if admin, else 403"
Router->>Ctrl : "Dispatch controller action"
Ctrl->>Req : "Validate payload"
Req-->>Ctrl : "Validated data or 422"
Ctrl->>Model : "Persist/update entity"
Model->>DB : "Query/Write"
DB-->>Model : "Result"
Model-->>Ctrl : "Entity instance"
Ctrl-->>Client : "JSON response with status code"
```

**Diagram sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)

## Detailed Component Analysis

### Authentication and Authorization
- Authentication: Uses Laravel Fortify session-based authentication. Clients must maintain a valid session cookie when calling admin endpoints.
- Authorization: The EnsureUserIsAdmin middleware checks that the authenticated user has an admin role before allowing access. Non-admins receive a 403 Forbidden response.

Security considerations:
- Always use HTTPS to protect session cookies.
- Configure secure session settings (cookie flags, domain, same-site).
- Avoid exposing admin endpoints publicly; restrict by IP if necessary.

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)

### User Management Endpoints
Endpoints:
- Create user: POST /admin/users
- Update user: PUT/PATCH /admin/users/{id}
- Assign/remove roles: PATCH /admin/users/{id}/roles
- Delete user: DELETE /admin/users/{id}

Authentication:
- Requires a valid Fortify session and admin role.

Validation:
- User creation and updates are validated via dedicated Form Requests.
- Typical fields include email, name, password (for create), and role identifiers.

Responses:
- Success: 201 Created for creation, 200 OK for updates/deletions.
- Validation errors: 422 Unprocessable Entity with field-level messages.
- Not found: 404 Not Found for invalid user IDs.
- Unauthorized/Forbidden: 401/403 for missing session or non-admin users.

Common errors:
- Duplicate email: Returned during creation if the email already exists.
- Invalid role: Returned if assigned role is not supported.

Example flows:
- Provisioning a new user: Send a POST request with required fields; on success, receive the created user object.
- Updating user details: Send a PUT/PATCH request with updated fields; on success, receive the updated user object.
- Role assignment: Send a PATCH request specifying role(s); on success, receive the updated user with roles.
- Deleting a user: Send a DELETE request; on success, receive a confirmation message.

Bulk operations:
- If implemented, bulk endpoints would accept arrays of IDs or objects and return aggregated results. Use caution with permissions and idempotency.

**Section sources**
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [tests/Feature/Admin/UserManagementTest.php](file://tests/Feature/Admin/UserManagementTest.php)

#### Class Diagram: User Management
```mermaid
classDiagram
class UserController {
+store(request)
+update(request, id)
+assignRoles(request, id)
+destroy(id)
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
+email
+name
+role
+save()
+delete()
}
UserController --> UserStoreRequest : "validates"
UserController --> UserUpdateRequest : "validates"
UserController --> User : "persists"
```

**Diagram sources**
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)

### System Settings Endpoints
Endpoints:
- Get general settings: GET /admin/settings/general
- Update general settings: PUT/PATCH /admin/settings/general
- Get theme settings: GET /admin/settings/theme
- Update theme settings: PUT/PATCH /admin/settings/theme
- Get PWA settings: GET /admin/settings/pwa
- Update PWA settings: PUT/PATCH /admin/settings/pwa

Authentication:
- Requires a valid Fortify session and admin role.

Validation:
- General settings updates are validated via a dedicated Form Request.
- Theme and PWA updates may be validated within controllers or custom requests.

Responses:
- Success: 200 OK returning current settings.
- Validation errors: 422 Unprocessable Entity with field-level messages.
- Not found: 404 Not Found if settings do not exist.
- Unauthorized/Forbidden: 401/403 for missing session or non-admin users.

Example flows:
- Update general settings: Send a PUT/PATCH request with key-value pairs; on success, receive the updated settings.
- Customize theme: Send a PUT/PATCH request with theme options; on success, receive the updated theme configuration.
- Configure PWA: Send a PUT/PATCH request with PWA metadata and icons; on success, receive the updated PWA configuration.

**Section sources**
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [tests/Feature/Admin/GeneralSettingsTest.php](file://tests/Feature/Admin/GeneralSettingsTest.php)

#### Sequence Diagram: Update General Settings
```mermaid
sequenceDiagram
participant Client as "Client"
participant Router as "Admin Router"
participant MW as "EnsureUserIsAdmin"
participant Ctrl as "GeneralSettingsController"
participant Req as "GeneralSettingsUpdateRequest"
participant Model as "Setting"
participant DB as "Database"
Client->>Router : "PUT /admin/settings/general"
Router->>MW : "Check admin role"
MW-->>Router : "Allow if admin"
Router->>Ctrl : "Handle update"
Ctrl->>Req : "Validate payload"
Req-->>Ctrl : "Validated data or 422"
Ctrl->>Model : "Upsert settings"
Model->>DB : "Write"
DB-->>Model : "Success"
Model-->>Ctrl : "Updated settings"
Ctrl-->>Client : "200 OK with settings"
```

**Diagram sources**
- [routes/admin.php](file://routes/admin.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)

### Audit Logging and Security Considerations
Audit logging:
- Administrative actions should be logged for accountability. Implement event listeners or service layer hooks to record who performed what action and when.
- Store logs securely and consider retention policies.

Security best practices:
- Enforce HTTPS and secure cookies.
- Rate-limit admin endpoints to prevent abuse.
- Validate and sanitize all inputs.
- Use CSRF protection for session-based requests.
- Restrict admin endpoints to trusted networks where possible.

**Section sources**
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)

## Dependency Analysis
Administrative components depend on:
- Fortify for authentication
- Session configuration for cookie handling
- Admin middleware for authorization
- Controllers for request handling
- Form Requests for validation
- Models for persistence
- Services for specialized logic (e.g., theme)

```mermaid
graph LR
Fortify["Fortify Auth"] --> Sessions["Session Config"]
Sessions --> Middleware["EnsureUserIsAdmin"]
Middleware --> Controllers["Admin Controllers"]
Controllers --> Requests["Form Requests"]
Controllers --> Models["Eloquent Models"]
Controllers --> Services["ThemeService"]
Models --> DB["Database"]
```

**Diagram sources**
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Requests/Admin/UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [app/Http/Requests/Admin/UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Services/ThemeService.php](file://app/Services/ThemeService.php)

## Performance Considerations
- Minimize N+1 queries when listing users or settings; eager load relationships where needed.
- Cache frequently accessed settings to reduce database hits.
- Use pagination for large datasets (e.g., user lists).
- Validate early and fail fast to avoid unnecessary processing.
- Keep admin endpoints lightweight; offload heavy tasks to background jobs if applicable.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- 401 Unauthorized: Ensure the client maintains a valid Fortify session cookie and sends it with each request.
- 403 Forbidden: Verify the authenticated user has the admin role; check middleware behavior.
- 422 Unprocessable Entity: Inspect validation errors returned by Form Requests; correct payload fields accordingly.
- 404 Not Found: Confirm resource IDs exist; verify routes and parameters.

Debugging tips:
- Enable detailed error reporting in development.
- Log request payloads and responses for admin endpoints.
- Review feature tests to understand expected behaviors and edge cases.

**Section sources**
- [tests/Feature/Admin/UserManagementTest.php](file://tests/Feature/Admin/UserManagementTest.php)
- [tests/Feature/Admin/GeneralSettingsTest.php](file://tests/Feature/Admin/GeneralSettingsTest.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)

## Conclusion
Stream XLocal’s administrative API provides robust user management and system settings capabilities, secured by Fortify sessions and admin middleware. Controllers enforce validation via Form Requests and interact with Eloquent models to persist changes. Following the documented endpoints, authentication requirements, and security best practices will ensure reliable and safe administration of the platform.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Example Request/Response Patterns
- User creation:
  - Method: POST
  - Endpoint: /admin/users
  - Body: email, name, password (validated by UserStoreRequest)
  - Success: 201 Created with user object
  - Errors: 422 with field messages, 409 duplicate email
- User update:
  - Method: PUT/PATCH
  - Endpoint: /admin/users/{id}
  - Body: fields to update (validated by UserUpdateRequest)
  - Success: 200 OK with updated user
  - Errors: 422, 404
- Role assignment:
  - Method: PATCH
  - Endpoint: /admin/users/{id}/roles
  - Body: role identifiers
  - Success: 200 OK with updated roles
  - Errors: 422, 404
- Delete user:
  - Method: DELETE
  - Endpoint: /admin/users/{id}
  - Success: 200 OK with confirmation
  - Errors: 404
- General settings update:
  - Method: PUT/PATCH
  - Endpoint: /admin/settings/general
  - Body: key-value pairs (validated by GeneralSettingsUpdateRequest)
  - Success: 200 OK with updated settings
  - Errors: 422, 404
- Theme settings update:
  - Method: PUT/PATCH
  - Endpoint: /admin/settings/theme
  - Body: theme options
  - Success: 200 OK with updated theme config
  - Errors: 422, 404
- PWA settings update:
  - Method: PUT/PATCH
  - Endpoint: /admin/settings/pwa
  - Body: PWA metadata and assets
  - Success: 200 OK with updated PWA config
  - Errors: 422, 404

[No sources needed since this section provides general patterns]