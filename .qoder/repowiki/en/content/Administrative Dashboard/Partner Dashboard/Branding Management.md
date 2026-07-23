# Branding Management

<cite>
**Referenced Files in This Document**
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [ImageCropper.vue](file://resources/js/components/ImageCropper.vue)
- [AppLogo.vue](file://resources/js/components/AppLogo.vue)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Front BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [banners_table migration](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [banner.json (en)](file://resources/js/locales/en/banner.json)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)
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
This document explains the branding management system that enables partners to customize their station’s visual identity and promotional materials. It covers:
- Logo upload with multiple format support, automatic resizing, and optimization
- Color scheme configuration including primary/accent colors and theme customization
- Promotional banner creation and management with scheduling and A/B testing
- Practical examples for responsive logos, image optimization, and brand consistency
- File size limits, compression settings, and CDN integration for faster delivery

## Project Structure
The branding features span both backend modules and frontend pages:
- Partner-facing branding UI resides under resources/js/pages/partner
- Theme and color logic is implemented via controllers, services, and composables
- Image storage and proxy are handled by dedicated services and controllers
- Promotional banners are encapsulated in a module with models, controllers, routes, and admin UI

```mermaid
graph TB
subgraph "Partner UI"
PBr["Partner Branding Page<br/>Branding.vue"]
PMedia["Partner Media Page<br/>Media.vue"]
end
subgraph "Theme & Colors"
TSC["ThemeSettingsController.php"]
TSvc["ThemeService.php"]
UTheme["useTheme.ts"]
CPalette["colorPalette.ts"]
ThemesData["themes-data.ts"]
end
subgraph "Images & Logos"
RSImg["RadioStationImage.php"]
RStation["RadioStation.php"]
ASvc["ArtworkStorageService.php"]
Proxy["ArtworkProxyController.php"]
Cropper["ImageCropper.vue"]
AppLogo["AppLogo.vue"]
end
subgraph "Promotional Banners"
BModel["Banner.php"]
BLog["BannerClickLog.php"]
BAdmin["BannerController.php (Admin)"]
BFront["BannerController.php (Front)"]
BMig["banners_table migration"]
BBanners["Banners.vue"]
BAnalytics["Analytics.vue"]
BSettings["Settings.vue"]
end
PBr --> TSC
PBr --> TSvc
PBr --> UTheme
PBr --> CPalette
PBr --> ThemesData
PBr --> RSImg
PBr --> ASvc
PBr --> Proxy
PBr --> Cropper
PBr --> AppLogo
PMedia --> RSImg
PMedia --> ASvc
PMedia --> Proxy
BBanners --> BAdmin
BAnalytics --> BAdmin
BSettings --> BAdmin
BAdmin --> BModel
BAdmin --> BLog
BAdmin --> BMig
BFront --> BModel
```

**Diagram sources**
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ImageCropper.vue](file://resources/js/components/ImageCropper.vue)
- [AppLogo.vue](file://resources/js/components/AppLogo.vue)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Front BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [banners_table migration](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)

**Section sources**
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ImageCropper.vue](file://resources/js/components/ImageCropper.vue)
- [AppLogo.vue](file://resources/js/components/AppLogo.vue)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Front BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [banners_table migration](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)

## Core Components
- Partner Branding page: orchestrates logo uploads, color/theme selection, and preview rendering
- Media page: provides media asset management utilities used by branding flows
- Image cropper component: supports cropping and aspect ratio control before upload
- Theme controller and service: persist and apply theme settings and color schemes
- Artwork storage service: handles image processing, resizing, and optimization
- Artwork proxy controller: serves optimized images and integrates with CDN caching
- Banner module: models, persistence, analytics, and admin UI for promotional banners

Key responsibilities:
- Validate and optimize uploaded assets (PNG, SVG, JPG)
- Generate responsive variants and cache-friendly URLs
- Persist theme and color preferences per station
- Manage banner lifecycle, scheduling, and performance metrics

**Section sources**
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [Media.vue](file://resources/js/pages/partner/Media.vue)
- [ImageCropper.vue](file://resources/js/components/ImageCropper.vue)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Front BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)

## Architecture Overview
The branding system follows a layered architecture:
- Frontend pages and components collect user inputs and render previews
- Backend controllers validate requests and delegate to services
- Services orchestrate image processing, storage, and theme application
- Models and migrations define data structures for banners and images
- Proxies and CDNs deliver optimized assets efficiently

```mermaid
sequenceDiagram
participant Partner as "Partner UI"
participant Branding as "Branding.vue"
participant Controller as "ThemeSettingsController.php"
participant Service as "ThemeService.php"
participant Storage as "ArtworkStorageService.php"
participant Proxy as "ArtworkProxyController.php"
participant DB as "Models & Migrations"
Partner->>Branding : "Upload logo / select colors"
Branding->>Controller : "POST /branding/update"
Controller->>Service : "applyThemeAndAssets(data)"
Service->>Storage : "processImage(file)"
Storage-->>Service : "optimized paths"
Service->>DB : "persist theme + image refs"
DB-->>Service : "success"
Service-->>Controller : "result"
Controller-->>Branding : "updated state"
Partner->>Proxy : "GET /artwork/{id}?w=...&q=..."
Proxy-->>Partner : "optimized image"
```

**Diagram sources**
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Detailed Component Analysis

### Logo Upload and Optimization
- Supported formats: PNG, SVG, JPG
- Automatic resizing and optimization pipeline:
  - Client-side validation and optional cropping via ImageCropper
  - Server-side processing via ArtworkStorageService
  - Generation of multiple sizes and formats for responsive delivery
  - URL-based sizing through ArtworkProxyController for on-the-fly optimization
- Best practices:
  - Prefer SVG for vector logos when possible
  - Provide high-resolution PNG/JPG for raster needs
  - Use appropriate aspect ratios for different placements

```mermaid
flowchart TD
Start(["Upload Entry"]) --> Validate["Validate file type and size"]
Validate --> |Valid| Crop["Optional crop/scale"]
Validate --> |Invalid| Error["Return error"]
Crop --> Process["Server-side resize/optimize"]
Process --> Store["Persist to storage"]
Store --> Index["Index variants"]
Index --> Serve["Serve via proxy with params"]
Error --> End(["Exit"])
Serve --> End
```

**Diagram sources**
- [ImageCropper.vue](file://resources/js/components/ImageCropper.vue)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

**Section sources**
- [ImageCropper.vue](file://resources/js/components/ImageCropper.vue)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Color Scheme Configuration
- Primary and accent colors can be set per station
- Theme presets and custom palettes supported via themes-data and colorPalette utilities
- Real-time preview using useTheme composable
- Persistence through ThemeSettingsController and ThemeService

```mermaid
classDiagram
class ThemeSettingsController {
+update(request) Response
+preview() View
}
class ThemeService {
+applyColors(colors) void
+getPalette() array
}
class RadioStation {
+colors
+theme
}
class RadioStationImage {
+logo_url
+variants
}
class useTheme {
+setPrimary(color)
+setAccent(color)
+getComputedStyles()
}
ThemeSettingsController --> ThemeService : "delegates"
ThemeService --> RadioStation : "persists"
RadioStation --> RadioStationImage : "references"
useTheme --> ThemeService : "reads/writes"
```

**Diagram sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)

**Section sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)

### Promotional Banner Creation and Management
- Admin UI for creating, editing, and scheduling banners
- Analytics tracking via click logs
- Front-end serving controller for efficient delivery
- Data model includes scheduling fields and variant identifiers for A/B testing

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant BAdmin as "BannerController.php (Admin)"
participant Model as "Banner.php"
participant Log as "BannerClickLog.php"
participant Front as "Front BannerController.php"
participant Browser as "Visitor Browser"
Admin->>BAdmin : "Create/Update/Schedule"
BAdmin->>Model : "persist banner"
Model-->>BAdmin : "saved"
Browser->>Front : "GET /banner/{id}"
Front->>Model : "fetch active banner"
Front-->>Browser : "render banner"
Browser->>Front : "click -> track"
Front->>Log : "record click"
Log-->>Front : "logged"
```

**Diagram sources**
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [banners_table migration](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)

**Section sources**
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Front BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [banners_table migration](file://modules/Banner/Database/Migrations/2026_07_22_000001_create_banners_table.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)
- [Analytics.vue](file://resources/js/pages/banner/Analytics.vue)
- [Settings.vue](file://resources/js/pages/banner/Settings.vue)

### Practical Examples
- Creating responsive logos:
  - Upload an SVG or high-res PNG
  - Use the cropper to maintain aspect ratio
  - Reference via proxy with width parameters for different breakpoints
- Optimizing images for web delivery:
  - Choose appropriate quality and format
  - Leverage proxy parameters for on-demand resizing
  - Cache results at CDN edge nodes
- Maintaining brand consistency:
  - Define primary/accent colors in theme settings
  - Apply consistent typography and spacing across pages
  - Reuse palette utilities for uniform styling

[No sources needed since this section provides general guidance]

## Dependency Analysis
The branding system exhibits clear separation of concerns:
- UI components depend on controllers and services for actions
- Controllers rely on services for business logic
- Services coordinate storage and database operations
- Models represent persistent entities; migrations define schema
- Proxies provide efficient asset delivery

```mermaid
graph LR
BrandingVue["Branding.vue"] --> ThemeCtrl["ThemeSettingsController.php"]
BrandingVue --> Cropper["ImageCropper.vue"]
BrandingVue --> AppLogo["AppLogo.vue"]
ThemeCtrl --> ThemeSvc["ThemeService.php"]
ThemeSvc --> RStation["RadioStation.php"]
ThemeSvc --> RImg["RadioStationImage.php"]
BrandingVue --> Proxy["ArtworkProxyController.php"]
Proxy --> Storage["ArtworkStorageService.php"]
BannersVue["Banners.vue"] --> BAdmin["BannerController.php (Admin)"]
BAdmin --> BModel["Banner.php"]
BAdmin --> BLog["BannerClickLog.php"]
FrontBCtrl["Front BannerController.php"] --> BModel
```

**Diagram sources**
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [ImageCropper.vue](file://resources/js/components/ImageCropper.vue)
- [AppLogo.vue](file://resources/js/components/AppLogo.vue)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)

**Section sources**
- [Branding.vue](file://resources/js/pages/partner/Branding.vue)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Banner.php](file://modules/Banner/Models/Banner.php)
- [BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Front BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Banners.vue](file://resources/js/pages/banner/Banners.vue)

## Performance Considerations
- Image optimization:
  - Use server-side resizing and compression via ArtworkStorageService
  - Serve dynamic variants through ArtworkProxyController with width/quality parameters
- Caching and CDN:
  - Enable browser and CDN caching for static assets
  - Configure proxy responses with appropriate cache headers
- Responsive delivery:
  - Request appropriately sized images based on viewport
  - Prefer SVG where possible to reduce payload
- Scheduling and A/B testing:
  - Limit concurrent banner evaluations
  - Track clicks efficiently and aggregate analytics periodically

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Upload failures:
  - Verify file type and size constraints
  - Check storage permissions and disk space
- Missing or blurry images:
  - Ensure correct aspect ratio and resolution
  - Use proxy parameters to request optimal sizes
- Theme not applying:
  - Confirm theme settings persisted successfully
  - Clear caches if necessary
- Banner not showing:
  - Validate schedule dates and active status
  - Check front controller routing and access permissions
- Analytics gaps:
  - Ensure click tracking endpoints are reachable
  - Review logging and queue workers if applicable

**Section sources**
- [ArtworkStorageService.php](file://modules/Radio/Services/Artwork/ArtworkStorageService.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Front BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)

## Conclusion
The branding management system provides a robust foundation for partners to customize visual identity and promotions. With multi-format logo support, automated optimization, flexible color theming, and comprehensive banner management, it ensures consistent, performant brand experiences across platforms.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### API Workflows
- Update branding assets and theme:
  - POST to theme settings controller with validated payload
  - Receive updated state and asset URLs
- Serve optimized images:
  - GET artwork proxy with width and quality parameters
  - Benefit from caching layers and CDN distribution

**Section sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

### Localization and UI Strings
- Banner-related labels and messages are localized under banner.json for English and other locales

**Section sources**
- [banner.json (en)](file://resources/js/locales/en/banner.json)