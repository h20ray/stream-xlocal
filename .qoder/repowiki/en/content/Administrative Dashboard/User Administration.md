# User Administration

<cite>
**Referenced Files in This Document**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [ProfileValidationRules.php](file://app/Concerns/ProfileValidationRules.php)
- [FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [admin.php](file://routes/admin.php)
- [web.php](file://routes/web.php)
- [settings.php](file://routes/settings.php)
- [users.json (en)](file://resources/js/locales/en/users.json)
- [users.json (id)](file://resources/js/locales/id/users.json)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [UserManagementTest.php](file://tests/Feature/Admin/UserManagementTest.php)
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
This document explains the user administration system, covering how to create and edit users, manage roles and permissions, enforce security policies, and audit changes. It also provides guidance for extending roles, adding validation rules, integrating with external authentication systems, and implementing two-factor authentication and password policies.

## Project Structure
The user administration feature spans controllers, request validators, models, middleware, Fortify actions, routes, database migrations, and frontend components. The primary entry points are admin routes that render Inertia pages backed by controller methods.

```mermaid
graph TB
subgraph "HTTP Layer"
R_Admin["routes/admin.php"]
R_Settings["routes/settings.php"]
C_AdminUser["Admin\\UserController"]
C_Security["Settings\\SecurityController"]
C_Profile["Settings\\ProfileController"]
end
subgraph "Domain"
M_User["Models\\User"]
UR["UserRole"]
A_Create["Actions\\Fortify\\CreateNewUser"]
A_Reset["Actions\\Fortify\\ResetUserPassword"]
end
subgraph "Validation"
V_Store["Admin\\UserStoreRequest"]
V_Update["Admin\\UserUpdateRequest"]
V_Pwd["Concerns\\PasswordValidationRules"]
V_Prof["Concerns\\ProfileValidationRules"]
end
subgraph "Security"
MW_Admin["Middleware\\EnsureUserIsAdmin"]
MW_Staff["Middleware\\EnsureUserIsStaff"]
MW_ForcePwd["Middleware\\EnsurePasswordIsChanged"]
CFG_Fortify["config/fortify.php"]
CFG_Auth["config/auth.php"]
end
subgraph "Persistence"
MIG_Users["migrations/*_create_users_table.php"]
MIG_Role["migrations/*_add_role_to_users_table.php"]
MIG_2FA["migrations/*_add_two_factor_columns_to_users_table.php"]
MIG_Passkeys["migrations/*_create_passkeys_table.php"]
MIG_PwdChanged["migrations/*_add_password_changed_at_to_users_table.php"]
end
subgraph "Frontend"
UI_Users["resources/js/pages/admin/users/*"]
UI_2FA["components/ManageTwoFactor.vue"]
UI_2FAModal["components/TwoFactorSetupModal.vue"]
UI_Recovery["components/TwoFactorRecoveryCodes.vue"]
end
R_Admin --> C_AdminUser
R_Settings --> C_Security
R_Settings --> C_Profile
C_AdminUser --> V_Store
C_AdminUser --> V_Update
C_AdminUser --> M_User
C_AdminUser --> UR
C_AdminUser --> MW_Admin
C_AdminUser --> MW_Staff
C_Security --> V_Pwd
C_Profile --> V_Prof
A_Create --> M_User
A_Reset --> M_User
CFG_Fortify --> A_Create
CFG_Fortify --> A_Reset
CFG_Auth --> C_AdminUser
MIG_Users --> M_User
MIG_Role --> M_User
MIG_2FA --> C_Security
MIG_Passkeys --> C_Security
MIG_PwdChanged --> C_AdminUser
UI_Users --> R_Admin
UI_2FA --> R_Settings
UI_2FAModal --> R_Settings
UI_Recovery --> R_Settings
```

**Diagram sources**
- [admin.php](file://routes/admin.php)
- [settings.php](file://routes/settings.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [ProfileValidationRules.php](file://app/Concerns/ProfileValidationRules.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)

**Section sources**
- [admin.php](file://routes/admin.php)
- [settings.php](file://routes/settings.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [ProfileValidationRules.php](file://app/Concerns/ProfileValidationRules.php)
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)

## Core Components
- Admin user management controller: orchestrates listing, creating, editing, and deleting users; enforces role-based access via middleware.
- Request validators: define validation rules for user creation and updates, including email uniqueness and role constraints.
- User model and role enum: represent user entities and supported roles (e.g., Admin, Partner, Staff).
- Fortify integration: custom actions for user creation and password reset hooks.
- Security middleware: ensure only authorized administrators or staff can perform sensitive operations.
- Frontend components: manage two-factor authentication setup and recovery codes.

Key responsibilities:
- Create new users with validated inputs and initial password handling.
- Edit existing accounts: update profile fields, change roles, toggle account status.
- Enforce password policies and optional two-factor authentication.
- Provide access control through middleware and role checks.

**Section sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [ProfileValidationRules.php](file://app/Concerns/ProfileValidationRules.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)

## Architecture Overview
The user administration follows a layered architecture:
- HTTP layer: routes map to controllers.
- Validation layer: Form Requests encapsulate business rules.
- Domain layer: Models and Enums implement core logic.
- Security layer: Middleware enforces authorization and policy checks.
- Persistence layer: Eloquent models backed by migrations.
- Frontend layer: Inertia pages and Vue components interact with backend APIs.

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant Router as "routes/admin.php"
participant Controller as "Admin\\UserController"
participant Validator as "UserStoreRequest / UserUpdateRequest"
participant Model as "Models\\User"
participant Role as "UserRole"
participant Fortify as "Actions\\Fortify\\CreateNewUser"
participant DB as "Database"
Admin->>Router : "POST /admin/users"
Router->>Controller : "store(request)"
Controller->>Validator : "validate()"
Validator-->>Controller : "validated data"
Controller->>Model : "create(validated)"
Model->>Role : "assert valid role"
Model->>DB : "persist user"
Controller->>Fortify : "optional post-create hook"
Fortify-->>Controller : "success"
Controller-->>Admin : "redirect with flash"
```

**Diagram sources**
- [admin.php](file://routes/admin.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)

## Detailed Component Analysis

### User Creation Workflow
- Entry point: Admin route invokes controller method to handle creation.
- Validation: Store request validates required fields such as name, email, role, and optional password.
- Role assignment: Enum ensures only allowed roles are accepted.
- Initial password: If provided, it is hashed and stored; otherwise, a temporary password may be set via Fortify action.
- Persistence: User model persists the record and sets timestamps.

```mermaid
flowchart TD
Start(["Create User"]) --> Validate["Validate input<br/>email, name, role, password?"]
Validate --> Valid{"Valid?"}
Valid --> |No| ShowErrors["Return errors to UI"]
Valid --> |Yes| AssignRole["Assign role from enum"]
AssignRole --> HashPwd["Hash password if provided"]
HashPwd --> Persist["Persist user"]
Persist --> PostHook["Optional Fortify post-create hook"]
PostHook --> Done(["Redirect with success"])
ShowErrors --> End(["Exit"])
Done --> End
```

**Diagram sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserRole.php](file://app/UserRole.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)

**Section sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserRole.php](file://app/UserRole.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)

### User Editing Capabilities
- Profile updates: Name, email, and other profile fields updated via update request.
- Role modifications: Only permitted roles can be assigned; enforced by enum and request validation.
- Account status management: Active/inactive toggles controlled by controller and persisted on the user model.
- Password changes: Optional password update using dedicated request and hashing.

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant Router as "routes/admin.php"
participant Controller as "Admin\\UserController"
participant Validator as "UserUpdateRequest"
participant Model as "Models\\User"
participant DB as "Database"
Admin->>Router : "PATCH /admin/users/{user}"
Router->>Controller : "update(request, user)"
Controller->>Validator : "validate()"
Validator-->>Controller : "validated data"
Controller->>Model : "fill and save"
Model->>DB : "update user"
Controller-->>Admin : "redirect with flash"
```

**Diagram sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [User.php](file://app/Models/User.php)

**Section sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [User.php](file://app/Models/User.php)

### Roles and Permissions
- Supported roles: Admin, Partner, Staff defined by an enum.
- Access control: Middleware restricts admin-only endpoints and staff-specific features.
- Policy enforcement: Controllers check current user’s role before performing mutations.

```mermaid
classDiagram
class UserRole {
+string value
+isValid(role) bool
}
class EnsureUserIsAdmin {
+handle(request, next) void
}
class EnsureUserIsStaff {
+handle(request, next) void
}
class UserController {
+store()
+update(user)
+delete(user)
}
UserRole <.. UserController : "role checks"
EnsureUserIsAdmin <.. UserController : "applied to routes"
EnsureUserIsStaff <.. UserController : "applied to routes"
```

**Diagram sources**
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)

**Section sources**
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)

### Two-Factor Authentication and Passkeys
- Setup and management: Frontend components provide UI for enabling/disabling 2FA and managing passkeys.
- Backend support: Routes and controllers handle enabling, verifying, and recovering from 2FA challenges.
- Database schema: Migrations add 2FA columns and passkeys table.

```mermaid
sequenceDiagram
participant User as "User"
participant UI as "ManageTwoFactor.vue"
participant Settings as "Settings\\SecurityController"
participant Fortify as "Fortify Actions"
participant DB as "Database"
User->>UI : "Enable 2FA"
UI->>Settings : "POST /settings/two-factor"
Settings->>Fortify : "enable 2FA"
Fortify->>DB : "store secret/recovery codes"
DB-->>Fortify : "success"
Fortify-->>Settings : "status"
Settings-->>UI : "render QR/recovery codes"
```

**Diagram sources**
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

**Section sources**
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

### Password Policies and Force Change
- Password validation rules: Centralized concerns define complexity requirements.
- Force password change: Middleware and controller ensure users must change passwords after specific events.
- Update flow: Dedicated requests validate old/new passwords and enforce policies.

```mermaid
flowchart TD
Start(["Password Update"]) --> ValidateOld["Validate old password"]
ValidateOld --> ValidateNew["Validate new against policy"]
ValidateNew --> NewValid{"New valid?"}
NewValid --> |No| Errors["Return validation errors"]
NewValid --> |Yes| HashNew["Hash new password"]
HashNew --> Save["Save and update timestamp"]
Save --> Done(["Success"])
Errors --> End(["Exit"])
Done --> End
```

**Diagram sources**
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

**Section sources**
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

### Bulk Operations
- Typical bulk actions include activating/deactivating multiple users and assigning roles in batches.
- Implementation pattern: Accept array of user IDs, validate ownership/permissions, then iterate to update records efficiently.
- Note: Specific bulk endpoints are not present in the referenced files; extend the admin controller and routes to support batch operations.

[No sources needed since this section provides general guidance]

### Audit Logging System
- Purpose: Track user-related changes for compliance and troubleshooting.
- Integration points: Emit events or log entries when users are created, updated, or deleted; capture actor, target, and diff.
- Storage: Use application logging or a dedicated audit table; ensure retention policies are applied.

[No sources needed since this section provides general guidance]

### Extending User Roles
- Add a new role to the enum and update validation rules to accept it.
- Extend middleware or policies to grant access based on the new role.
- Update UI dropdowns and labels accordingly.

**Section sources**
- [UserRole.php](file://app/UserRole.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)

### Implementing Custom Validation Rules
- Centralize reusable rules in concerns and request classes.
- For profile updates, use dedicated request classes to keep validation close to the controller.
- Leverage Laravel’s built-in rule builders and custom rule classes where necessary.

**Section sources**
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [ProfileValidationRules.php](file://app/Concerns/ProfileValidationRules.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)

### Integrating with External Authentication Systems
- Configure Fortify providers and callbacks to integrate with external identity providers.
- Customize user creation and password reset actions to sync with external directories.
- Map external attributes to local user model fields during provisioning.

**Section sources**
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)

## Dependency Analysis
The following diagram highlights key dependencies among user administration components.

```mermaid
graph LR
UC["Admin\\UserController"] --> UR["UserRole"]
UC --> UMR["Middleware\\EnsureUserIsAdmin"]
UC --> SMR["Middleware\\EnsureUserIsStaff"]
UC --> USR["Admin\\UserStoreRequest"]
UC --> UUR["Admin\\UserUpdateRequest"]
UC --> UM["Models\\User"]
UM --> MIGU["migrations/*_create_users_table.php"]
UM --> MIGR["migrations/*_add_role_to_users_table.php"]
UM --> MIGP["migrations/*_add_password_changed_at_to_users_table.php"]
UC --> CN["Actions\\Fortify\\CreateNewUser"]
UC --> RP["Actions\\Fortify\\ResetUserPassword"]
CN --> CF["config/fortify.php"]
RP --> CF
SC["Settings\\SecurityController"] --> TFA["migrations/*_add_two_factor_columns_to_users_table.php"]
SC --> PK["migrations/*_create_passkeys_table.php"]
```

**Diagram sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [fortify.php](file://config/fortify.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

**Section sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [fortify.php](file://config/fortify.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

## Performance Considerations
- Batch updates: When implementing bulk operations, use efficient queries to minimize round trips.
- Indexing: Ensure frequently filtered fields (e.g., email, role) are indexed appropriately.
- Validation overhead: Keep validation rules concise and avoid expensive checks in hot paths.
- Caching: Consider caching read-heavy lists of users with appropriate invalidation strategies.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Validation failures: Check request classes for missing or overly strict rules; review error messages returned to the UI.
- Role assignment errors: Confirm the role exists in the enum and is allowed by middleware/policies.
- Two-factor setup problems: Verify migration has been run and secrets are stored correctly; ensure recovery codes are generated and displayed securely.
- Password change prompts: Ensure the password changed-at field is updated and middleware recognizes the requirement.

**Section sources**
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [UserRole.php](file://app/UserRole.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

## Conclusion
The user administration system provides a robust foundation for managing users, roles, and security settings. By leveraging centralized validation, middleware-based access control, and Fortify integrations, it supports secure and extensible user lifecycle operations. Extensibility points allow adding new roles, custom validations, and external authentication integrations while maintaining strong security practices.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Data Models and Schema
```mermaid
erDiagram
USERS {
uuid id PK
string name
string email UK
string password
enum role
boolean active
datetime two_factor_secret
text two_factor_recovery_codes
datetime password_changed_at
datetime created_at
datetime updated_at
}
PASSKEYS {
uuid id PK
uuid user_id FK
string name
bytes credential_id
bytes public_key
integer counter
datetime created_at
datetime updated_at
}
USERS ||--o{ PASSKEYS : "has many"
```

**Diagram sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

### Localization Keys for Users
- English and Indonesian translations exist for user-related UI strings.

**Section sources**
- [users.json (en)](file://resources/js/locales/en/users.json)
- [users.json (id)](file://resources/js/locales/id/users.json)

### Tests
- Feature tests cover user management flows and assertions.

**Section sources**
- [UserManagementTest.php](file://tests/Feature/Admin/UserManagementTest.php)