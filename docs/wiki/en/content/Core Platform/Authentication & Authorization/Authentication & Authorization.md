# Authentication & Authorization

<cite>
**Referenced Files in This Document**
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Concerns/PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/UserRole.php](file://app/UserRole.php)
- [config/fortify.php](file://config/fortify.php)
- [config/auth.php](file://config/auth.php)
- [config/session.php](file://config/session.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/Register.vue](file://resources/js/pages/auth/Register.vue)
- [resources/js/pages/auth/ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [resources/js/pages/auth/ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [resources/js/pages/auth/VerifyEmail.vue](file://resources/js/pages/auth/VerifyEmail.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [routes/web.php](file://routes/web.php)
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
This document explains the authentication and authorization system in Stream XLocal, built on Laravel Fortify with Inertia.js front-end pages. It covers user registration, login, password reset, email verification, role-based access control (RBAC), middleware pipeline, two-factor authentication (2FA), passkey/passwordless authentication, and session security. It also provides practical guidance for extending flows, creating custom roles, implementing policies, and following security best practices.

## Project Structure
The authentication subsystem spans configuration, service providers, Fortify actions, models, HTTP middleware, migrations, routes, and Inertia views:

```mermaid
graph TB
subgraph "Config"
CFG_F["config/fortify.php"]
CFG_A["config/auth.php"]
CFG_S["config/session.php"]
end
subgraph "Service Provider"
FSP["app/Providers/FortifyServiceProvider.php"]
end
subgraph "Fortify Actions"
ACT_REG["app/Actions/Fortify/CreateNewUser.php"]
ACT_PWD["app/Actions/Fortify/ResetUserPassword.php"]
end
subgraph "Model & Roles"
U["app/Models/User.php"]
UR["app/UserRole.php"]
end
subgraph "Middleware"
M_ADMIN["app/Http/Middleware/EnsureUserIsAdmin.php"]
M_STAFF["app/Http/Middleware/EnsureUserIsStaff.php"]
M_RM["app/Http/Middleware/EnsureUserIsRadioManager.php"]
end
subgraph "Migrations"
MIG_ROLE["...add_role_to_users_table.php"]
MIG_2FA["...add_two_factor_columns_to_users_table.php"]
MIG_PASSKEYS["...create_passkeys_table.php"]
end
subgraph "Routes"
RWEB["routes/web.php"]
end
subgraph "Inertia Views"
V_LOGIN["pages/auth/Login.vue"]
V_REG["pages/auth/Register.vue"]
V_FP["pages/auth/ForgotPassword.vue"]
V_RP["pages/auth/ResetPassword.vue"]
V_VERIFY["pages/auth/VerifyEmail.vue"]
V_2FA["pages/auth/TwoFactorChallenge.vue"]
C_2FA["components/ManageTwoFactor.vue"]
C_PK["components/ManagePasskeys.vue"]
end
CFG_F --> FSP
CFG_A --> FSP
CFG_S --> FSP
FSP --> ACT_REG
FSP --> ACT_PWD
FSP --> U
FSP --> M_ADMIN
FSP --> M_STAFF
FSP --> M_RM
U --> UR
MIG_ROLE --> U
MIG_2FA --> U
MIG_PASSKEYS --> U
RWEB --> V_LOGIN
RWEB --> V_REG
RWEB --> V_FP
RWEB --> V_RP
RWEB --> V_VERIFY
RWEB --> V_2FA
V_2FA --> C_2FA
V_LOGIN --> C_PK
```

**Diagram sources**
- [config/fortify.php](file://config/fortify.php)
- [config/auth.php](file://config/auth.php)
- [config/session.php](file://config/session.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [routes/web.php](file://routes/web.php)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/Register.vue](file://resources/js/pages/auth/Register.vue)
- [resources/js/pages/auth/ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [resources/js/pages/auth/ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [resources/js/pages/auth/VerifyEmail.vue](file://resources/js/pages/auth/VerifyEmail.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [config/auth.php](file://config/auth.php)
- [config/session.php](file://config/session.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [routes/web.php](file://routes/web.php)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/Register.vue](file://resources/js/pages/auth/Register.vue)
- [resources/js/pages/auth/ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [resources/js/pages/auth/ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [resources/js/pages/auth/VerifyEmail.vue](file://resources/js/pages/auth/VerifyEmail.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)

## Core Components
- Fortify Service Provider wires up features, actions, and middleware.
- Fortify Actions implement registration and password reset logic.
- User model integrates roles, 2FA, and passkeys.
- Role enum centralizes allowed roles.
- Middleware enforces role-based access at the HTTP layer.
- Migrations add role, 2FA, and passkeys columns/tables.
- Inertia pages provide UI for auth flows.

Key responsibilities:
- Registration: CreateNewUser action validates input and persists a new user with default role.
- Login: Fortify handles credentials; optional 2FA challenge is enforced via middleware and Inertia page.
- Password Reset: ResetUserPassword action updates credentials after token validation.
- Email Verification: Fortify verifies email status; Inertia page triggers resend and confirmation.
- RBAC: Middleware checks user role against required role constants.
- 2FA: Two-factor columns stored on users; setup and challenge handled by components and pages.
- Passkeys: WebAuthn-backed passwordless flow using passkeys table.

**Section sources**
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/Register.vue](file://resources/js/pages/auth/Register.vue)
- [resources/js/pages/auth/ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [resources/js/pages/auth/ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [resources/js/pages/auth/VerifyEmail.vue](file://resources/js/pages/auth/VerifyEmail.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)

## Architecture Overview
High-level request flow through Fortify and middleware:

```mermaid
sequenceDiagram
participant Client as "Browser (Inertia)"
participant Routes as "Web Routes"
participant Fortify as "Laravel Fortify"
participant Actions as "CreateNewUser / ResetUserPassword"
participant Model as "User Model"
participant MW as "Role Middleware"
participant Session as "Session Store"
Client->>Routes : "POST /register or /login"
Routes->>Fortify : "Dispatch feature handler"
Fortify->>Actions : "CreateNewUser : : create() or login()"
Actions->>Model : "Persist user / validate credentials"
Model-->>Actions : "User instance"
Fortify->>Session : "Start authenticated session"
Fortify->>MW : "Apply role middleware"
MW-->>Client : "Allow or redirect based on role"
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [config/session.php](file://config/session.php)

## Detailed Component Analysis

### Fortify Configuration and Service Provider
- The provider registers Fortify features (registration, login, password reset, email verification, 2FA, passkeys).
- It binds custom actions for user creation and password reset.
- It configures route groups and middleware stacks for protected areas.

Security notes:
- Ensure only necessary features are enabled.
- Use strong password rules via concerns or custom validators.
- Configure rate limiting for sensitive endpoints.

**Section sources**
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [config/fortify.php](file://config/fortify.php)

### User Creation Flow (Registration)
- Front-end Register page submits to Fortify’s registration endpoint.
- CreateNewUser action validates inputs and creates the user with a default role.
- After successful registration, the user is logged in and redirected.

Best practices:
- Enforce unique constraints on email.
- Set a secure default role.
- Optionally require email verification immediately.

```mermaid
sequenceDiagram
participant UI as "Register.vue"
participant Fortify as "Fortify Registration"
participant Action as "CreateNewUser"
participant DB as "Users Table"
participant Sess as "Session"
UI->>Fortify : "POST /register"
Fortify->>Action : "create(request)"
Action->>DB : "Insert user with role"
DB-->>Action : "User created"
Fortify->>Sess : "Authenticate user"
Fortify-->>UI : "Redirect to dashboard"
```

**Diagram sources**
- [resources/js/pages/auth/Register.vue](file://resources/js/pages/auth/Register.vue)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [config/fortify.php](file://config/fortify.php)

**Section sources**
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [resources/js/pages/auth/Register.vue](file://resources/js/pages/auth/Register.vue)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)

### Login Flow and Two-Factor Challenge
- Login page posts credentials to Fortify.
- If 2FA is enabled, Fortify redirects to the challenge page.
- The TwoFactorChallenge component verifies the TOTP code and completes login.

```mermaid
sequenceDiagram
participant UI as "Login.vue"
participant Fortify as "Fortify Login"
participant Model as "User"
participant UI2FA as "TwoFactorChallenge.vue"
participant Sess as "Session"
UI->>Fortify : "POST /login"
Fortify->>Model : "Validate credentials"
alt "2FA enabled"
Fortify-->>UI2FA : "Redirect to challenge"
UI2FA->>Fortify : "POST /two-factor-challenge"
Fortify->>Model : "Verify TOTP"
Fortify->>Sess : "Complete authentication"
else "No 2FA"
Fortify->>Sess : "Authenticate"
Fortify-->>UI : "Redirect to dashboard"
end
```

**Diagram sources**
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [config/fortify.php](file://config/fortify.php)

**Section sources**
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [config/fortify.php](file://config/fortify.php)

### Password Reset Flow
- ForgotPassword page requests a reset link.
- ResetPassword page submits new password with valid token.
- ResetUserPassword action updates the password securely.

```mermaid
flowchart TD
Start(["Start"]) --> Request["Request password reset"]
Request --> SendLink{"Email sent?"}
SendLink --> |Yes| Verify["User clicks link"]
SendLink --> |No| Error["Show error"]
Verify --> Submit["Submit new password"]
Submit --> Validate["Validate token and password"]
Validate --> Update["Update password"]
Update --> Done(["Done"])
Error --> Done
```

**Diagram sources**
- [resources/js/pages/auth/ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [resources/js/pages/auth/ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [config/fortify.php](file://config/fortify.php)

**Section sources**
- [resources/js/pages/auth/ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [resources/js/pages/auth/ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [config/fortify.php](file://config/fortify.php)

### Email Verification
- Fortify can enforce verified email before accessing protected routes.
- VerifyEmail page allows resending verification emails and confirms verification.

```mermaid
sequenceDiagram
participant UI as "VerifyEmail.vue"
participant Fortify as "Fortify Email Verification"
participant Model as "User"
UI->>Fortify : "Resend verification"
Fortify->>Model : "Mark unverified"
Fortify-->>UI : "Success message"
UI->>Fortify : "GET /email/verify/{id}/{hash}"
Fortify->>Model : "Verify email"
Fortify-->>UI : "Redirect to intended route"
```

**Diagram sources**
- [resources/js/pages/auth/VerifyEmail.vue](file://resources/js/pages/auth/VerifyEmail.vue)
- [config/fortify.php](file://config/fortify.php)

**Section sources**
- [resources/js/pages/auth/VerifyEmail.vue](file://resources/js/pages/auth/VerifyEmail.vue)
- [config/fortify.php](file://config/fortify.php)

### Role-Based Access Control (RBAC)
Roles:
- Admin
- Partner
- Staff
- Radio Manager

Implementation:
- UserRole enum defines allowed roles.
- Users table includes a role column via migration.
- Middleware checks current user’s role against required role.

```mermaid
classDiagram
class UserRole {
+string ADMIN
+string PARTNER
+string STAFF
+string RADIO_MANAGER
}
class User {
+int id
+string name
+string email
+string role
+bool hasRole(role) bool
}
class EnsureUserIsAdmin {
+handle(request, next) mixed
}
class EnsureUserIsStaff {
+handle(request, next) mixed
}
class EnsureUserIsRadioManager {
+handle(request, next) mixed
}
User --> UserRole : "uses"
EnsureUserIsAdmin --> User : "checks role"
EnsureUserIsStaff --> User : "checks role"
EnsureUserIsRadioManager --> User : "checks role"
```

**Diagram sources**
- [app/UserRole.php](file://app/UserRole.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)

**Section sources**
- [app/UserRole.php](file://app/UserRole.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)

### Two-Factor Authentication Setup and Management
- Two-factor columns added to users table.
- ManageTwoFactor component enables/disables 2FA and shows recovery codes.
- TwoFactorChallenge page verifies TOTP during login.

```mermaid
sequenceDiagram
participant UI as "ManageTwoFactor.vue"
participant Fortify as "Fortify 2FA"
participant Model as "User"
UI->>Fortify : "Enable 2FA"
Fortify->>Model : "Generate QR and secret"
Fortify-->>UI : "Return QR and recovery codes"
UI->>Fortify : "Confirm enable"
Fortify->>Model : "Store 2FA state"
UI->>Fortify : "Disable 2FA"
Fortify->>Model : "Clear 2FA state"
```

**Diagram sources**
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [config/fortify.php](file://config/fortify.php)

**Section sources**
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [config/fortify.php](file://config/fortify.php)

### Passkey (Passwordless) Authentication
- Passkeys table stores WebAuthn credentials.
- ManagePasskeys component registers and manages passkeys.
- Login page supports passkey-based authentication.

```mermaid
sequenceDiagram
participant UI as "Login.vue / ManagePasskeys.vue"
participant Fortify as "Fortify Passkeys"
participant Model as "User"
participant PK as "Passkeys Table"
UI->>Fortify : "Register passkey"
Fortify->>PK : "Store credential"
UI->>Fortify : "Authenticate with passkey"
Fortify->>PK : "Verify credential"
Fortify->>Model : "Resolve user"
Fortify->>Session : "Authenticate"
```

**Diagram sources**
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [config/fortify.php](file://config/fortify.php)

**Section sources**
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [config/fortify.php](file://config/fortify.php)

### Session Security
- Session configuration controls cookie settings, lifetime, and storage driver.
- Recommendations:
  - Use secure cookies over HTTPS.
  - Enable httpOnly and sameSite attributes.
  - Rotate sessions on privilege changes (e.g., role upgrade).
  - Limit idle timeout for sensitive admin areas.

**Section sources**
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)

### Google OAuth Sign-In

In addition to Fortify's credentials flows, sign-in supports Google OAuth 2.0 via Laravel Socialite:

- `app/Http/Controllers/Auth/GoogleAuthController.php` drives the redirect/callback exchange; credentials come from `config/services.php`.
- `resources/js/components/GoogleSignInButton.vue` renders the client button on the auth pages.
- Authenticated Google users are matched by the `google_id` column on `users` (migration `2026_09_03_add_google_id_to_users_table.php`).
- OAuth-created accounts use a configurable initial-password flow; a forced password change (`app/Http/Controllers/ForcePasswordChangeController.php` + `EnsurePasswordIsChanged` middleware) intercepts sessions that still carry the initial password.
- Coverage: `tests/Feature/Auth/GoogleAuthTest.php` and `tests/Feature/Auth/ForcePasswordChangeTest.php`.

## Dependency Analysis
Relationships between core auth components:

```mermaid
graph LR
FortifyCfg["config/fortify.php"] --> Provider["app/Providers/FortifyServiceProvider.php"]
Provider --> Actions["app/Actions/Fortify/*.php"]
Provider --> Middleware["app/Http/Middleware/EnsureUserIs*.php"]
Provider --> Model["app/Models/User.php"]
Model --> RoleEnum["app/UserRole.php"]
Model --> MigRole["migrations/add_role_to_users_table.php"]
Model --> Mig2FA["migrations/add_two_factor_columns_to_users_table.php"]
Provider --> Routes["routes/web.php"]
Routes --> Pages["resources/js/pages/auth/*.vue"]
Pages --> Components["resources/js/components/*TwoFactor* / *Passkeys*"]
```

**Diagram sources**
- [config/fortify.php](file://config/fortify.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [routes/web.php](file://routes/web.php)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/Register.vue](file://resources/js/pages/auth/Register.vue)
- [resources/js/pages/auth/ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [resources/js/pages/auth/ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [resources/js/pages/auth/VerifyEmail.vue](file://resources/js/pages/auth/VerifyEmail.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsureUserIsRadioManager.php](file://app/Http/Middleware/EnsureUserIsRadioManager.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [routes/web.php](file://routes/web.php)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/Register.vue](file://resources/js/pages/auth/Register.vue)
- [resources/js/pages/auth/ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [resources/js/pages/auth/ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [resources/js/pages/auth/VerifyEmail.vue](file://resources/js/pages/auth/VerifyEmail.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)

## Performance Considerations
- Keep Fortify features minimal to reduce overhead.
- Cache role checks where appropriate (e.g., memoize role resolution per request).
- Use database indexes on frequently queried fields like email and role.
- Avoid heavy operations in Fortify actions; delegate to services/jobs when needed.
- Prefer server-side rendering for auth-related pages to minimize client-side latency.

## Troubleshooting Guide
Common issues and resolutions:
- Registration fails due to duplicate email: ensure unique constraint and proper validation messages.
- Login loops or missing 2FA prompt: verify Fortify 2FA feature is enabled and middleware stack includes 2FA checks.
- Password reset link invalid: confirm token expiration and that the correct guard is used.
- Email verification not working: check mail configuration and that verification routes are registered.
- Role middleware denies access unexpectedly: confirm user role matches expected enum value and middleware order.

Operational tips:
- Inspect session data and cookies for misconfiguration.
- Review Fortify logs and Laravel logs for detailed errors.
- Validate migrations have been applied for roles, 2FA, and passkeys.

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [config/session.php](file://config/session.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

## Conclusion
Stream XLocal’s authentication and authorization system leverages Laravel Fortify with robust RBAC, 2FA, and passkeys support. The modular design—provider, actions, middleware, and Inertia UI—facilitates extension and customization. By adhering to the recommended security practices and leveraging the provided components, teams can safely evolve the system to meet evolving requirements.
