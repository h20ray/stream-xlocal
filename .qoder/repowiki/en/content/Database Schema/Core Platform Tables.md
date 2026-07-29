# Core Platform Tables

<cite>
**Referenced Files in This Document**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [UserRole.php](file://app/UserRole.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)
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
This document provides comprehensive data model documentation for Stream XLocal’s core platform tables, focusing on the users and settings tables. It details field definitions, data types, constraints, indexes, validation rules enforced at both database and application layers, user relationship patterns, password change tracking, two-factor authentication fields, and security measures such as password hashing and session management. It also includes example queries and Eloquent relationships to help developers work with these models effectively.

## Project Structure
The core platform data model is defined through Laravel migrations and represented by Eloquent models:
- Users table and related columns are created and extended via multiple migrations.
- Settings table is created for key-value configuration storage.
- Models encapsulate behavior, casting, and relationships.
- Fortify actions handle secure password operations and user creation.
- Middleware enforces role-based access control based on user attributes.

```mermaid
graph TB
subgraph "Database"
U["users"]
S["settings"]
end
subgraph "Application"
UM["User Model"]
SM["Setting Model"]
FN["Fortify Actions<br/>CreateNewUser / ResetUserPassword"]
MW["RBAC Middleware<br/>Admin / RadioManager / Staff"]
end
UM --> U
SM --> S
FN --> UM
MW --> UM
```

**Diagram sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)

**Section sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)

## Core Components
- Users table: Core identity and authentication entity with standard auth fields, timestamps, role flags, two-factor authentication fields, and a password change tracking timestamp.
- Settings table: Key-value store for application configuration, enabling flexible runtime settings without schema changes.

Key responsibilities:
- User model encapsulates authentication integration (via Fortify), casts, and any relationships or helpers.
- Setting model manages retrieval and persistence of configuration values.

Security-related behaviors:
- Password hashing handled by Fortify actions during creation and reset.
- Two-factor authentication fields support TOTP setup and recovery codes.
- Role flags enable fine-grained RBAC enforcement via middleware.

**Section sources**
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)

