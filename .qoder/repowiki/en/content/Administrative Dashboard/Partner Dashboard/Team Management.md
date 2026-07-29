# Team Management

<cite>
**Referenced Files in This Document**
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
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
This document describes the team management system that enables partners to collaborate with other users while maintaining appropriate access controls. It covers user invitation workflows (including email invitations), role assignment, permission scoping, member lifecycle operations (add/remove/update roles/revoke access), and security considerations such as session management, audit logging, and compliance guidance.

## Project Structure
The team management functionality spans core application modules and a partner-facing module:
- Core models and middleware define roles and authorization boundaries.
- Admin controllers handle user creation and updates.
- Partner module exposes collaborative features for teams.
- Audit logging captures user activities for compliance and troubleshooting.

```mermaid
graph TB
subgraph "Core"
U["User Model"]
UR["UserRole Enum"]
MW_A["EnsureUserIsAdmin Middleware"]
MW_S["EnsureUserIsStaff Middleware"]
C_U["Admin UserController"]
R_Store["UserStoreRequest"]
R_Update["UserUpdateRequest"]
end
subgraph "Partner Module"
P_Dash["PartnerDashboardController"]
V_Team["Partner Team Page (Vue)"]
end
subgraph "Audit"
M_Audit["Audit Logs Migration"]
L_Audit["RadioAuditLog Model"]
end
V_Team --> P_Dash
P_Dash --> C_U
C_U --> U
C_U --> R_Store
C_U --> R_Update
C_U --> MW_A
C_U --> MW_S
P_Dash --> L_Audit
L_Audit --> M_Audit
```

**Diagram sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

**Section sources**
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

## Core Components
- User model and role attribute: The user entity includes a role field used to determine permissions and UI behavior.
- Role enumeration: A dedicated enum defines allowed roles and their semantics.
- Authorization middleware: Enforces admin and staff-only routes and actions.
- Admin user management: Controllers and requests implement validation and persistence for creating/updating users.
- Partner collaboration: Partner dashboard and UI expose team-related features.
- Audit logging: Captures relevant user activities for auditing and compliance.

Key responsibilities:
- Role-based access control (RBAC) via middleware and checks.
- Invitation workflow orchestration (email sending, token handling).
- Member lifecycle management (invite, accept, update role, remove).
- Permission scoping to resources owned or shared with the current user/team.
- Auditing critical actions for traceability.

**Section sources**
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

## Architecture Overview
The system follows a layered architecture:
- Presentation layer: Vue pages render team interfaces and trigger API calls.
- Application layer: Controllers coordinate business logic, validations, and side effects (emails, audits).
- Domain layer: Models represent entities (User, AuditLog) and encapsulate rules.
- Infrastructure layer: Database migrations, mail transport, and session storage.

