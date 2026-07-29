# Security Features

<cite>
**Referenced Files in This Document**
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [TwoFactorChallengeTest.php](file://tests/Feature/Auth/TwoFactorChallengeTest.php)
- [PasswordResetTest.php](file://tests/Feature/Auth/PasswordResetTest.php)
- [ForcePasswordChangeTest.php](file://tests/Feature/Auth/ForcePasswordChangeTest.php)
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

## Introduction
This document explains the advanced security features implemented in Stream XLocal, focusing on two-factor authentication (2FA), passkey/passwordless authentication via WebAuthn, password policy enforcement, password change requirements, and password reset workflows. It also covers session security, CSRF protection, input validation strategies, custom security middleware, Fortify configuration, and security event handling patterns. The goal is to help developers understand how these mechanisms work together to provide a secure user experience while remaining accessible to non-experts.

## Project Structure
Stream XLocal organizes security-related logic across several layers:
- Configuration files define Fortify behavior, session settings, and auth defaults.
- Actions implement user creation and password reset flows.
- HTTP requests validate inputs for 2FA and password changes.
- Controllers expose endpoints for managing security settings and enforcing policies.
- Middleware enforces password change requirements and other security rules.
- Frontend components manage 2FA setup, recovery codes, and passkey registration/verification.
- Migrations add necessary columns and tables for 2FA, passkeys, and password change tracking.
- Tests verify critical security behaviors.

```mermaid
graph TB
subgraph "Config"
CFG_F["Fortify Config"]
CFG_A["Auth Config"]
CFG_S["Session Config"]
end
subgraph "Backend"
ACT_CNU["CreateNewUser Action"]
ACT_RUP["ResetUserPassword Action"]
REQ_TFA["TwoFactorAuthenticationRequest"]
CTRL_SEC["SecurityController"]
CTRL_FPC["ForcePasswordChangeController"]
MW_EPC["EnsurePasswordIsChanged"]
end
subgraph "Frontend"
UI_TFA["ManageTwoFactor.vue"]
UI_RC["TwoFactorRecoveryCodes.vue"]
UI_SETUP["TwoFactorSetupModal.vue"]
UI_CHALL["TwoFactorChallenge.vue"]
UI_PK_M["ManagePasskeys.vue"]
UI_PK_REG["PasskeyRegister.vue"]
UI_PK_VER["PasskeyVerify.vue"]
end
subgraph "Database"
MIG_TFA["Add Two-Factor Columns"]
MIG_PK["Create Passkeys Table"]
MIG_PCA["Add Password Changed At"]
end
CFG_F --> ACT_CNU
CFG_F --> ACT_RUP
CFG_A --> CTRL_SEC
CFG_S --> CTRL_SEC
REQ_TFA --> CTRL_SEC
CTRL_SEC --> UI_TFA
UI_TFA --> UI_RC
UI_TFA --> UI_SETUP
UI_CHALL --> CTRL_SEC
UI_PK_M --> UI_PK_REG
UI_PK_M --> UI_PK_VER
MIG_TFA --> CTRL_SEC
MIG_PK --> UI_PK_M
MIG_PCA --> MW_EPC
```

**Diagram sources**
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

**Section sources**
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)
- [CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

## Core Components
- Two-Factor Authentication (2FA):
  - Setup and verification are handled by controllers and frontend components that integrate with Fortify’s 2FA capabilities.
  - Recovery codes are generated and managed through dedicated UI components.
- Passkey/Passwordless Authentication:
  - Registration and login flows use WebAuthn via Fortify’s passkey support, coordinated by frontend components and backend actions.
- Password Policy Enforcement:
  - Centralized validation rules ensure passwords meet complexity requirements.
  - Force password change middleware ensures users update their credentials after administrative actions or policy updates.
- Password Reset Workflow:
  - Reset actions coordinate email-based token issuance and secure password updates.

**Section sources**
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)

## Architecture Overview
The security architecture integrates Laravel Fortify with custom middleware, request validation, and Vue components to deliver a cohesive authentication experience.

```mermaid
sequenceDiagram
participant User as "User"
participant FE as "Frontend Components"
participant API as "SecurityController"
participant Fortify as "Fortify Services"
participant DB as "Database"
User->>FE : Open Security Settings
FE->>API : Request 2FA status
API->>DB : Fetch user 2FA state
DB-->>API : 2FA enabled/disabled
API-->>FE : State response
User->>FE : Initiate 2FA Setup
FE->>API : Generate QR/Secret
API->>Fortify : Create TOTP secret
Fortify-->>API : Secret + QR data
API-->>FE : QR + instructions
User->>FE : Submit Verification Code
FE->>API : Verify code
API->>Fortify : Validate TOTP
Fortify-->>API : Success/Failure
API-->>FE : Update 2FA state
User->>FE : Manage Recovery Codes
FE->>API : Regenerate/Download
API->>DB : Store new codes
DB-->>API : Confirmation
API-->>FE : Display codes
User->>FE : Register Passkey
FE->>API : Start WebAuthn registration
API->>Fortify : Begin passkey flow
Fortify-->>API : Challenge
API-->>FE : Challenge payload
FE->>API : Submit attestation
API->>Fortify : Complete registration
Fortify-->>API : Success
API-->>FE : Confirm passkey added
User->>FE : Login with Passkey
FE->>API : Start WebAuthn authentication
API->>Fortify : Begin passkey auth
Fortify-->>API : Challenge
API-->>FE : Challenge payload
FE->>API : Submit assertion
API->>Fortify : Verify assertion
Fortify-->>API : Auth result
API-->>FE : Redirect or error
```

**Diagram sources**
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)

## Detailed Component Analysis

### Two-Factor Authentication (2FA)
- Setup Flow:
  - Users initiate 2FA from the security settings page.
  - A secret is generated and a QR code is presented for scanning with an authenticator app.
  - Verification requires entering a code from the app; upon success, 2FA is enabled.
- Verification Flow:
  - After password entry, users are challenged for a TOTP code.
  - Successful verification grants access; failures prompt retry or fallback options.
- Recovery Codes:
  - Recovery codes are generated when enabling 2FA.
  - Users can download or regenerate codes securely.

```mermaid
flowchart TD
Start(["Start 2FA Setup"]) --> GenerateSecret["Generate TOTP Secret"]
GenerateSecret --> ShowQR["Display QR Code"]
ShowQR --> EnterCode["Enter Authenticator Code"]
EnterCode --> Validate{"Code Valid?"}
Validate --> |No| Retry["Prompt Retry"]
Retry --> EnterCode
Validate --> |Yes| Enable2FA["Enable 2FA"]
Enable2FA --> GenerateCodes["Generate Recovery Codes"]
GenerateCodes --> OfferDownload["Offer Download/View"]
OfferDownload --> End(["Complete"])
```

**Diagram sources**
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)

