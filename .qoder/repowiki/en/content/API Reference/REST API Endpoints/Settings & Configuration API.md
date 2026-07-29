# Settings & Configuration API

<cite>
**Referenced Files in This Document**
- [routes/settings.php](file://routes/settings.php)
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [app/Http/Requests/Settings/PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [app/Http/Requests/Settings/ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [database/migrations/2024_01_01_000000_create_users_table.php](file://database/migrations/2024_01_01_000000_create_users_table.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [config/fortify.php](file://config/fortify.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)
- [app/Concerns/PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)
- [app/Concerns/ProfileValidationRules.php](file://app/Concerns/ProfileValidationRules.php)
- [tests/Feature/Settings/ProfileUpdateTest.php](file://tests/Feature/Settings/ProfileUpdateTest.php)
- [tests/Feature/Settings/SecurityTest.php](file://tests/Feature/Settings/SecurityTest.php)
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
This document provides detailed API documentation for Stream XLocal’s settings and configuration endpoints focused on user profile management and security controls. It covers:
- User profile updates (personal information, avatar uploads, preferences)
- Security operations (password changes, two-factor authentication setup, passkey management)
- Authentication requirements and session handling
- Request/response examples with validation rules, error handling, and security considerations
- Data privacy controls and account lifecycle operations
- Common self-service workflows for users

Note: The application is a web-based Laravel system using Inertia.js. Endpoints are served via the web stack and protected by middleware. There is no separate REST API; requests follow standard HTTP semantics with JSON payloads where applicable.

## Project Structure
The settings functionality is implemented under the Settings controllers and routes, with request validation classes and Fortify integration for authentication flows.

```mermaid
graph TB
subgraph "Routes"
R["routes/settings.php"]
end
subgraph "Controllers"
PC["Settings/ProfileController"]
SC["Settings/SecurityController"]
end
subgraph "Requests"
PUR["Settings/ProfileUpdateRequest"]
PWR["Settings/PasswordUpdateRequest"]
TFA["Settings/TwoFactorAuthenticationRequest"]
PDR["Settings/ProfileDeleteRequest"]
end
subgraph "Models"
U["User"]
end
subgraph "Auth & Session"
CFG_AUTH["config/auth.php"]
CFG_SESS["config/session.php"]
FSP["FortifyServiceProvider"]
ACT_NEW["CreateNewUser"]
ACT_RST["ResetUserPassword"]
end
R --> PC
R --> SC
PC --> PUR
SC --> PWR
SC --> TFA
SC --> PDR
PC --> U
SC --> U
PC -.-> CFG_SESS
SC -.-> CFG_AUTH
FSP --> ACT_NEW
FSP --> ACT_RST
```

**Diagram sources**
- [routes/settings.php](file://routes/settings.php)
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [app/Http/Requests/Settings/PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [app/Http/Requests/Settings/ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [config/auth.php](file://config/auth.php)
- [config/session.php](file://config/session.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)

**Section sources**
- [routes/settings.php](file://routes/settings.php)
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)

## Core Components
- ProfileController: Handles user profile retrieval and updates including personal information and avatar uploads.
- SecurityController: Manages password changes, two-factor authentication setup/enabled/disabled, recovery codes, and passkey registration/management.
- Request validators: Enforce field-level validation and business rules for each endpoint.
- User model: Represents the authenticated user entity and related attributes.
- Fortify integration: Provides authentication scaffolding, password reset actions, and optional 2FA/passkey support.

Key responsibilities:
- Input validation and sanitization
- File upload handling for avatars
- Secure password hashing and rotation
- Two-factor state management and recovery code generation
- Passkey lifecycle operations

**Section sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [app/Http/Requests/Settings/PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [app/Http/Requests/Settings/ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)

## Architecture Overview
The settings endpoints are part of the web stack and rely on Laravel’s routing, middleware, and Fortify for authentication. Requests flow from routes to controllers, which use request validators and interact with the User model. Session configuration governs persistence and cookie behavior.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Router as "routes/settings.php"
participant Ctrl as "Settings Controller"
participant Req as "Request Validator"
participant Model as "User Model"
participant Auth as "Auth/Session"
Client->>Router : "HTTP request"
Router->>Ctrl : "Dispatch controller action"
Ctrl->>Req : "Validate input"
Req-->>Ctrl : "Validated data or errors"
Ctrl->>Model : "Persist changes"
Model-->>Ctrl : "Updated record"
Ctrl-->>Client : "JSON response"
Note over Auth,Client : "Authenticated sessions required"
```

**Diagram sources**
- [routes/settings.php](file://routes/settings.php)
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [app/Http/Requests/Settings/PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [app/Http/Requests/Settings/ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [app/Models/User.php](file://app/Models/User.php)
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)

## Detailed Component Analysis

### Authentication Requirements and Session Handling
- All settings endpoints require an authenticated session.
- Session configuration is defined in the session config file and affects cookie domain, secure flags, and lifetime.
- Fortify is configured via its service provider and actions for user creation and password reset.

Operational notes:
- Ensure cookies are sent with cross-site requests if needed by configuring CORS and session cookie policies appropriately.
- Password reset flows integrate with Fortify actions.

**Section sources**
- [config/session.php](file://config/session.php)
- [config/auth.php](file://config/auth.php)
- [config/fortify.php](file://config/fortify.php)
- [app/Providers/FortifyServiceProvider.php](file://app/Providers/FortifyServiceProvider.php)
- [app/Actions/Fortify/CreateNewUser.php](file://app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](file://app/Actions/Fortify/ResetUserPassword.php)

### Profile Management Endpoints

#### Update Profile Information
- Purpose: Update personal information fields such as name, email, and other profile attributes.
- Method: Typically PUT/PATCH to the profile update route.
- Authentication: Required.
- Validation: Enforced by the profile update request validator.
- Response: Updated profile object or error details.

Common fields:
- Name: string, non-empty, max length constraints.
- Email: string, valid email format, unique per user.
- Additional profile fields: as defined by the model and request validator.

Error handling:
- Validation errors return structured messages keyed by field.
- Conflict errors for duplicate emails.

Security considerations:
- CSRF protection applies to state-changing requests.
- Sensitive fields validated server-side.

**Section sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [app/Models/User.php](file://app/Models/User.php)

#### Upload Avatar
- Purpose: Upload or replace the user’s avatar image.
- Method: POST to the avatar upload route with multipart/form-data.
- Authentication: Required.
- Validation: File type, size limits, and dimensions enforced by the request validator.
- Response: Success confirmation with updated avatar URL or error details.

File constraints:
- Allowed types: common image formats.
- Max size: bounded by configuration and validator.
- Storage: persisted via filesystem disk.

Security considerations:
- Validate MIME type and extension.
- Sanitize filenames and store outside public directories when possible.

**Section sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)

#### Preferences
- Purpose: Manage user preferences such as theme or language selection.
- Method: PUT/PATCH to the preferences route.
- Authentication: Required.
- Validation: Enumerated values and defaults enforced by the request validator.
- Response: Updated preferences object.

Privacy note:
- Preferences are user-scoped and not shared across accounts.

**Section sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)

### Security Endpoints

#### Change Password
- Purpose: Update the current user’s password.
- Method: PUT/PATCH to the password change route.
- Authentication: Required.
- Validation: Current password verification and new password strength enforced by the password update request validator and password validation rules.
- Response: Success confirmation or error details.

Password policy:
- Minimum length and complexity requirements.
- Cannot reuse recent passwords if enforced by configuration.

Security considerations:
- Require current password to prevent unauthorized changes.
- Invalidate existing sessions if configured after password change.

**Section sources**
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [app/Concerns/PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)

#### Two-Factor Authentication (2FA)
- Purpose: Enable/disable 2FA, generate recovery codes, and manage QR code provisioning.
- Method: Various endpoints for enabling, disabling, and generating recovery codes.
- Authentication: Required.
- Validation: Enforced by the 2FA request validator.
- Response: Status, QR code URI, or recovery codes.

Workflow:
- Enable 2FA: Generate secret and return QR code URI for authenticator apps.
- Confirm enablement: Submit verification code.
- Recovery codes: Generate and display once; store securely.
- Disable 2FA: Requires confirmation and possibly re-authentication.

Security considerations:
- Secret keys stored securely.
- Recovery codes should be shown only once and stored hashed.

**Section sources**
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)

#### Passkey Management
- Purpose: Register, list, and delete passkeys for passwordless authentication.
- Method: Endpoints for registration initiation, completion, listing, and deletion.
- Authentication: Required.
- Validation: Enforced by request validators and WebAuthn protocol constraints.
- Response: Registration status, passkey identifiers, or errors.

Data model:
- Passkeys table stores credential metadata linked to the user.

Security considerations:
- Use platform authenticators and enforce attestation.
- Store only necessary credential data; avoid sensitive raw keys.

**Section sources**
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)

#### Delete Account
- Purpose: Permanently delete the current user account and associated data.
- Method: DELETE to the profile delete route.
- Authentication: Required.
- Validation: Enforced by the profile delete request validator.
- Response: Confirmation of deletion or error details.

Privacy implications:
- Irreversible operation.
- Ensure data retention policies are followed.

**Section sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Requests/Settings/ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)

### Data Privacy Controls
- Users can update personal information and preferences.
- Users can remove their avatar and delete their account.
- Two-factor and passkey configurations enhance security posture.
- No explicit export/import endpoints are present in the settings scope; any backup/restore would be handled elsewhere or via administrative tools.

[No sources needed since this section summarizes without analyzing specific files]

### Backup/Restore and Configuration Export/Import
- Not implemented within the settings endpoints documented here.
- If required, consider adding dedicated endpoints with strict authorization and audit logging.

[No sources needed since this section provides general guidance]

## Dependency Analysis
The following diagram shows key dependencies among controllers, request validators, models, and configuration.

```mermaid
classDiagram
class ProfileController {
+updateProfile()
+uploadAvatar()
+updatePreferences()
}
class SecurityController {
+changePassword()
+enableTwoFactor()
+disableTwoFactor()
+generateRecoveryCodes()
+registerPasskey()
+listPasskeys()
+deletePasskey()
}
class ProfileUpdateRequest
class PasswordUpdateRequest
class TwoFactorAuthenticationRequest
class ProfileDeleteRequest
class User {
+attributes
+relationships
}
ProfileController --> ProfileUpdateRequest : "uses"
SecurityController --> PasswordUpdateRequest : "uses"
SecurityController --> TwoFactorAuthenticationRequest : "uses"
ProfileController --> ProfileDeleteRequest : "uses"
ProfileController --> User : "updates"
SecurityController --> User : "updates"
```

**Diagram sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [app/Http/Requests/Settings/PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [app/Http/Requests/Settings/ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [app/Models/User.php](file://app/Models/User.php)

**Section sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [app/Http/Requests/Settings/PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [app/Http/Requests/Settings/ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)
- [app/Models/User.php](file://app/Models/User.php)

## Performance Considerations
- Avoid unnecessary database queries by batching updates where appropriate.
- Cache frequently read profile data if exposed via additional endpoints.
- Limit avatar upload sizes and compress images server-side to reduce storage and bandwidth.
- Use background jobs for heavy operations like large file processing or cleanup tasks.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Validation failures: Check request payload against validator rules and ensure required fields are present.
- File upload errors: Verify allowed types, size limits, and storage disk permissions.
- Password change failures: Confirm current password correctness and that new password meets complexity requirements.
- 2FA issues: Ensure time synchronization for TOTP and verify recovery codes are used correctly.
- Passkey problems: Confirm browser/device support and proper origin configuration.

Testing references:
- Feature tests demonstrate expected behaviors for profile updates and security operations.

**Section sources**
- [tests/Feature/Settings/ProfileUpdateTest.php](file://tests/Feature/Settings/ProfileUpdateTest.php)
- [tests/Feature/Settings/SecurityTest.php](file://tests/Feature/Settings/SecurityTest.php)

## Conclusion
Stream XLocal’s settings and configuration endpoints provide robust user profile management and security controls. They leverage Laravel’s request validation, Fortify integration, and clear separation of concerns between controllers and validators. By adhering to the documented authentication requirements, validation rules, and security considerations, clients can implement reliable self-service operations for users.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Request/Response Examples

#### Update Profile
- Method: PUT /settings/profile
- Headers: Authorization (session), Content-Type: application/json
- Body:
  - name: string, required, min length, max length
  - email: string, required, valid email, unique
  - preferences: object, optional, enumerated keys/values
- Response:
  - 200 OK: { user: { id, name, email, preferences }, message: "Profile updated." }
  - 422 Unprocessable Entity: { errors: { field: ["message"] } }
  - 403 Forbidden: { message: "Unauthorized." }

**Section sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)

#### Upload Avatar
- Method: POST /settings/avatar
- Headers: Authorization (session), Content-Type: multipart/form-data
- Body:
  - avatar: file, required, image/*, max size limit
- Response:
  - 200 OK: { message: "Avatar updated.", avatar_url: "..." }
  - 422 Unprocessable Entity: { errors: { avatar: ["message"] } }
  - 403 Forbidden: { message: "Unauthorized." }

**Section sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)

#### Change Password
- Method: PUT /settings/password
- Headers: Authorization (session), Content-Type: application/json
- Body:
  - current_password: string, required
  - password: string, required, meets complexity rules
  - password_confirmation: string, required, must match password
- Response:
  - 200 OK: { message: "Password changed." }
  - 422 Unprocessable Entity: { errors: { field: ["message"] } }
  - 403 Forbidden: { message: "Unauthorized." }

**Section sources**
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [app/Concerns/PasswordValidationRules.php](file://app/Concerns/PasswordValidationRules.php)

#### Enable Two-Factor Authentication
- Method: POST /settings/two-factor
- Headers: Authorization (session), Content-Type: application/json
- Body:
  - action: "enable", "confirm", "disable"
  - code: string, required for confirm
- Response:
  - 200 OK: { qr_code_uri: "...", message: "Enable 2FA." }
  - 200 OK: { message: "2FA enabled." }
  - 200 OK: { message: "2FA disabled." }
  - 422 Unprocessable Entity: { errors: { code: ["message"] } }
  - 403 Forbidden: { message: "Unauthorized." }

**Section sources**
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)

#### Generate Recovery Codes
- Method: POST /settings/two-factor/recovery-codes
- Headers: Authorization (session), Content-Type: application/json
- Body:
  - action: "generate"
- Response:
  - 200 OK: { codes: ["xxxxx"], message: "Recovery codes generated." }
  - 403 Forbidden: { message: "Unauthorized." }

**Section sources**
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)

#### Register Passkey
- Method: POST /settings/passkeys/register
- Headers: Authorization (session), Content-Type: application/json
- Body:
  - action: "register"
- Response:
  - 200 OK: { challenge_id: "...", message: "Register passkey." }
  - 422 Unprocessable Entity: { errors: { field: ["message"] } }
  - 403 Forbidden: { message: "Unauthorized." }

**Section sources**
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)

#### List Passkeys
- Method: GET /settings/passkeys
- Headers: Authorization (session)
- Response:
  - 200 OK: { passkeys: [{ id, name, last_used_at }] }
  - 403 Forbidden: { message: "Unauthorized." }

**Section sources**
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)

#### Delete Passkey
- Method: DELETE /settings/passkeys/{id}
- Headers: Authorization (session)
- Response:
  - 200 OK: { message: "Passkey deleted." }
  - 404 Not Found: { message: "Not found." }
  - 403 Forbidden: { message: "Unauthorized." }

**Section sources**
- [app/Http/Controllers/Settings/SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)

#### Delete Account
- Method: DELETE /settings/profile
- Headers: Authorization (session), Content-Type: application/json
- Body:
  - password: string, required for confirmation
- Response:
  - 200 OK: { message: "Account deleted." }
  - 422 Unprocessable Entity: { errors: { password: ["message"] } }
  - 403 Forbidden: { message: "Unauthorized." }

**Section sources**
- [app/Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Requests/Settings/ProfileDeleteRequest.php](file://app/Http/Requests/Settings/ProfileDeleteRequest.php)

### Data Models

```mermaid
erDiagram
USER {
uuid id PK
string name
string email UK
timestamp created_at
timestamp updated_at
enum role
timestamp password_changed_at
string two_factor_secret
boolean two_factor_confirmed_at
}
PASSKEY {
uuid id PK
uuid user_id FK
string name
string credential_id
string public_key
integer sign_count
timestamp last_used_at
timestamp created_at
timestamp updated_at
}
USER ||--o{ PASSKEY : "has many"
```

**Diagram sources**
- [database/migrations/2024_01_01_000000_create_users_table.php](file://database/migrations/2024_01_01_000000_create_users_table.php)
- [database/migrations/2026_07_15_033558_add_role_to_users_table.php](file://database/migrations/2026_07_15_033558_add_role_to_users_table.php)
- [database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php](file://database/migrations/2026_07_15_041209_add_password_changed_at_to_users_table.php)
- [database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php)
- [database/migrations/2024_01_01_000000_create_passkeys_table.php](file://database/migrations/2024_01_01_000000_create_passkeys_table.php)