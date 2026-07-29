# Core Platform

<cite>
**Referenced Files in This Document**
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Concerns/PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/UserRole.php](file://app/UserRole.php)
- [config/fortify.php](file://config/fortify.php)
- [config/auth.php](file://config/auth.php)
- [config/session.php](file://config/session.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [resources/js/composables/useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [resources/js/components/PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [resources/js/components/PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [resources/js/pages/settings/Security.vue](file://resources/js/pages/settings/Security.vue)
- [resources/js/pages/settings/Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [resources/js/lib/i18n.ts](file://resources/js/lib/i18n.ts)
- [lang/en/auth.php](file://lang/en/auth.php)
- [lang/id/auth.php](file://lang/id/auth.php)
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
This document explains the core platform functionality of Stream XLocal with a focus on authentication and authorization, two-factor authentication (2FA), passkey/passwordless support, application settings management, theme customization, internationalization, middleware pipeline, session management, and security headers. It also provides practical guidance for extending authentication flows, creating custom roles, and managing application-wide configurations while following security best practices.

## Project Structure
The core platform is organized around Laravel Fortify for authentication, role-based access control via middleware and user roles, Inertia.js for server-driven views, and a modular settings system backed by a database table. Key areas include:
- Authentication actions and providers under app/Actions/Fortify and app/Providers
- Role-based middleware under app/Http/Middleware
- Settings controllers and models under app/Http/Controllers/Admin and app/Models
- Frontend components and composables for 2FA and passkeys under resources/js
- Routes grouped by feature under routes/
- Internationalization files under lang/ and resources/js/lib/i18n.ts

```mermaid
graph TB
subgraph "Backend"
A["Fortify Actions<br/>CreateNewUser, ResetUserPassword"]
B["Fortify Provider<br/>FortifyServiceProvider"]
C["Middleware<br/>EnsureUserIsAdmin, EnsureUserIsStaff,<br/>EnsurePasswordIsChanged, HandleAppearance,<br/>HandleInertiaRequests, RedirectIfNotInstalled"]
D["Controllers<br/>Admin/*, Settings/*"]
E["Models<br/>User, Setting"]
F["Routes<br/>web.php, admin.php, settings.php"]
end
subgraph "Frontend"
G["Pages<br/>auth/*, settings/*"]
H["Components<br/>ManageTwoFactor, ManagePasskeys,<br/>PasskeyRegister, PasskeyVerify"]
I["Composables<br/>useTwoFactorAuth"]
J["i18n<br/>lib/i18n.ts, lang/*"]
end
F --> D
D --> C
D --> E
B --> A
G --> H
G --> I
H --> J
```

**Diagram sources**
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [app/Http/Middleware/HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [resources/js/components/PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [resources/js/components/PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [resources/js/composables/useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [resources/js/lib/i18n.ts](file://resources/js/lib/i18n.ts)
- [lang/en/auth.php](file://lang/en/auth.php)
- [lang/id/auth.php](file://lang/id/auth.php)

**Section sources**
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)

## Core Components
- Authentication and Authorization
  - Fortify integration via provider and actions for user creation and password reset.
  - Role-based access control using middleware and user roles.
  - Password policy enforcement through validation rules concerns.
- Two-Factor Authentication
  - Database columns for 2FA fields and frontend controls to enable/disable and manage recovery codes.
- Passkey/Passwordless Authentication
  - Dedicated migration for passkeys and UI components for registration and verification.
- Application Settings Management
  - Settings model and controllers for general, PWA, and theme settings.
- Theme Customization
  - Appearance handling via middleware and settings controllers.
- Internationalization Framework
  - Backend language files and frontend i18n composable.
- Middleware Pipeline
  - Request processing including installation checks, appearance handling, Inertia request handling, and role guards.
- Session Management and Security Headers
  - Session configuration and security posture.

**Section sources**
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Concerns/PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [app/Http/Middleware/HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Models/User.php](file://app/Models/User.php)
- [config/fortify.php](file://config/fortify.php)
- [config/auth.php](file://config/auth.php)
- [config/session.php](file://config/session.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [resources/js/composables/useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [resources/js/lib/i18n.ts](file://resources/js/lib/i18n.ts)

## Architecture Overview
The authentication architecture integrates Laravel Fortify with custom actions and middleware. Roles are enforced at the route and controller levels. The settings subsystem persists configuration to the database and exposes API endpoints for admin operations. The frontend uses Inertia pages and Vue components to interact with backend services, including 2FA and passkey flows.

```mermaid
sequenceDiagram
participant Client as "Browser"
participant Router as "Laravel Router"
participant MW as "Middleware Pipeline"
participant Controller as "Settings Controller"
participant Model as "Setting Model"
participant DB as "Database"
Client->>Router : "HTTP Request"
Router->>MW : "Apply Middleware"
MW-->>Router : "Authenticated + Authorized"
Router->>Controller : "Dispatch Action"
Controller->>Model : "Read/Write Settings"
Model->>DB : "Query/Update"
DB-->>Model : "Result"
Model-->>Controller : "Entity"
Controller-->>Client : "JSON Response"
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [app/Http/Middleware/HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)

## Detailed Component Analysis

### Authentication and Authorization (Fortify + Roles)
- Fortify Integration
  - Provider configures features and callbacks.
  - Actions customize user creation and password reset behavior.
- Role-Based Access Control
  - User model includes role attribute.
  - Middleware enforces Admin and Staff roles; additional radio manager guard exists.
  - Password change enforcement middleware ensures first-time users update passwords.
- Password Policy
  - Validation rules concern centralizes password constraints.

```mermaid
classDiagram
class User {
+string id
+string email
+string role
+datetime password_changed_at
+bool hasRole(role) bool
}
class UserRole {
+enum values
}
class EnsureUserIsAdmin {
+handle(request, next) void
}
class EnsureUserIsStaff {
+handle(request, next) void
}
class EnsurePasswordIsChanged {
+handle(request, next) void
}
User --> UserRole : "uses"
EnsureUserIsAdmin --> User : "checks role"
EnsureUserIsStaff --> User : "checks role"
EnsurePasswordIsChanged --> User : "checks password_changed_at"
```

**Diagram sources**
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)

**Section sources**
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Concerns/PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/UserRole.php](file://app/UserRole.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)

### Two-Factor Authentication
- Backend
  - Migration adds 2FA columns to users table.
  - Security controller manages enabling/disabling and recovery codes.
- Frontend
  - ManageTwoFactor component orchestrates setup and recovery code display.
  - useTwoFactorAuth composable encapsulates 2FA logic.
  - TwoFactorChallenge page handles verification flow.

```mermaid
sequenceDiagram
participant User as "User"
participant Page as "TwoFactorChallenge.vue"
participant Composable as "useTwoFactorAuth.ts"
participant Controller as "SecurityController"
participant Auth as "Fortify/Auth"
User->>Page : "Enter 2FA Code"
Page->>Composable : "submitCode(code)"
Composable->>Controller : "POST /settings/security/two-factor"
Controller->>Auth : "Verify 2FA"
Auth-->>Controller : "Success/Failure"
Controller-->>Composable : "Response"
Composable-->>Page : "Update UI"
```

**Diagram sources**
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/composables/useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)

**Section sources**
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/composables/useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [resources/js/pages/auth/TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)

### Passkey/Passwordless Authentication
- Backend
  - Migration creates passkeys table.
  - Fortify supports WebAuthn flows via configuration.
- Frontend
  - ManagePasskeys component lists and manages stored passkeys.
  - PasskeyRegister and PasskeyVerify components handle registration and verification.

```mermaid
flowchart TD
Start(["Start Passkey Flow"]) --> CheckSupport["Check Browser Support"]
CheckSupport --> |Supported| Register["Register New Passkey"]
CheckSupport --> |Not Supported| Fallback["Fallback to Password"]
Register --> Store["Store Credential Server-Side"]
Store --> Verify["Verify Login with Passkey"]
Verify --> Success{"Verification OK?"}
Success --> |Yes| GrantAccess["Grant Access"]
Success --> |No| Retry["Retry or Use Recovery"]
```

**Diagram sources**
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [resources/js/components/PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [resources/js/components/PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)

**Section sources**
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [resources/js/components/PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [resources/js/components/PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)

### Application Settings Management
- Data Model
  - Setting model persists key-value pairs for application configuration.
- Controllers
  - GeneralSettingsController, PwaSettingsController, and ThemeSettingsController expose endpoints for CRUD operations.
- Routes
  - Admin routes group protected endpoints behind role-based middleware.

```mermaid
classDiagram
class Setting {
+string key
+mixed value
+save() void
+get(key) mixed
}
class GeneralSettingsController {
+index() Response
+update(Request) Response
}
class PwaSettingsController {
+index() Response
+update(Request) Response
}
class ThemeSettingsController {
+index() Response
+update(Request) Response
}
GeneralSettingsController --> Setting : "reads/writes"
PwaSettingsController --> Setting : "reads/writes"
ThemeSettingsController --> Setting : "reads/writes"
```

**Diagram sources**
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

**Section sources**
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [routes/admin.php](file://routes/admin.php)

### Theme Customization and Appearance
- Middleware
  - HandleAppearance injects current theme/appearance into requests.
- Frontend
  - Appearance page allows users to select themes and preferences.
- Persistence
  - Theme settings persisted via settings model and controllers.

```mermaid
sequenceDiagram
participant Client as "Browser"
participant MW as "HandleAppearance"
participant Controller as "ThemeSettingsController"
participant Model as "Setting"
participant View as "Appearance.vue"
Client->>MW : "Request with theme cookie"
MW-->>Client : "Inject appearance data"
Client->>View : "Render Appearance Page"
View->>Controller : "Update theme preference"
Controller->>Model : "Save setting"
Model-->>Controller : "OK"
Controller-->>View : "Updated state"
```

**Diagram sources**
- [app/Http/Middleware/HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [resources/js/pages/settings/Appearance.vue](file://resources/js/pages/settings/Appearance.vue)

**Section sources**
- [app/Http/Middleware/HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [resources/js/pages/settings/Appearance.vue](file://resources/js/pages/settings/Appearance.vue)

### Internationalization Framework
- Backend
  - Language files for auth, validation, and settings messages.
- Frontend
  - i18n composable loads locale-specific JSON files and switches languages dynamically.

```mermaid
graph LR
LangEn["lang/en/auth.php"] --> App["Application"]
LangId["lang/id/auth.php"] --> App
I18nTS["resources/js/lib/i18n.ts"] --> Pages["Vue Pages"]
Pages --> Messages["Localized Strings"]
```

**Diagram sources**
- [lang/en/auth.php](file://lang/en/auth.php)
- [lang/id/auth.php](file://lang/id/auth.php)
- [resources/js/lib/i18n.ts](file://resources/js/lib/i18n.ts)

**Section sources**
- [lang/en/auth.php](file://lang/en/auth.php)
- [lang/id/auth.php](file://lang/id/auth.php)
- [resources/js/lib/i18n.ts](file://resources/js/lib/i18n.ts)

### Middleware Pipeline and Request Processing
- Installation Guard
  - RedirectIfNotInstalled ensures initial setup completion.
- Inertia Handling
  - HandleInertiaRequests shares common data with client-side views.
- Role Guards
  - EnsureUserIsAdmin and EnsureUserIsStaff enforce permissions.
- Password Enforcement
  - EnsurePasswordIsChanged forces password updates when required.

```mermaid
flowchart TD
Entry(["Incoming Request"]) --> Installed{"App Installed?"}
Installed --> |No| InstallRoute["Redirect to Installer"]
Installed --> |Yes| AuthCheck["Authenticate User"]
AuthCheck --> RoleCheck{"Has Required Role?"}
RoleCheck --> |No| Deny["Deny Access"]
RoleCheck --> |Yes| PasswordCheck{"Password Changed?"}
PasswordCheck --> |No| ForceChange["Force Password Change"]
PasswordCheck --> |Yes| Proceed["Proceed to Controller"]
```

**Diagram sources**
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)

**Section sources**
- [app/Http/Middleware/RedirectIfNotInstalled.php](file://app/Http/Middleware/RedirectIfNotInstalled.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)

### Session Management and Security Headers
- Session Configuration
  - Session driver, lifetime, secure cookies, and same-site policies configured in session config.
- Auth Configuration
  - Guard and provider settings ensure consistent identity resolution.
- Fortify Features
  - 2FA and passkey toggles controlled via Fortify configuration.

```mermaid
graph TB
SessCfg["config/session.php"] --> Runtime["Session Handler"]
AuthCfg["config/auth.php"] --> Guards["Guards & Providers"]
FortCfg["config/fortify.php"] --> Features["2FA, Passkeys, Email Verification"]
Runtime --> Requests["HTTP Requests"]
Guards --> Requests
Features --> Requests
```

**Diagram sources**
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [config/fortify.php](file://config/fortify.php)

**Section sources**
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [config/fortify.php](file://config/fortify.php)

## Dependency Analysis
- Fortify depends on provider configuration and actions for user lifecycle hooks.
- Middleware depends on User model and role definitions.
- Settings controllers depend on the Setting model and database schema.
- Frontend components depend on composables and i18n utilities.

```mermaid
graph TB
FortifyProvider["FortifyServiceProvider"] --> CreateAction["CreateNewUser"]
FortifyProvider --> ResetAction["ResetUserPassword"]
EnsureAdmin["EnsureUserIsAdmin"] --> UserModel["User"]
EnsureStaff["EnsureUserIsStaff"] --> UserModel
EnsurePwd["EnsurePasswordIsChanged"] --> UserModel
ThemeCtrl["ThemeSettingsController"] --> SettingModel["Setting"]
GeneralCtrl["GeneralSettingsController"] --> SettingModel
PwaCtrl["PwaSettingsController"] --> SettingModel
TwoFactorComp["ManageTwoFactor.vue"] --> TwoFactorComposable["useTwoFactorAuth.ts"]
PasskeyComp["ManagePasskeys.vue"] --> PasskeyReg["PasskeyRegister.vue"]
PasskeyComp --> PasskeyVer["PasskeyVerify.vue"]
```

**Diagram sources**
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/composables/useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [resources/js/components/PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [resources/js/components/PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)

**Section sources**
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [app/Models/Setting.php](file://app/Models/Setting.php)
- [resources/js/components/ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [resources/js/composables/useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [resources/js/components/ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [resources/js/components/PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [resources/js/components/PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)

## Performance Considerations
- Cache frequently accessed settings where appropriate to reduce database load.
- Minimize middleware overhead by keeping checks lightweight and avoiding heavy computations.
- Prefer eager loading relationships in controllers that return large datasets.
- Use database indexes on frequently queried keys in the settings table.
- Keep session storage efficient by selecting an appropriate driver (e.g., Redis) for high concurrency.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
- Authentication Issues
  - Verify Fortify configuration and provider bindings.
  - Confirm user roles and middleware assignments.
- Two-Factor Problems
  - Ensure 2FA columns exist in the users table.
  - Validate recovery codes and time synchronization for TOTP.
- Passkey Failures
  - Check browser support and HTTPS requirements.
  - Confirm passkeys table migration and credential storage.
- Settings Not Persisting
  - Validate settings table structure and controller write paths.
  - Inspect request payloads and authorization.
- Appearance Mismatch
  - Review HandleAppearance middleware and theme settings persistence.
- Internationalization Errors
  - Ensure language files exist and i18n composable loads correct locales.

**Section sources**
- [config/fortify.php](file://config/fortify.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
- [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [app/Http/Middleware/HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [resources/js/lib/i18n.ts](file://resources/js/lib/i18n.ts)

## Conclusion
Stream XLocal’s core platform leverages Laravel Fortify for robust authentication, role-based middleware for authorization, and a flexible settings system for application configuration. Two-factor and passkey capabilities enhance security, while appearance and internationalization features improve usability. Following the provided patterns and best practices will help extend and maintain the platform securely and efficiently.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Examples

- Extending Authentication Flows
  - Customize user creation and password reset behaviors via Fortify actions.
  - Add new Fortify features (e.g., login throttling, email verification) through provider configuration.
  - Reference:
    - [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
    - [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
    - [config/fortify.php](file://config/fortify.php)

- Creating Custom Roles
  - Define new roles in the role enum and add corresponding middleware checks.
  - Apply role guards to routes and controllers.
  - Reference:
    - [app/UserRole.php](file://app/UserRole.php)
    - [app/Http/Middleware/EnsureUserIsAdmin.php](file://app/Http/Middleware/EnsureUserIsAdmin.php)
    - [app/Http/Middleware/EnsureUserIsStaff.php](file://app/Http/Middleware/EnsureUserIsStaff.php)
    - [routes/admin.php](file://routes/admin.php)

- Managing Application-Wide Configurations
  - Use settings controllers to read/write configuration values.
  - Persist theme and PWA options via the settings model.
  - Reference:
    - [app/Http/Controllers/Admin/GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
    - [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
    - [app/Http/Controllers/Admin/ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
    - [app/Models/Setting.php](file://app/Models/Setting.php)
    - [database/migrations/2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

- Security Best Practices
  - Enforce strong password policies via validation rules.
  - Enable 2FA and passkeys for enhanced protection.
  - Configure secure sessions and consider rate limiting.
  - Reference:
    - [app/Concerns/PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
    - [config/session.php](file://config/session.php)
    - [config/auth.php](file://config/auth.php)
    - [config/fortify.php](file://config/fortify.php)