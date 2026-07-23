# Role-Based Access Control

<cite>
**Referenced Files in This Document**
- [UserRole.php](file://app/UserRole.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [admin.php](file://routes/admin.php)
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
This document explains the role-based access control (RBAC) system in Stream XLocal. It covers the UserRole enum, how roles are stored and assigned to users, the middleware pipeline used to protect routes, and the role hierarchy with permission inheritance patterns. It also provides practical guidance for creating custom roles, implementing authorization checks in controllers, protecting routes with middleware, and managing roles via the admin interface. Finally, it outlines best practices for role design, permission scoping, and security considerations.

## Project Structure
The RBAC implementation is centered around:
- A domain enum for roles
- A user model that exposes role-related helpers
- Middleware classes that enforce role requirements at the HTTP layer
- A database migration that persists the role on the user record
- Admin controllers and routes that expose role management capabilities

```mermaid
graph TB
subgraph "Domain"
UR["UserRole Enum"]
UM["User Model"]
end
subgraph "HTTP Layer"
MW1["EnsureUserIsAdmin"]
MW2["EnsureUserIsStaff"]
MW3["EnsureUserIsRadioManager"]
RT["Admin Routes"]
AC["Admin Controllers"]
end
subgraph "Persistence"
DBM["Users Table<br/>role column"]
end
UR --> UM
UM --> DBM
RT --> MW1
RT --> MW2
RT --> MW3
MW1 --> UM
MW2 --> UM
MW3 --> UM
AC --> UM
```

**Diagram sources**
- [UserRole.php](file://app/UserRole.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [admin.php](file://routes/admin.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)

**Section sources**
- [UserRole.php](file://app/UserRole.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [admin.php](file://routes/admin.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)

## Core Components
- UserRole enum: Defines the canonical set of roles available in the application.
- User model: Provides methods to check a user’s role and to derive permissions from roles.
- Middleware: Enforces role requirements before controller actions execute.
- Migration: Adds a role column to the users table to persist the current role.
- Admin UI: Exposes endpoints and views to assign or change roles for users.

Key responsibilities:
- Centralize role definitions in a single enum to avoid magic strings.
- Keep authorization logic close to the User model for consistency.
- Use middleware for route-level protection and clear failure responses.
- Persist roles in the database and provide an admin workflow to manage them.

**Section sources**
- [UserRole.php](file://app/UserRole.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)

## Architecture Overview
The RBAC architecture follows a layered approach:
- Domain layer defines roles and exposes helper methods on the User model.
- HTTP layer uses middleware to gate access to routes based on roles.
- Persistence layer stores the role on the user entity.
- Admin layer provides interfaces to update roles.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Router as "Admin Routes"
participant MW as "Role Middleware"
participant User as "User Model"
participant Controller as "Admin Controller"
Client->>Router : "HTTP Request"
Router->>MW : "Apply EnsureUserIs* middleware"
MW->>User : "Check role / hasPermission()"
alt "Authorized"
User-->>MW : "true"
MW->>Controller : "Invoke action"
Controller-->>Client : "Response"
else "Unauthorized"
User-->>MW : "false"
MW-->>Client : "403/redirect"
end
```

**Diagram sources**
- [admin.php](file://routes/admin.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [User.php](file://app/Models/User.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)

## Detailed Component Analysis

### UserRole Enum
Purpose:
- Centralizes all valid roles.
- Enables consistent comparisons across the application.
- Serves as the source of truth for role names and potential metadata.

Typical usage:
- Compare the current user’s role against enum values.
- Validate incoming role assignments in admin requests.

Best practices:
- Keep the enum small and stable; prefer adding new roles only when necessary.
- Avoid embedding business logic inside the enum; delegate to the User model or services.

**Section sources**
- [UserRole.php](file://app/UserRole.php)

### User Model and Role Helpers
Responsibilities:
- Expose methods such as checking if a user has a specific role.
- Provide higher-level permission checks derived from roles.
- Encapsulate role persistence by reading the role attribute/column.

Common patterns:
- hasRole(role): returns true if the user’s role matches the given role.
- can(permission): maps roles to permissions and evaluates them.

Design notes:
- Prefer explicit checks over implicit assumptions.
- Centralize permission-to-role mapping in one place to simplify audits.

**Section sources**
- [User.php](file://app/Models/User.php)

### Database Schema and Migration
Schema:
- The users table includes a role column to store the current role.

Migration:
- Adds the role column to the users table and sets appropriate constraints.

Operational implications:
- All role checks ultimately read this persisted value.
- Admin workflows must validate and sanitize role updates.

**Section sources**
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)

### Middleware Pipeline
Middleware components:
- EnsureUserIsAdmin: restricts access to administrative functions.
- EnsureUserIsStaff: restricts access to staff-only features.
- EnsureUserIsRadioManager: restricts access to radio management features.

Behavior:
- Each middleware reads the authenticated user’s role and either allows the request to proceed or denies it.
- Denials typically return a standard response (e.g., 403 Forbidden) or redirect to an appropriate page.

Integration points:
- Applied to route groups or individual routes in the routing configuration.
- Can be stacked to require multiple conditions if needed.

```mermaid
flowchart TD
Start(["Request enters middleware"]) --> CheckAuth["Ensure user is authenticated"]
CheckAuth --> AuthOK{"Authenticated?"}
AuthOK --> |No| DenyAuth["Deny access (unauthenticated)"]
AuthOK --> |Yes| ReadRole["Read user role"]
ReadRole --> Match{"Matches required role?"}
Match --> |Yes| Allow["Allow request to continue"]
Match --> |No| DenyRole["Deny access (insufficient role)"]
DenyAuth --> End(["Exit"])
DenyRole --> End
Allow --> End
```

**Diagram sources**
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [User.php](file://app/Models/User.php)

**Section sources**
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)

### Route Protection and Hierarchy
Route protection:
- Admin routes are grouped and protected by middleware to ensure only authorized users can access them.
- Specific routes may apply more granular middleware to limit access to particular roles.

Role hierarchy and inheritance:
- Roles form a hierarchy where higher roles inherit permissions of lower roles.
- For example, an admin may have all staff permissions plus additional administrative privileges.
- Radio manager may be a specialized role scoped to radio operations.

Implementation pattern:
- Middleware checks use inclusive comparisons so that higher roles automatically pass lower-level checks.
- Permission mappings should be centralized to maintain consistency.

**Section sources**
- [admin.php](file://routes/admin.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)

### Admin Interface for Role Assignment
Admin controllers:
- Provide endpoints to list users, view details, and update roles.
- Validate inputs to prevent invalid or unauthorized role changes.

Workflow:
- An administrator selects a user and assigns a role through a form.
- The controller validates the requested role against the UserRole enum.
- The User model persists the updated role to the database.

Security considerations:
- Only users with administrative privileges can modify roles.
- Audit logging should record who changed which role and when.

**Section sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserRole.php](file://app/UserRole.php)
- [User.php](file://app/Models/User.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)

### Practical Examples

Creating a custom role:
- Add a new entry to the UserRole enum.
- Update any permission mappings in the User model if needed.
- Optionally add new middleware if the role requires distinct handling.

Implementing authorization checks in controllers:
- Use the User model’s role-checking methods to guard sensitive actions.
- Return appropriate error responses or redirects when checks fail.

Protecting routes with role-based middleware:
- Apply middleware to route groups or individual routes.
- Combine middleware to enforce multiple conditions when necessary.

Note: Refer to the relevant files for concrete implementations and examples.

**Section sources**
- [UserRole.php](file://app/UserRole.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [admin.php](file://routes/admin.php)

## Dependency Analysis
The following diagram shows key dependencies among RBAC components:

```mermaid
classDiagram
class UserRole {
+values()
}
class User {
+hasRole(role) bool
+can(permission) bool
}
class EnsureUserIsAdmin {
+handle(request, next)
}
class EnsureUserIsStaff {
+handle(request, next)
}
class EnsureUserIsRadioManager {
+handle(request, next)
}
class AdminRoutes {
+group("admin", routes)
}
UserRole <.. User : "used by"
User <.. EnsureUserIsAdmin : "checks role"
User <.. EnsureUserIsStaff : "checks role"
User <.. EnsureUserIsRadioManager : "checks role"
AdminRoutes --> EnsureUserIsAdmin : "applies"
AdminRoutes --> EnsureUserIsStaff : "applies"
AdminRoutes --> EnsureUserIsRadioManager : "applies"
```

**Diagram sources**
- [UserRole.php](file://app/UserRole.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [admin.php](file://routes/admin.php)

**Section sources**
- [UserRole.php](file://app/UserRole.php)
- [User.php](file://app/Models/User.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [admin.php](file://routes/admin.php)

## Performance Considerations
- Keep role checks lightweight; they run on every protected request.
- Avoid expensive computations in middleware; rely on simple role comparisons.
- Cache user roles when appropriate, but ensure cache invalidation occurs on role changes.
- Minimize database queries by using already-loaded user data in middleware.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues:
- Unauthorized access errors: verify that the user is authenticated and holds the required role.
- Missing role column: ensure the migration has been applied and the schema matches expectations.
- Incorrect role assignment: confirm that admin endpoints validate roles against the enum.

Debugging steps:
- Inspect the middleware behavior and the role returned by the User model.
- Review admin logs for role change events.
- Validate route group configurations to ensure correct middleware is applied.

**Section sources**
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [User.php](file://app/Models/User.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)

## Conclusion
Stream XLocal implements RBAC through a clear separation of concerns: a central role enum, a user model with role helpers, middleware for route protection, and an admin interface for role management. By adhering to the documented patterns and best practices—such as centralized role definitions, inclusive role hierarchies, strict input validation, and secure admin workflows—you can extend and maintain the system safely and efficiently.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Best Practices for Role Design
- Prefer minimal roles with clear boundaries; compose permissions rather than creating many overlapping roles.
- Use inclusive hierarchies to reduce duplication and simplify checks.
- Document each role’s purpose and scope to aid maintenance and auditing.

### Permission Scoping
- Scope permissions to resources when necessary (e.g., per-station or per-feature).
- Centralize permission-to-role mappings to keep logic consistent and auditable.

### Security Considerations
- Always validate roles server-side; never trust client-provided roles.
- Protect admin endpoints with strong middleware and consider additional safeguards like re-authentication for critical changes.
- Log role changes and sensitive operations for auditability.

[No sources needed since this section provides general guidance]