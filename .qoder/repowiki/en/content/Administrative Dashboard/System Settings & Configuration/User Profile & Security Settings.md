# User Profile & Security Settings

<cite>
**Referenced Files in This Document**
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [User.php](file://app/Models/User.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)
- [settings.php](file://lang/en/settings.php)
- [validation.php](file://lang/en/validation.php)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [routes/settings.php](file://routes/settings.php)
- [2024_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [ForcePasswordChange.vue](file://resources/js/pages/auth/ForcePasswordChange.vue)
- [Login.vue](file://resources/js/pages/auth/Login.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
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
This document explains how user profile and security settings are implemented, including personal profile management, notification preferences, language settings, account metadata, password management, session controls, two-factor authentication (2FA), and passkey configuration. It also covers the authentication flow, security policies enforcement, audit logging for security events, data validation rules, privacy controls, compliance considerations, best practices, vulnerability prevention, and incident response procedures for compromised accounts.

## Project Structure
The feature spans backend controllers, request validators, Fortify actions, routes, frontend pages and components, database migrations, and configuration files. The key areas are:
- Backend controllers and requests for profile and security endpoints
- Fortify integration for authentication flows and 2FA
- Frontend pages and reusable components for UI interactions
- Database schema for users, passkeys, and audit logs
- Configuration for Fortify, auth, and sessions

```mermaid
graph TB
subgraph "Frontend"
P["Profile.vue"]
S["Security.vue"]
M2F["ManageTwoFactor.vue"]
MPK["ManagePasskeys.vue"]
TSM["TwoFactorSetupModal.vue"]
TRC["TwoFactorRecoveryCodes.vue"]
PR["PasskeyRegister.vue"]
PV["PasskeyVerify.vue"]
end
subgraph "Backend"
PC["ProfileController.php"]
SC["SecurityController.php"]
PUR["ProfileUpdateRequest.php"]
PWR["PasswordUpdateRequest.php"]
T2FR["TwoFactorAuthenticationRequest.php"]
PD["ProfileDeleteRequest.php"]
FPC["ForcePasswordChangeController.php"]
FPR["ForcePasswordChangeRequest.php"]
EPC["EnsurePasswordIsChanged.php"]
end
subgraph "Auth & Config"
CSP["FortifyServiceProvider.php"]
CFGF["fortify.php"]
CFGA["auth.php"]
CFGS["session.php"]
CN["CreateNewUser.php"]
RPW["ResetUserPassword.php"]
end
subgraph "Data"
U["User.php"]
MU["migrate users"]
MP["migrate passkeys"]
MT2F["migrate 2fa columns"]
MA["audit logs table"]
RAL["RadioAuditLog.php"]
end
P --> PC
S --> SC
M2F --> SC
MPK --> SC
TSM --> SC
TRC --> SC
PR --> SC
PV --> SC
PC --> PUR
SC --> PWR
SC --> T2FR
SC --> PD
CSP --> CFGF
CSP --> CFGA
CSP --> CFGS
CN --> U
RPW --> U
U --> MU
U --> MT2F
MP --> U
RAL --> MA
```

**Diagram sources**
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [User.php](file://app/Models/User.php)
- [2024_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

**Section sources**
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [User.php](file://app/Models/User.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [routes/settings.php](file://routes/settings.php)
- [2024_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [ForcePasswordChange.vue](file://resources/js/pages/auth/ForcePasswordChange.vue)
- [Login.vue](file://resources/js/pages/auth/Login.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

## Core Components
- Profile management: Update personal information, notification preferences, language settings, and account metadata via a dedicated controller and request validator.
- Security management: Password updates, session controls, 2FA setup/enable/disable/recovery codes, and passkey registration/verification/listing/deletion.
- Authentication flows: Login, email verification, password reset, forced password change on first login or policy enforcement, and 2FA challenge.
- Data persistence: Users model with standard fields, optional extended profile fields, 2FA columns, passkeys table, and audit log table.
- Validation and localization: Request classes enforce rules; language files provide messages and labels.

Key responsibilities:
- Controllers orchestrate business logic and delegate to Fortify where applicable.
- Request classes centralize validation rules and error messages.
- Fortify actions customize user creation and password resets.
- Middleware enforces security policies such as mandatory password changes.
- Frontend components render forms and handle client-side UX for 2FA and passkeys.

**Section sources**
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [User.php](file://app/Models/User.php)
- [2024_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [routes/settings.php](file://routes/settings.php)

## Architecture Overview
The system follows a layered architecture:
- Presentation layer: Vue pages and components for profile and security settings.
- Application layer: Controllers and Fortify actions handling use cases.
- Domain layer: Models and services encapsulating business rules.
- Infrastructure layer: Database migrations, config, middleware, and external integrations.

```mermaid
sequenceDiagram
participant U as "User"
participant FE as "Frontend (Vue)"
participant RT as "Routes"
participant C as "Controllers"
participant V as "Validators"
participant F as "Fortify Actions"
participant DB as "Database"
U->>FE : Open Profile/Security page
FE->>RT : HTTP request
RT->>C : Route handler
C->>V : Validate input
alt Profile update
C->>DB : Persist profile fields
else Password update
C->>F : Reset/Set password action
F->>DB : Hash and store new password
else 2FA operations
C->>DB : Enable/disable 2FA, generate recovery codes
else Passkey operations
C->>DB : Register/verify/delete passkeys
end
C-->>FE : JSON response
FE-->>U : Success/error feedback
```

**Diagram sources**
- [routes/settings.php](file://routes/settings.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [User.php](file://app/Models/User.php)
- [2024_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

## Detailed Component Analysis

### Personal Profile Interface
- Purpose: Manage user information, notification preferences, language settings, and account metadata.
- Flow:
  - Frontend renders Profile page and collects inputs.
  - Controller validates using ProfileUpdateRequest.
  - Model persists updated fields.
  - Response returns success state and updated data.
- Extensibility: Add custom profile fields by extending the request validation rules and updating the controller/model mapping. Ensure migration adds corresponding columns if needed.

```mermaid
flowchart TD
Start(["Open Profile Page"]) --> Render["Render form with current values"]
Render --> Submit["Submit updated profile"]
Submit --> Validate["Validate with ProfileUpdateRequest"]
Validate --> Valid{"Valid?"}
Valid --> |No| ShowErrors["Show validation errors"]
Valid --> |Yes| Persist["Persist to User model"]
Persist --> Respond["Return success and updated data"]
Respond --> End(["Done"])
ShowErrors --> End
```

**Diagram sources**
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [2024_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)

**Section sources**
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [2024_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)

### Security Settings Panel
- Password Management:
  - Enforce complexity via PasswordUpdateRequest.
  - Use Fortify’s ResetUserPassword action for secure hashing and storage.
- Session Controls:
  - Configure session lifetime and cookie behavior via session config.
  - Enforce password change policy via middleware and forced change flow.
- Two-Factor Authentication:
  - Setup, enable/disable, and recovery code management handled through SecurityController and related requests.
  - Frontend components ManageTwoFactor, TwoFactorSetupModal, and TwoFactorRecoveryCodes guide users.
- Passkeys:
  - Registration and verification via PasskeyRegister and PasskeyVerify components.
  - Listing and deletion managed by ManagePasskeys component and SecurityController endpoints.

```mermaid
sequenceDiagram
participant U as "User"
participant FE as "Security.vue"
participant RT as "Routes"
participant SC as "SecurityController"
participant V as "PasswordUpdateRequest / TwoFactorAuthenticationRequest"
participant F as "Fortify Actions"
participant DB as "Database"
U->>FE : Change password
FE->>RT : POST /security/password
RT->>SC : Handle password update
SC->>V : Validate new password
SC->>F : ResetUserPassword action
F->>DB : Store hashed password
SC-->>FE : Success
U->>FE : Enable 2FA
FE->>RT : POST /security/two-factor
RT->>SC : Handle 2FA enable
SC->>DB : Generate QR and secret
SC-->>FE : Display setup modal
```

**Diagram sources**
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [routes/settings.php](file://routes/settings.php)

**Section sources**
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [routes/settings.php](file://routes/settings.php)

### Authentication Flow
- Login:
  - Frontend Login.vue submits credentials.
  - Fortify handles authentication and can trigger 2FA challenge.
- 2FA Challenge:
  - TwoFactorChallenge.vue prompts for verification code.
  - Composable useTwoFactorAuth coordinates setup and verification flows.
- Password Reset:
  - ForgotPassword.vue initiates reset.
  - ResetPassword.vue completes setting a new password via Fortify action.
- Forced Password Change:
  - Middleware EnsurePasswordIsChanged redirects to ForcePasswordChangeController when required.
  - ForcePasswordChangeRequest enforces rules before allowing continuation.

```mermaid
sequenceDiagram
participant U as "User"
participant L as "Login.vue"
participant RT as "Routes"
participant F as "Fortify"
participant C2F as "TwoFactorChallenge.vue"
participant FP as "ForcePasswordChangeController"
participant MW as "EnsurePasswordIsChanged"
U->>L : Enter credentials
L->>RT : POST /login
RT->>F : Authenticate
alt 2FA enabled
F-->>C2F : Redirect to challenge
C2F->>F : Verify code
else No 2FA
F-->>U : Authenticated
end
U->>MW : Access protected route
alt Password expired
MW->>FP : Redirect to force change
FP-->>U : Require new password
else OK
MW-->>U : Allow access
end
```

**Diagram sources**
- [Login.vue](file://resources/js/pages/auth/Login.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)

**Section sources**
- [Login.vue](file://resources/js/pages/auth/Login.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [ForgotPassword.vue](file://resources/js/pages/auth/ForgotPassword.vue)
- [ResetPassword.vue](file://resources/js/pages/auth/ResetPassword.vue)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)

### Security Policies Enforcement
- Password Policy:
  - Enforced via PasswordUpdateRequest and Fortify’s ResetUserPassword action.
  - Optional policy to require initial password change enforced by middleware and forced change controller.
- Session Security:
  - Configured in session.php for lifetime, secure cookies, and same-site attributes.
  - Auth configuration in auth.php defines guards and providers.
- Fortify Integration:
  - FortifyServiceProvider wires up features like 2FA, password reset, and login flows.
  - fortify.php toggles features and sets behaviors.

```mermaid
flowchart TD
A["User Action"] --> B["Middleware Check"]
B --> C{"Policy Met?"}
C --> |No| D["Redirect to Force Password Change"]
C --> |Yes| E["Proceed to Protected Resource"]
D --> F["Enforce New Password via Controller + Request"]
F --> G["Update password timestamp"]
G --> E
```

**Diagram sources**
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [session.php](file://config/session.php)
- [auth.php](file://config/auth.php)
- [FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [fortify.php](file://config/fortify.php)

**Section sources**
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [ForcePasswordChangeRequest.php](file://app/Http/Requests/ForcePasswordChangeRequest.php)
- [session.php](file://config/session.php)
- [auth.php](file://config/auth.php)
- [FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [fortify.php](file://config/fortify.php)

### Audit Logging for Security Events
- Audit Log Schema:
  - Dedicated table created via migration for recording security-related events.
- Model:
  - RadioAuditLog provides an interface for creating and querying audit entries.
- Usage:
  - Integrate logging at critical points such as password changes, 2FA toggles, passkey operations, and failed login attempts.

```mermaid
classDiagram
class RadioAuditLog {
+id
+event_type
+user_id
+ip_address
+user_agent
+metadata
+created_at
+log()
}
```

**Diagram sources**
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

**Section sources**
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)

### Practical Examples and Extensibility
- Custom Profile Fields:
  - Extend ProfileUpdateRequest to add validation rules for new fields.
  - Update ProfileController to persist additional fields to the User model.
  - If storing in the users table, add a migration; otherwise, consider a separate profile extension table and adjust relationships in User model.
- Extending Security Features:
  - Add new security endpoints in SecurityController and define routes in settings.php.
  - Implement request validators for new operations.
  - Create frontend components mirroring existing patterns (e.g., ManageTwoFactor).
- External Authentication Providers:
  - Configure providers in services.php and integrate with Fortify actions.
  - Customize CreateNewUser and ResetUserPassword actions to handle provider-specific claims and mappings.

[No sources needed since this section provides general guidance]

## Dependency Analysis
- Controllers depend on request validators for input sanitization and rule enforcement.
- SecurityController integrates with Fortify actions for password operations and leverages database models for 2FA and passkeys.
- Middleware depends on user model timestamps to enforce password change policies.
- Frontend components rely on routes and controllers for API calls and display states.

```mermaid
graph LR
PC["ProfileController"] --> PUR["ProfileUpdateRequest"]
SC["SecurityController"] --> PWR["PasswordUpdateRequest"]
SC --> T2FR["TwoFactorAuthenticationRequest"]
SC --> PD["ProfileDeleteRequest"]
SC --> FPA["ResetUserPassword"]
MW["EnsurePasswordIsChanged"] --> U["User"]
FE["Vue Pages/Components"] --> RT["routes/settings.php"]
RT --> PC
RT --> SC
```

**Diagram sources**
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [User.php](file://app/Models/User.php)
- [routes/settings.php](file://routes/settings.php)

**Section sources**
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [User.php](file://app/Models/User.php)
- [routes/settings.php](file://routes/settings.php)

## Performance Considerations
- Minimize database writes by batching profile updates and avoiding unnecessary rehashes.
- Cache frequently accessed profile data where appropriate, ensuring invalidation on updates.
- Use efficient queries for listing passkeys and 2FA status.
- Avoid heavy computations in request handlers; offload to jobs if needed.
- Leverage database indexes on commonly queried fields (e.g., user_id in audit logs).

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
- Validation Errors:
  - Review request classes for missing or overly strict rules.
  - Check language files for localized messages and ensure keys exist.
- 2FA Issues:
  - Confirm 2FA columns exist in users table via migration.
  - Verify QR generation and secret storage; check recovery codes issuance.
- Passkey Problems:
  - Ensure passkeys table exists and is properly migrated.
  - Validate browser support and WebAuthn availability.
- Forced Password Change Loop:
  - Inspect password changed timestamp and middleware logic.
  - Ensure password update clears the requirement flag.
- Audit Logs Missing:
  - Confirm audit logs table migration ran.
  - Verify logging calls are invoked at relevant endpoints.

**Section sources**
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [validation.php](file://lang/en/validation.php)
- [settings.php](file://lang/en/settings.php)

## Conclusion
The user profile and security settings implementation provides a robust foundation for managing personal information, enforcing security policies, and supporting modern authentication methods like 2FA and passkeys. By following the extensibility guidelines, adhering to validation and privacy standards, and integrating audit logging, teams can maintain secure, compliant, and user-friendly experiences. Continuous monitoring, incident response planning, and adherence to best practices will further strengthen the system against threats and vulnerabilities.