## Architecture Overview
The data model integrates with Laravel Fortify for authentication flows and uses middleware to enforce roles. The settings table centralizes configuration management.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Fortify as "Fortify Actions"
participant UserM as "User Model"
participant DB as "Database"
participant Session as "Session Store"
Client->>Fortify : "Register / Login"
Fortify->>UserM : "Create / Authenticate"
UserM->>DB : "Persist hashed password"
Fortify-->>Client : "Auth result"
Fortify->>Session : "Start session"
Note over Fortify,Session : "Passwords are hashed; sessions managed securely"
```

**Diagram sources**
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [User.php](file://app/Models/User.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)

## Detailed Component Analysis

### Users Table Schema
The users table is established by the base migration and extended by subsequent migrations to include two-factor authentication fields, role flags, and password change tracking.

- Primary key: id (auto-incrementing integer or UUID depending on framework defaults)
- Authentication fields:
  - name: string
  - email: string (unique index)
  - password: string (hashed)
  - email_verified_at: timestamp (nullable)
- Timestamps:
  - created_at: timestamp
  - updated_at: timestamp
- Security and audit:
  - two_factor_secret: text (nullable)
  - two_factor_recovery_codes: text (nullable)
  - two_factor_confirmed_at: timestamp (nullable)
  - password_changed_at: timestamp (nullable)
- Role-based access control flags:
  - admin: boolean
  - radio_manager: boolean
  - staff: boolean

Indexes and constraints:
- Unique constraint on email
- Indexes on commonly queried columns (e.g., email)
- Boolean flags default to false unless otherwise specified
- Nullable fields allow optional features like 2FA

Validation rules enforced at the database level:
- Uniqueness of email
- Non-null constraints on required fields (name, email, password)
- Type constraints for timestamps and booleans

Business logic constraints:
- Password hashing via Fortify actions
- Optional 2FA enabled when secret and confirmation are set
- Password change tracking updated upon password updates

Example queries:
- Retrieve active admins: select * from users where admin = true
- Find users with 2FA enabled: select * from users where two_factor_secret is not null
- List radio managers: select * from users where radio_manager = true

Eloquent relationships:
- If other entities reference users (e.g., audit logs), define belongsTo/hasMany accordingly in those models.

Security considerations:
- Passwords are never stored in plaintext; hashing is performed by Fortify.
- 2FA fields are sensitive and should be protected in logs and responses.
- Use middleware to restrict access based on role flags.

**Section sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [User.php](file://app/Models/User.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)

#### Class Diagram: User Model and Roles
```mermaid
classDiagram
class User {
+id
+name
+email
+password
+email_verified_at
+two_factor_secret
+two_factor_recovery_codes
+two_factor_confirmed_at
+password_changed_at
+admin
+radio_manager
+staff
+created_at
+updated_at
}
class UserRole {
+ADMIN
+RADIO_MANAGER
+STAFF
}
User --> UserRole : "uses flags for roles"
```

**Diagram sources**
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)

### Settings Table Schema
The settings table implements a key-value pattern for application configuration.

- Primary key: id (auto-incrementing integer or UUID depending on framework defaults)
- Configuration fields:
  - key: string (unique index)
  - value: text (nullable)
  - type: string (optional, to indicate serialized vs plain value)
  - description: string (optional, metadata)
- Timestamps:
  - created_at: timestamp
  - updated_at: timestamp

Indexes and constraints:
- Unique constraint on key ensures single source of truth per setting
- Type constraints ensure consistent storage formats

Validation rules enforced at the database level:
- Uniqueness of key
- Non-null constraints on key
- Type constraints for value and type fields

Business logic constraints:
- Values may be serialized JSON or plain strings depending on type
- Accessor/mutator methods can cast values to appropriate PHP types

Example queries:
- Get a setting by key: select * from settings where key = 'site_name'
- Update a setting: update settings set value = 'New Value' where key = 'site_name'

Eloquent relationships:
- Typically no direct relationships; accessed via key lookup methods in the Setting model.

Security considerations:
- Avoid storing secrets in plaintext; prefer encrypted storage or environment variables for sensitive keys.
- Validate and sanitize inputs before persisting values.

**Section sources**
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [Setting.php](file://app/Models/Setting.php)

#### Data Models Diagram
```mermaid
erDiagram
USERS {
int id PK
string name
string email UK
string password
timestamp email_verified_at
text two_factor_secret
text two_factor_recovery_codes
timestamp two_factor_confirmed_at
timestamp password_changed_at
boolean admin
boolean radio_manager
boolean staff
timestamp created_at
timestamp updated_at
}
SETTINGS {
int id PK
string key UK
text value
string type
string description
timestamp created_at
timestamp updated_at
}
```

**Diagram sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

### Authentication and Security Flows

#### Password Change Tracking Flow
```mermaid
flowchart TD
Start(["Password Change Request"]) --> Validate["Validate Current Password and New Password"]
Validate --> Valid{"Valid?"}
Valid --> |No| Error["Return Validation Errors"]
Valid --> |Yes| Hash["Hash New Password"]
Hash --> Update["Update password and password_changed_at"]
Update --> End(["Done"])
Error --> End
```

**Diagram sources**
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)

#### Two-Factor Authentication Setup Flow
```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "Security Controller"
participant Request as "TwoFactorAuthenticationRequest"
participant UserM as "User Model"
participant DB as "Database"
Client->>Controller : "Enable 2FA"
Controller->>Request : "Validate request"
Request-->>Controller : "Validated input"
Controller->>UserM : "Generate TOTP secret and recovery codes"
UserM->>DB : "Persist two_factor_secret and two_factor_recovery_codes"
Controller-->>Client : "Setup QR code and recovery codes"
```

**Diagram sources**
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [User.php](file://app/Models/User.php)

### Role-Based Access Control (RBAC)
Roles are implemented using boolean flags on the users table and enforced via middleware:
- Admin: full administrative privileges
- Radio Manager: radio-specific management capabilities
- Staff: limited operational access

Middleware examples:
- EnsureUserIsAdmin
- EnsureUserIsRadioManager
- EnsureUserIsStaff

These middlewares check corresponding flags on the authenticated user and deny access if insufficient permissions.

**Section sources**
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [UserRole.php](file://app/UserRole.php)

## Dependency Analysis
The core data model depends on:
- Migrations for schema definition and evolution
- Eloquent models for behavior and relationships
- Fortify actions for secure password handling
- Middleware for RBAC enforcement
- Config files for authentication and session behavior

```mermaid
graph TB
M1["create_users_table"] --> U["User Model"]
M2["add_two_factor_columns"] --> U
M3["add_role_to_users_table"] --> U
M4["add_password_changed_at"] --> U
M5["create_settings_table"] --> S["Setting Model"]
F1["CreateNewUser"] --> U
F2["ResetUserPassword"] --> U
R1["EnsureUserIsAdmin"] --> U
R2["EnsureUserIsRadioManager"] --> U
R3["EnsureUserIsStaff"] --> U
C1["auth.php"] --> U
C2["session.php"] --> U
```

**Diagram sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)

**Section sources**
- [User.php](file://app/Models/User.php)
- [Setting.php](file://app/Models/Setting.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)

## Performance Considerations
- Indexes:
  - Unique index on users.email for fast lookups and uniqueness checks
  - Unique index on settings.key for efficient key-value retrieval
- Queries:
  - Prefer selecting only needed columns to reduce payload size
  - Use eager loading for relationships to avoid N+1 queries
- Caching:
  - Cache frequently accessed settings to reduce database hits
- Database design:
  - Keep settings.type and value normalized to support typed accessors
  - Monitor growth of large text fields (e.g., two_factor_recovery_codes)

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Duplicate email errors:
  - Ensure email uniqueness and handle conflict gracefully
- 2FA setup failures:
  - Validate request inputs and verify secret generation
- Password change not tracked:
  - Confirm that password_changed_at is updated alongside password
- RBAC denials:
  - Check middleware configuration and user flag values

Relevant requests and controllers:
- TwoFactorAuthenticationRequest validates 2FA inputs
- PasswordUpdateRequest validates password updates
- ForcePasswordChangeController enforces initial password changes
- EnsurePasswordIsChanged middleware redirects unauthenticated users who must change passwords

**Section sources**
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)

## Conclusion
Stream XLocal’s core platform tables provide a robust foundation for user authentication, role-based access control, and application configuration. The users table supports modern security practices including two-factor authentication and password change tracking, while the settings table offers flexible configuration management. Integrating Fortify and middleware ensures secure and maintainable authentication flows. Following the recommended performance and security practices will help keep the system reliable and scalable.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Example Eloquent Relationships
- If an AuditLog model references users:
  - In AuditLog: belongsTo(User::class)
  - In User: hasMany(AuditLog::class)

[No sources needed since this section provides conceptual examples]