**Section sources**
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [TwoFactorRecoveryCodes.vue](file://resources/js/components/TwoFactorRecoveryCodes.vue)
- [TwoFactorSetupModal.vue](file://resources/js/components/TwoFactorSetupModal.vue)
- [TwoFactorChallenge.vue](file://resources/js/pages/auth/TwoFactorChallenge.vue)
- [2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)

### Passkey/Passwordless Authentication (WebAuthn)
- Registration:
  - Users register a passkey via browser WebAuthn prompts.
  - Backend initiates a challenge and validates attestation.
- Login:
  - Users authenticate using stored passkeys without passwords.
  - Backend verifies assertions against registered credentials.

```mermaid
sequenceDiagram
participant User as "User"
participant FE as "PasskeyRegister.vue"
participant API as "SecurityController"
participant Fortify as "Fortify Passkey Service"
participant DB as "Database"
User->>FE : Click "Register Passkey"
FE->>API : Start registration
API->>Fortify : Create challenge
Fortify-->>API : Challenge object
API-->>FE : Challenge payload
FE->>FE : Trigger WebAuthn registration
FE->>API : Submit attestation
API->>Fortify : Finalize registration
Fortify-->>API : Success
API->>DB : Store credential
DB-->>API : Confirmation
API-->>FE : Registration complete
User->>FE : Click "Login with Passkey"
FE->>API : Start authentication
API->>Fortify : Create challenge
Fortify-->>API : Challenge object
API-->>FE : Challenge payload
FE->>FE : Trigger WebAuthn authentication
FE->>API : Submit assertion
API->>Fortify : Verify assertion
Fortify-->>API : Auth result
API-->>FE : Redirect or error
```

**Diagram sources**
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

**Section sources**
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [PasskeyRegister.vue](file://resources/js/components/PasskeyRegister.vue)
- [PasskeyVerify.vue](file://resources/js/components/PasskeyVerify.vue)
- [2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

### Password Policy Enforcement and Change Requirements
- Policy Rules:
  - Centralized validation rules enforce complexity, length, and uniqueness constraints.
- Forced Changes:
  - Middleware checks a timestamp column to require password updates after administrative actions or policy changes.
- Reset Workflow:
  - Reset actions handle token generation, email delivery, and secure password updates.

```mermaid
flowchart TD
Start(["Password Change Required?"]) --> CheckTS["Check password_changed_at"]
CheckTS --> HasTS{"Timestamp set?"}
HasTS --> |No| AllowAccess["Allow Access"]
HasTS --> |Yes| Enforce["Redirect to Force Change Page"]
Enforce --> ValidateInput["Validate New Password"]
ValidateInput --> MeetsPolicy{"Meets Policy?"}
MeetsPolicy --> |No| ShowErrors["Show Validation Errors"]
ShowErrors --> ValidateInput
MeetsPolicy --> |Yes| UpdateTS["Update Timestamp"]
UpdateTS --> AllowAccess
```

**Diagram sources**
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

**Section sources**
- [PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [ForcePasswordChangeController.php](file://app/Http/Controllers/ForcePasswordChangeController.php)
- [2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)

### Password Reset Workflow
- Steps:
  - User requests reset via email link.
  - Token is validated and password updated securely.
  - Session is refreshed and user redirected.

```mermaid
sequenceDiagram
participant User as "User"
participant FE as "Forgot/Reset Pages"
participant API as "Fortify Reset Actions"
participant Mail as "Mail Service"
participant DB as "Database"
User->>FE : Request Password Reset
FE->>API : Send reset link
API->>DB : Generate token
DB-->>API : Token stored
API->>Mail : Send email with link
Mail-->>API : Delivery confirmation
User->>FE : Click link & enter new password
FE->>API : Submit reset form
API->>DB : Validate token & update password
DB-->>API : Success
API-->>FE : Redirect to login
```

**Diagram sources**
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)

**Section sources**
- [ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)

### Custom Security Middleware and Fortify Configuration
- Middleware:
  - EnsurePasswordIsChanged enforces mandatory password updates based on timestamps.
- Fortify Options:
  - Configuration controls 2FA, passkeys, password policies, and session behavior.
- Events:
  - Security events can be logged or trigger notifications via Fortify hooks.

```mermaid
classDiagram
class EnsurePasswordIsChanged {
+handle(request, next) void
-checkPasswordChangeRequired(user) bool
}
class FortifyConfig {
+twoFactorEnabled boolean
+passkeysEnabled boolean
+passwordPolicy map
+sessionTimeout int
}
EnsurePasswordIsChanged --> FortifyConfig : "reads config"
```

**Diagram sources**
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [fortify.php](file://config/fortify.php)

**Section sources**
- [EnsurePasswordIsChanged.php](file://app/Http/Middleware/EnsurePasswordIsChanged.php)
- [fortify.php](file://config/fortify.php)

## Dependency Analysis
Security features depend on Laravel Fortify, session management, and database migrations. Frontend components rely on Vue.js and Inertia.js for seamless interactions.

```mermaid
graph TB
Fortify["Fortify Package"] --> Auth["Auth System"]
Fortify --> Session["Session Management"]
Fortify --> DB["Database"]
FE["Vue Components"] --> Inertia["Inertia.js"]
Inertia --> API["Laravel Controllers"]
API --> Fortify
API --> DB
```

**Diagram sources**
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)

**Section sources**
- [fortify.php](file://config/fortify.php)
- [auth.php](file://config/auth.php)
- [session.php](file://config/session.php)

## Performance Considerations
- 2FA and passkey operations involve cryptographic computations; cache frequently accessed data where appropriate.
- Avoid excessive database queries during authentication flows; batch operations when possible.
- Use efficient session storage backends (e.g., Redis) for high-concurrency environments.
- Optimize frontend component rendering by lazy-loading heavy modules.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
- 2FA Issues:
  - Verify time synchronization between device and server.
  - Check recovery codes if authenticator app is unavailable.
- Passkey Failures:
  - Ensure browser supports WebAuthn and permissions are granted.
  - Confirm passkey registration completed successfully.
- Password Reset Problems:
  - Validate token expiration and email delivery logs.
  - Review password policy constraints for errors.
- Session Security:
  - Inspect session timeout and cookie settings.
  - Monitor CSRF token validity in requests.

**Section sources**
- [TwoFactorChallengeTest.php](file://tests/Feature/Auth/TwoFactorChallengeTest.php)
- [PasswordResetTest.php](file://tests/Feature/Auth/PasswordResetTest.php)
- [ForcePasswordChangeTest.php](file://tests/Feature/Auth/ForcePasswordChangeTest.php)

## Conclusion
Stream XLocal implements robust security features through a combination of Laravel Fortify, custom middleware, and modern frontend components. Two-factor authentication and passkey support enhance account protection, while password policies and forced changes ensure compliance. Proper configuration of sessions, CSRF protection, and input validation further strengthens the application against common vulnerabilities. Developers should follow best practices outlined here to maintain a secure and user-friendly experience.

[No sources needed since this section summarizes without analyzing specific files]