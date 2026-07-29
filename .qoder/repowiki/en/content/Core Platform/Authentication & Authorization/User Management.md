# User Management

<cite>
**Referenced Files in This Document**
- [User.php](file://app/Models/User.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [admin.php](file://routes/admin.php)
- [web.php](file://routes/web.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [UserRole.php](file://app/UserRole.php)
- [ProfileValidationRules.php](file://app/Concerns/ProfileValidationRules.php)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [users.json (en)](file://resources/js/locales/en/users.json)
- [users.json (id)](file://resources/js/locales/id/users.json)
- [UserManagementTest.php](file://tests/Feature/Admin/UserManagementTest.php)
- [RegistrationTest.php](file://tests/Feature/Auth/RegistrationTest.php)
- [EmailVerificationTest.php](file://tests/Feature/Auth/EmailVerificationTest.php)
</cite>

## Table of Contents
1. Introduction
2. Project Structure
3. Core Components
4. Architecture Overview
5. Detailed Component Analysis
6. Dependency Analysis
7. Performance Considerations
8. Troubleshooting Guide
9. Conclusion

## Introduction
This document explains the user management system in Stream XLocal. It covers the User model and database schema, registration flow via Fortify’s CreateNewUser action, validation rules and custom fields, profile management, password policies, account lifecycle operations, admin interface capabilities, bulk operations, search, email verification, and status management. The goal is to provide both a high-level understanding and detailed implementation references for developers and administrators.

## Project Structure
The user management feature spans models, actions, controllers, requests, middleware, routes, migrations, views, and tests:
- Models and enums define the data layer and roles.
- Fortify actions implement registration and password reset flows.
- Admin controllers handle CRUD and administrative operations.
- Request classes centralize validation rules.
- Middleware enforces authorization and policy checks.
- Routes wire endpoints for both public and admin interfaces.
- Migrations define the database schema and extensions.
- Frontend pages render settings and admin UI.
- Tests validate behavior across registration, verification, and admin operations.

```mermaid
graph TB
subgraph "Frontend"
A["Profile.vue"]
B["Security.vue"]
C["Admin Users Pages"]
end
subgraph "Backend"
D["Routes (web.php, admin.php)"]
E["Controllers<br/>Admin/UserController.php<br/>Settings/*"]
F["Requests<br/>Admin/*Request.php<br/>Settings/*Request.php"]
G["Middleware<br/>EnsureUserIsAdmin.php<br/>EnsurePasswordIsChanged.php"]
H["Actions<br/>CreateNewUser.php<br/>ResetUserPassword.php"]
I["Model<br/>User.php<br/>UserRole.php"]
J["Migrations<br/>users + role + 2FA + passkeys"]
end
A --> D
B --> D
C --> D
D --> E
E --> F
E --> G
E --> H
E --> I
I --> J
```

**Diagram sources**
- [web.php](file://routes/web.php)
- [admin.php](file://routes/admin.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

**Section sources**
- [web.php](file://routes/web.php)
- [admin.php](file://routes/admin.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

## Core Components
- User model and role enum:
  - The User model encapsulates attributes, relationships, and accessors/mutators used by authentication and admin features.
  - UserRole defines available roles and helpers for checking permissions.
- Fortify integration:
  - CreateNewUser action orchestrates user creation with validation and default values.
  - ResetUserPassword action handles secure password resets.
- Admin controllers and requests:
  - UserController provides list, create, update, delete, and bulk operations for users.
  - UserStoreRequest and UserUpdateRequest enforce server-side validation rules for admin inputs.
- Settings controllers and requests:
  - ProfileController and SecurityController manage self-service profile updates and security settings.
  - Requests centralize validation for profile and password changes, including two-factor configuration.
- Middleware:
  - EnsureUserIsAdmin restricts admin routes to administrators.
  - EnsurePasswordIsChanged enforces initial password change when required.
- Routes:
  - web.php registers Fortify routes and public-facing auth flows.
  - admin.php registers admin-only endpoints protected by middleware.
- Migrations:
  - Base users table plus role, two-factor, passkeys, and password-changed-at columns.

Key responsibilities:
- Validation: Centralized in request classes and concerns.
- Authorization: Enforced via middleware and role checks.
- Lifecycle: Registration, verification, password reset, profile update, deletion.

**Section sources**
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [web.php](file://routes/web.php)
- [admin.php](file://routes/admin.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

## Architecture Overview
The user management architecture follows a layered approach:
- Frontend pages call backend endpoints through Inertia or standard HTTP.
- Controllers receive requests, delegate to request validators, and interact with services/actions.
- Actions encapsulate business logic such as creating users or resetting passwords.
- Model and migration layers persist data and enforce schema constraints.
- Middleware enforces authorization and policy checks at the route level.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Web as "Routes (web.php)"
participant Fortify as "Fortify Actions"
participant Admin as "AdminController"
participant Auth as "Auth Middleware"
participant DB as "Database"
Client->>Web : "POST /register"
Web->>Fortify : "CreateNewUser action"
Fortify->>DB : "Insert user record"
Fortify-->>Client : "Redirect to login/dashboard"
Client->>Web : "GET /admin/users"
Web->>Auth : "EnsureUserIsAdmin"
Auth-->>Web : "Allow/Deny"
Web->>Admin : "UserController@index"
Admin->>DB : "Query users"
Admin-->>Client : "Users list"
```

**Diagram sources**
- [web.php](file://routes/web.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)

## Detailed Component Analysis

### User Model and Database Schema
- Core fields include identity, authentication, timestamps, and optional metadata.
- Role field supports multi-role access control.
- Two-factor authentication columns enable TOTP setup and recovery codes.
- Passkeys table supports passwordless authentication.
- Password changed-at timestamp supports forced password change enforcement.

```mermaid
erDiagram
USERS {
uuid id PK
string name
string email UK
string password
timestamp email_verified_at
timestamp created_at
timestamp updated_at
enum role
text two_factor_secret
text two_factor_recovery_codes
timestamp two_factor_confirmed_at
timestamp password_changed_at
}
PASSKEYS {
uuid id PK
uuid user_id FK
string name
binary credential_id
integer counter
string transports
timestamp created_at
timestamp updated_at
}
USERS ||--o{ PASSKEYS : "has many"
```

**Diagram sources**
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

**Section sources**
- [User.php](file://app/Models/User.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

### Registration Flow (Fortify CreateNewUser)
- Entry point: Public registration route handled by Fortify.
- Action: CreateNewUser validates input, applies defaults, persists user, and returns the new user instance.
- Post-registration: Redirects to login or dashboard; email verification may be enforced depending on configuration.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Fortify as "Fortify Controller"
participant Action as "CreateNewUser"
participant DB as "Database"
Client->>Fortify : "POST /register"
Fortify->>Action : "create(request)"
Action->>Action : "validate(request)"
Action->>DB : "create(user)"
Action-->>Fortify : "User"
Fortify-->>Client : "Redirect"
```

**Diagram sources**
- [web.php](file://routes/web.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)

**Section sources**
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [web.php](file://routes/web.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)

### Validation Rules and Custom Fields
- Admin user creation/update:
  - UserStoreRequest and UserUpdateRequest define required fields, formats, and constraints for admin-managed users.
- Self-service profile/password:
  - ProfileUpdateRequest and PasswordUpdateRequest govern personal updates and password changes.
- Two-factor:
  - TwoFactorAuthenticationRequest validates TOTP setup and recovery code handling.
- Shared concerns:
  - ProfileValidationRules and PasswordValidationRules encapsulate reusable rules for names, emails, and password strength.

Best practices:
- Keep validation centralized in request classes.
- Use shared rule concerns to avoid duplication.
- Provide clear error messages for internationalization.

**Section sources**
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [ProfileValidationRules.php](file://app/Concerns/ProfileValidationRules.php)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)

### Profile Management
- Self-service profile updates are handled by ProfileController using ProfileUpdateRequest.
- Frontend page Profile.vue renders form fields and submits updates.
- Localization strings for labels and messages are provided in users.json.

```mermaid
flowchart TD
Start(["Open Profile Page"]) --> Load["Load current user data"]
Load --> Edit["Edit fields (name, email, etc.)"]
Edit --> Submit["Submit update"]
Submit --> Validate["Server-side validation"]
Validate --> |Valid| Save["Persist changes"]
Validate --> |Invalid| ShowErrors["Show validation errors"]
Save --> Done(["Success message"])
ShowErrors --> Edit
```

**Diagram sources**
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [users.json (en)](file://resources/js/locales/en/users.json)
- [users.json (id)](file://resources/js/locales/id/users.json)

**Section sources**
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [users.json (en)](file://resources/js/locales/en/users.json)
- [users.json (id)](file://resources/js/locales/id/users.json)

### Password Policies and Reset
- Password strength and complexity are enforced via PasswordValidationRules and PasswordUpdateRequest.
- ResetUserPassword action manages secure password resets.
- ForcePasswordChangeController and EnsurePasswordIsChanged middleware ensure users change their password after specific events or initial setup.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Fortify as "Fortify Controller"
participant Action as "ResetUserPassword"
participant DB as "Database"
Client->>Fortify : "POST /password/reset"
Fortify->>Action : "reset(request)"
Action->>DB : "update password"
Action-->>Fortify : "Result"
Fortify-->>Client : "Redirect with status"
```

**Diagram sources**
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)

**Section sources**
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)

### Account Lifecycle Operations
- Creation:
  - Public registration via Fortify CreateNewUser.
  - Admin creation via UserController with UserStoreRequest validation.
- Update:
  - Self-service updates via ProfileController.
  - Admin updates via UserController with UserUpdateRequest validation.
- Deletion:
  - Admin deletes users; ensure cascading effects are considered (e.g., passkeys, sessions).
- Status management:
  - Role-based access control via UserRole.
  - Email verification enforced by Fortify configuration and verified_at column.

```mermaid
stateDiagram-v2
[*] --> Unverified
Unverified --> Verified : "email_verified_at set"
Verified --> Active : "role assigned"
Active --> Locked : "admin lock"
Locked --> Active : "admin unlock"
Active --> Deleted : "admin delete"
Deleted --> [*]
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

**Section sources**
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [UserRole.php](file://app/UserRole.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)

### Admin Interface for User Management
- Endpoints:
  - List, create, update, delete, and bulk operations exposed by UserController.
  - Protected by EnsureUserIsAdmin middleware and admin routes in admin.php.
- Search and filtering:
  - Implement query parameters for name/email/role filters in controller methods.
- Bulk operations:
  - Accept arrays of IDs for mass updates or deletions; validate ownership and permissions.
- UI:
  - Admin pages under resources/js/pages/admin/users render lists and forms.

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant Routes as "admin.php"
participant MW as "EnsureUserIsAdmin"
participant Ctrl as "UserController"
participant DB as "Database"
Admin->>Routes : "GET /admin/users"
Routes->>MW : "Check admin"
MW-->>Routes : "Allowed"
Routes->>Ctrl : "index()"
Ctrl->>DB : "query(users)"
Ctrl-->>Admin : "users JSON"
```

**Diagram sources**
- [admin.php](file://routes/admin.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)

**Section sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [admin.php](file://routes/admin.php)

### Programmatic Examples (Conceptual)
- Creating a user programmatically:
  - Use the User model factory or repository to instantiate and save a new user with validated attributes.
- Updating user data:
  - Retrieve the user, apply validated updates from request payloads, and persist changes.
- Deleting a user with cascading operations:
  - Delete related records (e.g., passkeys), invalidate sessions, and remove any dependent associations before deleting the user.

[No sources needed since this section provides general guidance]

### Email Verification Processes
- Fortify controls email verification behavior and redirects.
- VerifyEmail page and related routes handle confirmation links and resend notifications.
- Test coverage ensures correct flows for verification and notification resends.

**Section sources**
- [EmailVerificationTest.php](file://tests/Feature/Auth/EmailVerificationTest.php)
- [RegistrationTest.php](file://tests/Feature/Auth/RegistrationTest.php)

### Two-Factor Authentication and Passkeys
- Two-factor:
  - Columns added via migration support secret, recovery codes, and confirmation timestamp.
  - SecurityController and TwoFactorAuthenticationRequest manage setup and recovery.
- Passkeys:
  - Dedicated table stores credentials and counters for passwordless login.

**Section sources**
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [Security.vue](file://resources/js/pages/settings/Security.vue)

## Dependency Analysis
- Controllers depend on request validators and middleware for authorization.
- Actions encapsulate core logic and are invoked by Fortify controllers.
- Model depends on migrations for schema and uses enums for roles.
- Frontend pages depend on localization files for labels and messages.

```mermaid
graph LR
UC["UserController.php"] --> UR["UserStoreRequest.php"]
UC --> UUR["UserUpdateRequest.php"]
UC --> EU["EnsureUserIsAdmin.php"]
PC["ProfileController.php"] --> PUR["ProfileUpdateRequest.php"]
SC["SecurityController.php"] --> PAR["PasswordUpdateRequest.php"]
SC --> TAR["TwoFactorAuthenticationRequest.php"]
CN["CreateNewUser.php"] --> UM["User.php"]
RN["ResetUserPassword.php"] --> UM
UM --> MR["UserRole.php"]
UM --> MIG["Migrations"]
```

**Diagram sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)

**Section sources**
- [UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [UserStoreRequest.php](file://app/Http/Requests/Admin/UserStoreRequest.php)
- [UserUpdateRequest.php](file://app/Http/Requests/Admin/UserUpdateRequest.php)
- [EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [User.php](file://app/Models/User.php)
- [UserRole.php](file://app/UserRole.php)
- [0001_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)

## Performance Considerations
- Indexing:
  - Ensure email and role columns are indexed appropriately for queries.
- Pagination:
  - Use pagination for large user lists in admin interfaces.
- Caching:
  - Cache frequently accessed user profiles where appropriate, invalidating on updates.
- Batch operations:
  - Prefer bulk updates/deletes to reduce round trips.
- Query optimization:
  - Select only necessary fields and eager-load relationships to minimize N+1 queries.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Registration failures:
  - Check validation errors returned by CreateNewUser and ensure email uniqueness.
- Password reset problems:
  - Verify token validity and password policy compliance.
- Admin access denied:
  - Confirm EnsureUserIsAdmin middleware and role assignment.
- Forced password change loop:
  - Inspect password_changed_at and EnsurePasswordIsChanged middleware behavior.
- Two-factor setup errors:
  - Validate TOTP secrets and recovery codes; check migration presence.

Relevant tests:
- UserManagementTest validates admin operations.
- RegistrationTest and EmailVerificationTest cover registration and verification flows.

**Section sources**
- [UserManagementTest.php](file://tests/Feature/Admin/UserManagementTest.php)
- [RegistrationTest.php](file://tests/Feature/Auth/RegistrationTest.php)
- [EmailVerificationTest.php](file://tests/Feature/Auth/EmailVerificationTest.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)

## Conclusion
Stream XLocal’s user management system integrates Fortify for authentication, robust validation via request classes, and comprehensive admin controls. The schema supports roles, two-factor authentication, and passkeys, while middleware enforces authorization and policy requirements. By following the documented flows and best practices, developers can extend and maintain user features effectively.