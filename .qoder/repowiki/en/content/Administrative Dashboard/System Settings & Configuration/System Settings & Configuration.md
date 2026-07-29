# System Settings & Configuration

<cite>
**Referenced Files in This Document**
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [Setting.php](file://app/Models/Setting.php)
- [User.php](file://app/Models/User.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [settings.php (routes)](file://routes/settings.php)
- [admin.php (routes)](file://routes/admin.php)
- [web.php (routes)](file://routes/web.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [2024_01_01_000000_create_users_table.php](file://database/migrations/0001_01_01_000000_create_users_table.php)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [sw.js](file://public/sw.js)
- [app.blade.php](file://resources/views/app.blade.php)
- [settings.json (en)](file://resources/js/locales/en/settings.json)
- [settings.php (lang)](file://lang/en/settings.php)
- [GeneralSettingsTest.php](file://tests/Feature/Admin/GeneralSettingsTest.php)
- [ProfileUpdateTest.php](file://tests/Feature/Settings/ProfileUpdateTest.php)
- [SecurityTest.php](file://tests/Feature/Settings/SecurityTest.php)
- [ThemeSettingsTest.php](file://tests/Feature/Settings/ThemeSettingsTest.php)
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
This document explains the system settings and configuration management interface, covering:
- General settings panel for application-wide configuration (site information, email settings, maintenance mode)
- Theme and appearance customization (colors, layouts, branding)
- Progressive Web App (PWA) configuration (offline capabilities, push notifications, installation prompts)
- User profile management (personal settings, notification preferences, account security)
- Security settings (password policies, session management, two-factor authentication)
- Practical examples for custom themes, extending settings panels, and integrating with external configuration services
- Backup and restore procedures for system settings, migration between environments, and security best practices

## Project Structure
The settings subsystem is implemented across controllers, requests, models, middleware, routes, views, and frontend pages/composables. The key areas are:
- Admin settings controllers for general, theme, and PWA settings
- User-facing settings controllers for profile and security
- Validation requests to enforce input rules
- A settings model and database table for persistent configuration
- Middleware to apply appearance/theme at request time
- Frontend pages and composables for UI and client-side behavior
- Routes that expose endpoints for both admin and user settings
- Tests validating core flows

```mermaid
graph TB
subgraph "Admin Settings"
GSC["GeneralSettingsController"]
TSC["ThemeSettingsController"]
PSC["PwaSettingsController"]
end
subgraph "User Settings"
PC["ProfileController"]
SC["SecurityController"]
end
subgraph "Persistence"
SM["Setting Model"]
UM["User Model"]
DB["Database"]
end
subgraph "Middleware"
HA["HandleAppearance"]
end
subgraph "Frontend"
AP["Appearance.vue"]
PF["Profile.vue"]
SE["Security.vue"]
UA["useAppearance.ts"]
UT["useTheme.ts"]
UP["usePwaInstall.ts"]
U2F["useTwoFactorAuth.ts"]
end
subgraph "Routes"
RS["routes/settings.php"]
RA["routes/admin.php"]
RW["routes/web.php"]
end
GSC --> SM
TSC --> SM
PSC --> SM
PC --> UM
SC --> UM
HA --> SM
AP --> UA
AP --> UT
PF --> U2F
SE --> U2F
PSC --> UP
RS --> PC
RS --> SC
RA --> GSC
RA --> TSC
RA --> PSC
RW --> HA
```

**Diagram sources**
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [Setting.php](file://app/Models/Setting.php)
- [User.php](file://app/Models/User.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [settings.php (routes)](file://routes/settings.php)
- [admin.php (routes)](file://routes/admin.php)
- [web.php (routes)](file://routes/web.php)

**Section sources**
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [Setting.php](file://app/Models/Setting.php)
- [User.php](file://app/Models/User.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [settings.php (routes)](file://routes/settings.php)
- [admin.php (routes)](file://routes/admin.php)
- [web.php (routes)](file://routes/web.php)

## Core Components
- General settings controller manages site info, email, and maintenance toggles via validated requests and persists changes through the settings model.
- Theme settings controller updates appearance-related settings and integrates with a theme service for applying them.
- PWA settings controller configures offline and push features; the frontend uses a dedicated composable for install prompts and service worker integration.
- Profile controller handles personal data updates with validation and persistence on the user model.
- Security controller manages password changes and two-factor authentication setup, leveraging validation requests and user model methods.
- HandleAppearance middleware applies current theme/appearance settings to each request context.
- Settings and User models provide persistence layers backed by migrations.

**Section sources**
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [Setting.php](file://app/Models/Setting.php)
- [User.php](file://app/Models/User.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

## Architecture Overview
The settings architecture follows a layered approach:
- Controllers receive HTTP requests and delegate to validation requests for input sanitization.
- Models persist settings and user data to the database.
- Middleware injects appearance settings into the request lifecycle.
- Frontend pages interact with backend APIs and use composables for local state and browser integrations (theme, PWA, 2FA).

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant Route as "routes/admin.php"
participant Controller as "GeneralSettingsController"
participant Request as "GeneralSettingsUpdateRequest"
participant Model as "Setting Model"
participant DB as "Database"
Admin->>Route : "POST /admin/settings/general"
Route->>Controller : "handle(request)"
Controller->>Request : "validate()"
Request-->>Controller : "validated data"
Controller->>Model : "update(key, value)"
Model->>DB : "persist"
DB-->>Model : "success"
Model-->>Controller : "updated"
Controller-->>Admin : "JSON response"
```

**Diagram sources**
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [Setting.php](file://app/Models/Setting.php)
- [admin.php (routes)](file://routes/admin.php)

## Detailed Component Analysis

### General Settings Panel
Purpose:
- Configure application-wide settings such as site name, description, URL, email defaults, and maintenance mode.

Key elements:
- Controller: Validates incoming fields and persists changes via the settings model.
- Validation: Ensures required fields, formats, and constraints are met before saving.
- Persistence: Uses the settings model to store key-value pairs or structured records.

Operational flow:
- Admin submits form data to the general settings endpoint.
- Validation request enforces business rules.
- Controller updates the settings model and returns a success response.

```mermaid
flowchart TD
Start(["Submit General Settings"]) --> Validate["Validate Input<br/>via GeneralSettingsUpdateRequest"]
Validate --> Valid{"Valid?"}
Valid --> |No| ReturnError["Return Validation Errors"]
Valid --> |Yes| Update["Persist via Setting Model"]
Update --> Success["Return Success Response"]
ReturnError --> End(["End"])
Success --> End
```

**Diagram sources**
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [Setting.php](file://app/Models/Setting.php)

**Section sources**
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

### Theme and Appearance Customization
Purpose:
- Allow administrators to modify colors, layouts, and branding elements across the platform.

Key elements:
- Controller: Updates theme-related settings and delegates to a theme service for application logic.
- Service: Encapsulates theme application logic and may coordinate with storage or asset pipelines.
- Middleware: Applies current appearance settings to each request, ensuring consistent rendering.
- Frontend: Pages and composables manage theme selection and runtime updates.

Implementation highlights:
- Theme settings controller writes to the settings model using validated inputs.
- Theme service centralizes theme resolution and application.
- HandleAppearance middleware reads current theme from settings and injects it into the request context.
- Appearance page and composables update local state and trigger server-side changes.

```mermaid
classDiagram
class ThemeSettingsController {
+update(request)
}
class ThemeService {
+apply(themeConfig)
+resolve()
}
class HandleAppearance {
+handle(request, next)
}
class Setting {
+get(key)
+set(key, value)
}
ThemeSettingsController --> ThemeService : "uses"
ThemeSettingsController --> Setting : "persists"
HandleAppearance --> Setting : "reads"
```

**Diagram sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [Setting.php](file://app/Models/Setting.php)

Practical example: Implementing a custom theme
- Define new theme options in the theme settings controller and validation request.
- Extend the theme service to handle additional assets or layout variants.
- Update the appearance page to include controls for the new options.
- Ensure HandleAppearance middleware propagates the new theme to the request context.

**Section sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)

### Progressive Web App (PWA) Configuration
Purpose:
- Configure offline capabilities, push notifications, and installation prompts.

Key elements:
- Controller: Manages PWA-related settings and exposes endpoints for status and configuration.
- Frontend composable: Handles installation prompts and integrates with the service worker.
- Service worker: Provides offline caching and background tasks.

Operational flow:
- Admin toggles PWA features via the PWA settings controller.
- Frontend uses the PWA composable to prompt users to install the app.
- Service worker caches assets and supports offline access based on configured strategies.

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant PwaCtrl as "PwaSettingsController"
participant SW as "Service Worker"
participant Client as "Browser"
Admin->>PwaCtrl : "Update PWA settings"
PwaCtrl-->>Admin : "Success"
Client->>SW : "Register/Update"
SW-->>Client : "Offline ready"
Client->>Client : "Show install prompt"
```

**Diagram sources**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [sw.js](file://public/sw.js)

Practical example: Integrating with external configuration services
- Add an external configuration provider to the PWA settings controller to fetch remote feature flags.
- Cache remote configuration locally and fall back to defaults when unavailable.
- Expose endpoints to refresh configuration and notify the frontend of changes.

**Section sources**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [sw.js](file://public/sw.js)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)

### User Profile Management
Purpose:
- Manage personal settings, notification preferences, and account details.

Key elements:
- Controller: Validates and updates user profile data.
- Validation request: Enforces field constraints and formats.
- Frontend page: Presents editable fields and sends updates to the backend.

Operational flow:
- User edits profile information on the profile page.
- Frontend submits updated data to the profile controller.
- Validation request ensures correctness.
- Controller persists changes to the user model.

```mermaid
sequenceDiagram
participant User as "User"
participant Page as "Profile.vue"
participant Ctrl as "ProfileController"
participant Req as "ProfileUpdateRequest"
participant Model as "User Model"
User->>Page : "Edit profile"
Page->>Ctrl : "PUT /settings/profile"
Ctrl->>Req : "validate()"
Req-->>Ctrl : "validated data"
Ctrl->>Model : "update(user, data)"
Model-->>Ctrl : "success"
Ctrl-->>Page : "JSON response"
```

**Diagram sources**
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)

**Section sources**
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [User.php](file://app/Models/User.php)
- [Profile.vue](file://resources/js/pages/settings/Profile.vue)

### Security Settings
Purpose:
- Manage password policies, session management, and two-factor authentication.

Key elements:
- Controller: Handles password updates and 2FA setup/verification.
- Validation requests: Enforce password complexity and 2FA requirements.
- Frontend components: Provide UI for managing passkeys and 2FA.
- Database migrations: Include columns for two-factor authentication.

Operational flow:
- User initiates password change or 2FA setup from the security page.
- Frontend calls the security controller endpoints.
- Validation requests ensure compliance with policy.
- Controller updates the user model and returns status.

```mermaid
sequenceDiagram
participant User as "User"
participant SecPage as "Security.vue"
participant SecCtrl as "SecurityController"
participant PassReq as "PasswordUpdateRequest"
participant TwoFReq as "TwoFactorAuthenticationRequest"
participant UserModel as "User Model"
User->>SecPage : "Change password / Enable 2FA"
SecPage->>SecCtrl : "POST /settings/security/password"
SecCtrl->>PassReq : "validate()"
PassReq-->>SecCtrl : "validated"
SecCtrl->>UserModel : "update password"
SecPage->>SecCtrl : "POST /settings/security/two-factor"
SecCtrl->>TwoFReq : "validate()"
TwoFReq-->>SecCtrl : "validated"
SecCtrl->>UserModel : "enable/disable 2FA"
SecCtrl-->>SecPage : "Status responses"
```

**Diagram sources**
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [User.php](file://app/Models/User.php)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)

**Section sources**
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [User.php](file://app/Models/User.php)
- [Security.vue](file://resources/js/pages/settings/Security.vue)
- [ManageTwoFactor.vue](file://resources/js/components/ManageTwoFactor.vue)
- [ManagePasskeys.vue](file://resources/js/components/ManagePasskeys.vue)
- [useTwoFactorAuth.ts](file://resources/js/composables/useTwoFactorAuth.ts)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)

### Extending Settings Panels
To add a new settings panel:
- Create a new controller under the appropriate namespace (Admin or Settings).
- Define a validation request to enforce input rules.
- Persist data using the settings model or user model as applicable.
- Register routes in the corresponding route file.
- Build a frontend page and integrate with existing composables if needed.
- Add tests to validate the new functionality.

Example extension points:
- New theme options: extend the theme settings controller and service.
- External configuration integration: add a provider to the relevant controller and cache results.
- Additional user preferences: extend the profile controller and user model.

**Section sources**
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [admin.php (routes)](file://routes/admin.php)
- [settings.php (routes)](file://routes/settings.php)

## Dependency Analysis
The settings subsystem exhibits clear separation of concerns:
- Controllers depend on validation requests and models.
- Middleware depends on the settings model to apply appearance.
- Frontend pages depend on composables for local state and browser integrations.
- Routes wire controllers to HTTP endpoints.

```mermaid
graph LR
RA["routes/admin.php"] --> GSC["GeneralSettingsController"]
RA --> TSC["ThemeSettingsController"]
RA --> PSC["PwaSettingsController"]
RS["routes/settings.php"] --> PC["ProfileController"]
RS --> SC["SecurityController"]
RW["routes/web.php"] --> HA["HandleAppearance"]
GSC --> GSUR["GeneralSettingsUpdateRequest"]
GSC --> SM["Setting Model"]
TSC --> TS["ThemeService"]
TSC --> SM
PSC --> SM
PC --> PUR["ProfileUpdateRequest"]
PC --> UM["User Model"]
SC --> PUR2["PasswordUpdateRequest"]
SC --> T2F["TwoFactorAuthenticationRequest"]
SC --> UM
HA --> SM
```

**Diagram sources**
- [admin.php (routes)](file://routes/admin.php)
- [settings.php (routes)](file://routes/settings.php)
- [web.php (routes)](file://routes/web.php)
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [Setting.php](file://app/Models/Setting.php)
- [User.php](file://app/Models/User.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

**Section sources**
- [admin.php (routes)](file://routes/admin.php)
- [settings.php (routes)](file://routes/settings.php)
- [web.php (routes)](file://routes/web.php)
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)
- [GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [Setting.php](file://app/Models/Setting.php)
- [User.php](file://app/Models/User.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)

## Performance Considerations
- Cache frequently accessed settings to reduce database queries.
- Use bulk updates for batched setting changes where possible.
- Debounce frontend theme updates to minimize unnecessary network requests.
- Optimize service worker caching strategies for PWA assets.
- Avoid heavy computations in middleware; offload to background jobs if necessary.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Validation errors: Check validation requests for missing or invalid fields.
- Theme not applied: Verify middleware execution and settings persistence.
- PWA install prompt not showing: Confirm service worker registration and permissions.
- 2FA setup failures: Ensure database columns exist and frontend components are correctly integrated.
- Password policy violations: Review password validation rules and error messages.

Relevant files for debugging:
- Controllers and validation requests for error paths.
- Middleware for appearance application.
- Frontend pages and composables for client-side behavior.
- Migrations for schema verification.

**Section sources**
- [GeneralSettingsUpdateRequest.php](file://app/Http/Requests/Admin/GeneralSettingsUpdateRequest.php)
- [ProfileUpdateRequest.php](file://app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [PasswordUpdateRequest.php](file://app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [TwoFactorAuthenticationRequest.php](file://app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [sw.js](file://public/sw.js)
- [2026_07_15_170933_add_two_factor_columns_to_users_table.php](file://database/migrations/2026_07_15_170933_add_two_factor_columns_to_users_table.php)

## Conclusion
The system settings and configuration management interface provides a robust foundation for application-wide customization, user profile management, and security enhancements. By following the documented patterns and best practices, administrators can safely configure the platform, developers can extend settings panels, and operators can maintain secure and performant deployments.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Backup and Restore Procedures
- Export settings: Query the settings table and export to a structured format (e.g., JSON).
- Import settings: Validate imported data and upsert into the settings table.
- Environment migration: Use environment-specific configuration overrides and version-controlled default seeds.
- Security best practices: Encrypt sensitive values, restrict access to backup files, and audit changes.

[No sources needed since this section provides general guidance]

### Practical Examples
- Custom theme implementation:
  - Extend the theme settings controller and service.
  - Add new options to the appearance page and update the theme composable.
  - Ensure middleware applies the new theme consistently.
- Extending settings panels:
  - Create a new controller and validation request.
  - Register routes and build a frontend page.
  - Write tests to cover the new functionality.
- Integrating with external configuration services:
  - Add a provider to the relevant controller.
  - Cache remote configuration and handle fallbacks.
  - Expose endpoints to refresh configuration and notify the frontend.

**Section sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [GeneralSettingsController.php](file://app/Http/Controllers/Admin/GeneralSettingsController.php)
- [ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [SecurityController.php](file://app/Http/Controllers/Settings/SecurityController.php)

### Localization and Internationalization
- Settings labels and messages are localized via language files.
- Frontend locales provide translations for settings pages.
- Backend language files support server-side messages.

**Section sources**
- [settings.json (en)](file://resources/js/locales/en/settings.json)
- [settings.php (lang)](file://lang/en/settings.php)

### Testing Coverage
- Feature tests validate general settings updates, profile updates, security changes, and theme settings.
- Use tests to ensure validation rules, persistence, and UI interactions behave as expected.

**Section sources**
- [GeneralSettingsTest.php](file://tests/Feature/Admin/GeneralSettingsTest.php)
- [ProfileUpdateTest.php](file://tests/Feature/Settings/ProfileUpdateTest.php)
- [SecurityTest.php](file://tests/Feature/Settings/SecurityTest.php)
- [ThemeSettingsTest.php](file://tests/Feature/Settings/ThemeSettingsTest.php)