```mermaid
sequenceDiagram
participant UI as "Partner Team Page (Vue)"
participant Ctrl as "PartnerDashboardController"
participant AdminCtrl as "Admin UserController"
participant AuthMW as "Middleware (Admin/Staff)"
participant Mail as "Mail Transport"
participant DB as "Database"
participant Audit as "RadioAuditLog"
UI->>Ctrl : "Invite member (email, role)"
Ctrl->>AuthMW : "Check permissions"
AuthMW-->>Ctrl : "Allowed"
Ctrl->>AdminCtrl : "Create/Update user if needed"
AdminCtrl->>DB : "Persist user"
AdminCtrl->>Mail : "Send invitation email"
Mail-->>UI : "Invitation sent"
UI->>Ctrl : "Update role / Remove member"
Ctrl->>DB : "Apply changes"
Ctrl->>Audit : "Record action"
Audit-->>Ctrl : "Logged"
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

## Detailed Component Analysis

### User Model and Roles
- Purpose: Represents an authenticated user and provides role-based capabilities.
- Key attributes: Includes a role field to store the assigned role.
- Behavior: Exposes helpers to check role membership and compute effective permissions.

```mermaid
classDiagram
class User {
+id
+name
+email
+role
+hasRole(role) bool
+canAccess(resource) bool
}
class UserRole {
<<enum>>
+ADMIN
+EDITOR
+VIEWER
}
User --> UserRole : "uses"
```

**Diagram sources**
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)

**Section sources**
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)

### Authorization Middleware
- EnsureUserIsAdmin: Restricts access to administrative functions.
- EnsureUserIsStaff: Restricts access to staff-level operations.
- Usage: Applied to route groups or controller methods to enforce RBAC at the entry point.

```mermaid
flowchart TD
Start(["Incoming Request"]) --> CheckAdmin["Check 'admin' role"]
CheckAdmin --> |Yes| AllowA["Allow"]
CheckAdmin --> |No| CheckStaff["Check 'staff' role"]
CheckStaff --> |Yes| AllowS["Allow"]
CheckStaff --> |No| Deny["Deny Access"]
```

**Diagram sources**
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)

**Section sources**
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)

### Admin User Management
- Controller: Orchestrates user creation and updates, validates inputs, persists data, and triggers notifications.
- Requests: Provide centralized validation rules for store and update operations.
- Typical flow: Validate payload -> Create/Update user -> Send invitation email -> Log audit event.

```mermaid
sequenceDiagram
participant Client as "Client"
participant AdminCtrl as "Admin UserController"
participant StoreReq as "UserStoreRequest"
participant UpdateReq as "UserUpdateRequest"
participant DB as "Database"
participant Mail as "Mail Transport"
participant Audit as "RadioAuditLog"
Client->>AdminCtrl : "POST /users (store)"
AdminCtrl->>StoreReq : "Validate"
StoreReq-->>AdminCtrl : "Valid"
AdminCtrl->>DB : "Create user"
AdminCtrl->>Mail : "Send invitation"
AdminCtrl->>Audit : "Log 'user.created'"
AdminCtrl-->>Client : "201 Created"
Client->>AdminCtrl : "PUT /users/{id} (update)"
AdminCtrl->>UpdateReq : "Validate"
UpdateReq-->>AdminCtrl : "Valid"
AdminCtrl->>DB : "Update user"
AdminCtrl->>Audit : "Log 'user.updated'"
AdminCtrl-->>Client : "200 OK"
```

**Diagram sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

**Section sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)

### Partner Collaboration Features
- PartnerDashboardController: Provides endpoints for team-related operations visible to partners.
- Team.vue: Renders the partner team interface and invokes backend APIs for inviting members, updating roles, and removing users.

```mermaid
sequenceDiagram
participant Vue as "Team.vue"
participant PartnerCtrl as "PartnerDashboardController"
participant AdminCtrl as "Admin UserController"
participant DB as "Database"
participant Mail as "Mail Transport"
participant Audit as "RadioAuditLog"
Vue->>PartnerCtrl : "Invite member"
PartnerCtrl->>AdminCtrl : "Create/Update user"
AdminCtrl->>DB : "Persist"
AdminCtrl->>Mail : "Send invitation"
PartnerCtrl->>Audit : "Log 'team.invited'"
PartnerCtrl-->>Vue : "Success"
Vue->>PartnerCtrl : "Update role / Remove member"
PartnerCtrl->>DB : "Apply change"
PartnerCtrl->>Audit : "Log 'team.role_updated' / 'team.removed'"
PartnerCtrl-->>Vue : "Success"
```

**Diagram sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

**Section sources**
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [Team.vue](file://resources/js/pages/partner/Team.vue)

### Audit Logging
- Migration: Defines the audit logs table schema.
- Model: Encapsulates audit log entries and helper methods for recording events.
- Usage: Controllers record significant actions (create, update, invite, revoke) for compliance and troubleshooting.

```mermaid
erDiagram
RADIO_AUDIT_LOGS {
int id PK
string event
json payload
int user_id FK
timestamp created_at
}
```

**Diagram sources**
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

**Section sources**
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

## Dependency Analysis
- Controllers depend on request validators for input sanitization.
- Middleware enforces role-based access before controller execution.
- Partner features delegate user management to admin controllers where appropriate.
- Audit logging is invoked after successful mutations.

```mermaid
graph LR
V["Team.vue"] --> PC["PartnerDashboardController"]
PC --> AC["Admin UserController"]
AC --> VR["UserStoreRequest"]
AC --> UR["UserUpdateRequest"]
AC --> MW1["EnsureUserIsAdmin"]
AC --> MW2["EnsureUserIsStaff"]
PC --> AUD["RadioAuditLog"]
```

**Diagram sources**
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

**Section sources**
- [Team.vue](file://resources/js/pages/partner/Team.vue)
- [PartnerDashboardController.php](file://modules/Radio/Http/Controllers/Partner/PartnerDashboardController.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

## Performance Considerations
- Batch operations: When updating multiple team members, prefer batched database writes to reduce round trips.
- Eager loading: Load related entities (e.g., team memberships) only when necessary to avoid N+1 queries.
- Indexing: Ensure indexes on frequently queried columns (e.g., email, role, foreign keys) to optimize lookups.
- Caching: Cache read-heavy team lists with short TTLs; invalidate on mutations.
- Async tasks: Offload email sending and heavy processing to queues to keep responses fast.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Unauthorized access errors: Verify middleware configuration and ensure the current user has the required role.
- Invitation emails not delivered: Check mail configuration and queue workers; inspect failed jobs and logs.
- Duplicate invitations: Implement idempotency keys or deduplicate invites by email and target resource.
- Inconsistent roles: Reconcile role assignments using audit logs; add server-side guards to prevent invalid transitions.
- Session anomalies: Review session driver settings and cookie policies; ensure secure flags are set in production.

Operational tips:
- Use audit logs to trace who changed roles and when.
- Add rate limiting to invitation endpoints to prevent abuse.
- Centralize error messages and surface actionable hints to users.

**Section sources**
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)

## Conclusion
The team management system combines role-based access control, structured invitation workflows, and robust audit logging to enable secure collaboration. By enforcing permissions at middleware and controller layers, validating inputs centrally, and recording all sensitive actions, the system supports both usability and compliance. Extending it with granular permission scoping and advanced auditing will further strengthen governance and operational visibility.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Examples

- Setting up a collaborative workflow
  - Invite a new member via the partner team page.
  - Assign an initial role (e.g., viewer).
  - Confirm acceptance via email link.
  - Promote to editor upon trust and need.

- Managing team hierarchies
  - Maintain a clear hierarchy: admin > editor > viewer.
  - Limit admin privileges to essential personnel.
  - Regularly review roles and remove inactive members.

- Auditing user activities
  - Monitor audit logs for role changes and membership updates.
  - Export logs periodically for compliance reviews.
  - Set alerts for suspicious patterns (e.g., rapid role escalations).

- Security considerations
  - Session management: Use secure cookies, proper timeouts, and rotation on privilege changes.
  - Data protection: Minimize personal data exposure in logs; mask sensitive fields.
  - Compliance: Retain audit records per policy; provide data subject access mechanisms.

[No sources needed since this section provides general guidance]