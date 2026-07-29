# Routing & Navigation

<cite>
**Referenced Files in This Document**
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Radio/Routes/web.php](file://modules/Radio/Routes/web.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Radio/Routes/front.php](file://modules/Radio/Routes/front.php)
- [modules/Radio/Routes/partner.php](file://modules/Radio/Routes/partner.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [config/inertia.php](file://config/inertia.php)
- [resources/js/app.ts](file://resources/js/app.ts)
- [resources/js/pages/Dashboard.vue](file://resources/js/pages/Dashboard.vue)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [resources/js/types/navigation.ts](file://resources/js/types/navigation.ts)
- [resources/js/components/AppSidebar.vue](file://resources/js/components/AppSidebar.vue)
- [resources/js/components/NavMain.vue](file://resources/js/components/NavMain.vue)
- [resources/js/composables/useCurrentUrl.ts](file://resources/js/composables/useCurrentUrl.ts)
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
This document explains routing and navigation patterns used across modules, focusing on:
- Route organization with separate web.php and api.php per module
- Route grouping, middleware attachment, and namespace organization
- Dynamic navigation generation via the MenuRegistry service
- Creating RESTful API endpoints, resource controllers, and route parameters
- Route caching and performance optimization
- Debugging techniques for routes and navigation
- Integration with Inertia.js for SPA navigation and client-side routing patterns

The goal is to provide a clear, practical guide that helps developers add new features consistently while maintaining performance and maintainability.

## Project Structure
Routes are organized both at the application root and within feature modules:
- Application-level routes:
  - Web routes grouped by area (admin, settings)
  - Console routes for CLI commands
- Module-level routes:
  - Each module defines its own web.php and api.php files
  - Modules register their routes through dedicated service providers

```mermaid
graph TB
subgraph "Application Routes"
RW["routes/web.php"]
RA["routes/admin.php"]
RS["routes/settings.php"]
RC["routes/console.php"]
end
subgraph "Banner Module"
BW["modules/Banner/Routes/web.php"]
BA["modules/Banner/Routes/api.php"]
BSP["modules/Banner/Providers/BannerServiceProvider.php"]
end
subgraph "Radio Module"
RWeb["modules/Radio/Routes/web.php"]
RApi["modules/Radio/Routes/api.php"]
RFront["modules/Radio/Routes/front.php"]
RPartner["modules/Radio/Routes/partner.php"]
RSP["modules/Radio/Providers/RadioServiceProvider.php"]
end
subgraph "Core Module"
CSP["modules/Core/Providers/CoreServiceProvider.php"]
MR["modules/Core/Services/MenuRegistry.php"]
end
RW --> RA
RW --> RS
BSP --> BW
BSP --> BA
RSP --> RWeb
RSP --> RApi
RSP --> RFront
RSP --> RPartner
CSP --> MR
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Radio/Routes/web.php](file://modules/Radio/Routes/web.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Radio/Routes/front.php](file://modules/Radio/Routes/front.php)
- [modules/Radio/Routes/partner.php](file://modules/Radio/Routes/partner.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)

**Section sources**
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [routes/console.php](file://routes/console.php)
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Radio/Routes/web.php](file://modules/Radio/Routes/web.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Radio/Routes/front.php](file://modules/Radio/Routes/front.php)
- [modules/Radio/Routes/partner.php](file://modules/Radio/Routes/partner.php)
- [modules/Core/Providers/CoreServiceProvider.php](file://modules/Core/Providers/CoreServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)

## Core Components
- Module Service Providers:
  - BannerServiceProvider registers Banner module routes under appropriate groups and namespaces
  - RadioServiceProvider registers multiple route files (web, api, front, partner) with distinct prefixes and middleware
- MenuRegistry:
  - Centralized registry for dynamic menu items
  - Used by UI components to render navigation based on registered entries
- Inertia integration:
  - HandleInertiaRequests middleware enriches requests for SPA rendering
  - Client-side app bootstraps Vue pages and navigates using Inertia’s router

Key responsibilities:
- Organize routes by domain and environment (web vs api)
- Apply consistent middleware groups (auth, admin, role-based)
- Provide a single source of truth for navigation data via MenuRegistry
- Ensure SPA navigation remains consistent with server-side route definitions

**Section sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

## Architecture Overview
The routing architecture separates concerns by module and environment, then aggregates them via service providers. The MenuRegistry decouples navigation data from presentation, enabling dynamic menus. Inertia bridges server-side routes with client-side Vue pages.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Router as "Laravel Router"
participant Provider as "Module ServiceProvider"
participant Controller as "Controller"
participant Menu as "MenuRegistry"
participant Inertia as "Inertia Middleware"
participant Vue as "Vue Pages"
Browser->>Router : HTTP Request
Router->>Provider : Load module routes
Router->>Controller : Dispatch to controller
Controller->>Menu : Fetch menu items
Menu-->>Controller : Menu data
Controller->>Inertia : Render page with shared data
Inertia-->>Vue : Page props + navigation
Vue-->>Browser : SPA response
```

**Diagram sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

## Detailed Component Analysis

### Module Route Registration Patterns
- Banner module:
  - Registers web and api routes under a module prefix
  - Uses namespace scoping for controllers
  - Applies common middleware groups where needed
- Radio module:
  - Registers multiple route files (web, api, front, partner)
  - Uses distinct prefixes and middleware sets per context
  - Organizes controllers by area (Admin, Front, Partner)

Best practices:
- Keep route files small and focused per module
- Use route groups for shared configuration (prefix, middleware, namespace)
- Avoid global route pollution; prefer module-scoped registration

**Section sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Banner/Routes/web.php](file://modules/Banner/Routes/web.php)
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Radio/Routes/web.php](file://modules/Radio/Routes/web.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)
- [modules/Radio/Routes/front.php](file://modules/Radio/Routes/front.php)
- [modules/Radio/Routes/partner.php](file://modules/Radio/Routes/partner.php)

### MenuRegistry Service for Dynamic Navigation
MenuRegistry centralizes navigation item registration and retrieval:
- Registration:
  - Controllers or services call registration methods to add menu entries
  - Entries include label, route name, icon, visibility rules, and ordering
- Retrieval:
  - UI components request the current menu structure
  - Filtering applies based on user roles and permissions
- Rendering:
  - Server passes menu data to Inertia pages
  - Client renders sidebar and top navigation dynamically

```mermaid
classDiagram
class MenuRegistry {
+registerItem(item) void
+getItems() array
+clear() void
-validateItem(item) bool
-applyFilters(items) array
}
class AppSidebar {
+renderMenu(menuItems) void
+handleNavigation(routeName) void
}
class NavMain {
+renderPrimaryLinks(items) void
+highlightActive(link) void
}
MenuRegistry <.. AppSidebar : "consumes"
MenuRegistry <.. NavMain : "consumes"
```

**Diagram sources**
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [resources/js/components/AppSidebar.vue](file://resources/js/components/AppSidebar.vue)
- [resources/js/components/NavMain.vue](file://resources/js/components/NavMain.vue)

**Section sources**
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [resources/js/components/AppSidebar.vue](file://resources/js/components/AppSidebar.vue)
- [resources/js/components/NavMain.vue](file://resources/js/components/NavMain.vue)
- [resources/js/types/navigation.ts](file://resources/js/types/navigation.ts)

### RESTful API Endpoints and Resource Controllers
- Endpoint design:
  - Use standard HTTP verbs (GET, POST, PUT/PATCH, DELETE)
  - Group API routes under /api with versioning if necessary
  - Return JSON responses with consistent error structures
- Resource controllers:
  - Implement index, show, store, update, destroy methods
  - Validate input using Form Requests
  - Serialize output with API Resources for consistency
- Route parameters:
  - Use explicit parameter names and constraints
  - Leverage route model binding where applicable

```mermaid
flowchart TD
Start(["API Request"]) --> Parse["Parse URL and Parameters"]
Parse --> Validate{"Validation Pass?"}
Validate --> |No| Error["Return Validation Errors"]
Validate --> |Yes| Controller["Invoke Resource Controller Method"]
Controller --> Business["Execute Business Logic"]
Business --> Serialize["Serialize Response"]
Serialize --> Respond["Send JSON Response"]
Error --> Respond
```

**Diagram sources**
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)

**Section sources**
- [modules/Banner/Routes/api.php](file://modules/Banner/Routes/api.php)
- [modules/Radio/Routes/api.php](file://modules/Radio/Routes/api.php)

### Inertia.js Integration and Client-Side Routing
- Server-side:
  - HandleInertiaRequests middleware injects shared data (e.g., auth, flash messages, navigation)
  - Controllers return Inertia responses instead of views
- Client-side:
  - Vue pages map to route names
  - useCurrentUrl composable keeps active state synchronized
  - Navigation components consume MenuRegistry data to render links

```mermaid
sequenceDiagram
participant User as "User"
participant Sidebar as "AppSidebar"
participant Router as "Inertia Router"
participant Server as "Laravel Server"
participant Page as "Vue Page"
User->>Sidebar : Click link
Sidebar->>Router : navigateTo(routeName)
Router->>Server : GET /route-name
Server->>Page : Render Inertia page with props
Page-->>User : Updated UI
```

**Diagram sources**
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [resources/js/app.ts](file://resources/js/app.ts)
- [resources/js/pages/Dashboard.vue](file://resources/js/pages/Dashboard.vue)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [resources/js/composables/useCurrentUrl.ts](file://resources/js/composables/useCurrentUrl.ts)

**Section sources**
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [config/inertia.php](file://config/inertia.php)
- [resources/js/app.ts](file://resources/js/app.ts)
- [resources/js/pages/Dashboard.vue](file://resources/js/pages/Dashboard.vue)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [resources/js/composables/useCurrentUrl.ts](file://resources/js/composables/useCurrentUrl.ts)

## Dependency Analysis
Route dependencies flow from service providers into the Laravel router, which dispatches to controllers. MenuRegistry depends on registration calls from controllers/services and is consumed by UI components. Inertia middleware sits between the router and controllers to prepare shared data.

```mermaid
graph LR
SP_Banner["BannerServiceProvider"] --> R_Banner["Banner Routes"]
SP_Radio["RadioServiceProvider"] --> R_Radio["Radio Routes"]
R_Banner --> C_Banner["Banner Controllers"]
R_Radio --> C_Radio["Radio Controllers"]
C_Banner --> MR["MenuRegistry"]
C_Radio --> MR
MR --> UI_Sidebar["AppSidebar"]
MR --> UI_Nav["NavMain"]
Router["Laravel Router"] --> MW_Inertia["HandleInertiaRequests"]
MW_Inertia --> C_Banner
MW_Inertia --> C_Radio
```

**Diagram sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

**Section sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

## Performance Considerations
- Route caching:
  - Cache compiled routes to reduce bootstrap time
  - Rebuild cache after adding or modifying routes
- Route file organization:
  - Split large route files into module-specific files to minimize parsing overhead
- Middleware efficiency:
  - Apply only necessary middleware per group
  - Avoid heavy operations inside middleware; defer to controllers or jobs
- API serialization:
  - Use API Resources to shape responses efficiently
  - Paginate large collections and avoid N+1 queries
- Inertia optimizations:
  - Share minimal data via middleware
  - Prefer lazy loading of heavy components on the client side

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and debugging steps:
- Route not found:
  - Verify route registration in service providers
  - Check route prefixes and middleware groups
  - Clear and rebuild route cache if modified
- Menu items missing:
  - Confirm registration calls in controllers/services
  - Inspect filtering rules applied by MenuRegistry
  - Validate client-side consumption in navigation components
- Inertia navigation problems:
  - Ensure HandleInertiaRequests is active and configured
  - Check that page props include required navigation data
  - Use browser dev tools to inspect network payloads

Practical checks:
- List all registered routes to confirm expected paths
- Dump menu items during development to validate structure
- Log Inertia request/response cycles to identify payload issues

**Section sources**
- [modules/Banner/Providers/BannerServiceProvider.php](file://modules/Banner/Providers/BannerServiceProvider.php)
- [modules/Radio/Providers/RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [app/Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

## Conclusion
By organizing routes per module and separating web and api concerns, the system achieves clarity and scalability. The MenuRegistry enables dynamic, role-aware navigation without tight coupling. Inertia integration ensures seamless SPA experiences aligned with server-side routes. Following the recommended patterns improves performance, maintainability, and developer productivity.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Best Practices Checklist
- Define routes in module-specific files under Routes/
- Register routes in module service providers with proper namespaces and prefixes
- Group routes by feature and apply shared middleware consistently
- Use MenuRegistry for centralized navigation data
- Return structured JSON for APIs and serialize with resources
- Cache routes in production and rebuild after changes
- Keep Inertia middleware lightweight and share only essential data

[No sources needed since this section provides general guidance]