# Discovery & Navigation

<cite>
**Referenced Files in This Document**
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [Home.vue](file://resources/js/pages/front/Home.vue)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [web.php](file://routes/web.php)
- [inertia.php](file://config/inertia.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [Cache.php](file://config/cache.php)
- [station.ts](file://resources/js/types/radio.ts)
- [navigation.ts](file://resources/js/types/navigation.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [App.blade.php](file://resources/views/app.blade.php)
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
This document explains the station discovery and navigation system, focusing on how users browse stations by category, search with fuzzy matching and autocomplete, and navigate seamlessly via Inertia.js. It also covers station detail pages, social media integration, related recommendations, SEO best practices, caching strategies, and extensibility patterns for custom filters and external data sources.

## Project Structure
The discovery and navigation features span both frontend (Vue + Inertia) and backend (Laravel modules). Key areas include:
- Frontend pages for discovery and home views
- Inertia middleware and configuration for SPA-like routing
- Backend controllers and services for discovery, search, and station details
- Configuration files for Inertia and caching
- Type definitions for consistent data contracts between frontend and backend

```mermaid
graph TB
subgraph "Frontend"
A["Discover.vue"]
B["Home.vue"]
C["FrontLayout.vue"]
D["Types: radio.ts, navigation.ts"]
end
subgraph "Backend"
E["Routes: front.php, web.php"]
F["Controllers: RadioController.php, StationController.php"]
G["Admin: StationDiscoveryController.php"]
H["Services: DiscoveryService.php"]
I["Actions: DiscoverStationAction.php"]
end
subgraph "Config"
J["inertia.php"]
K["cache.php"]
L["radio.php"]
end
A --> E
B --> E
C --> A
C --> B
E --> F
E --> G
F --> H
H --> I
A -.-> D
F -.-> J
F -.-> K
F -.-> L
```

**Diagram sources**
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [Home.vue](file://resources/js/pages/front/Home.vue)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [front.php](file://modules/Radio/Routes/front.php)
- [web.php](file://routes/web.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [inertia.php](file://config/inertia.php)
- [cache.php](file://config/cache.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [Home.vue](file://resources/js/pages/front/Home.vue)
- [front.php](file://modules/Radio/Routes/front.php)
- [web.php](file://routes/web.php)
- [inertia.php](file://config/inertia.php)
- [cache.php](file://config/cache.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- Station browsing interface: Category filtering, search input with debounce, responsive grid layout for station cards, and pagination or infinite scroll as needed.
- Station detail page: Displays comprehensive metadata, social links, artwork, and related station recommendations.
- Search algorithm: Implements fuzzy matching, autocomplete suggestions, and result ranking based on relevance signals.
- URL routing: Uses Inertia.js to navigate between pages without full reloads, preserving state and improving UX.
- Extensibility: Hooks for custom discovery filters and external API integrations for enriched station data.
- SEO: Meta tags, structured data, and sitemap generation for discoverability.
- Caching: Server-side and client-side caching strategies to reduce latency and server load.

**Section sources**
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [inertia.php](file://config/inertia.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [cache.php](file://config/cache.php)

## Architecture Overview
The discovery flow is a hybrid SPA driven by Inertia. The frontend triggers requests that are handled by Laravel controllers, which delegate to services and actions. Responses are returned as JSON payloads that Inertia renders into Vue components without full page reloads.

```mermaid
sequenceDiagram
participant U as "User"
participant FE as "Discover.vue"
participant RT as "Routes (front.php)"
participant CT as "RadioController.php"
participant SV as "DiscoveryService.php"
participant AC as "DiscoverStationAction.php"
participant DB as "Database"
participant CA as "Cache"
U->>FE : "Type query / select category"
FE->>RT : "GET /discover?query=...&category=..."
RT->>CT : "Dispatch request"
CT->>SV : "search(query, filters)"
SV->>AC : "execute discovery logic"
AC->>DB : "Query stations, categories, metadata"
DB-->>AC : "Results"
AC->>CA : "Cache results if applicable"
CA-->>AC : "OK"
AC-->>SV : "DiscoveryResult"
SV-->>CT : "Enriched payload"
CT-->>FE : "JSON response"
FE-->>U : "Render grid, suggestions, rankings"
```

**Diagram sources**
- [front.php](file://modules/Radio/Routes/front.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)

## Detailed Component Analysis

### Station Browsing Interface (Category Filtering, Search, Responsive Grid)
- Category filtering: Users can filter stations by genre/category; the UI sends query parameters to the backend, which applies SQL filters and returns paginated results.
- Search functionality: Debounced input triggers an API call; backend supports fuzzy matching across station name, description, and tags. Autocomplete suggestions are provided for quick navigation.
- Responsive grid: Cards adapt to screen sizes using CSS grid/flex utilities; lazy loading images improve performance.

Implementation highlights:
- Frontend state management for query, category, and pagination.
- Debounce pattern to limit excessive requests.
- Error handling for network failures and empty results.

**Section sources**
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [front.php](file://modules/Radio/Routes/front.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)

### Station Detail Pages (Metadata, Social Media, Related Recommendations)
- Comprehensive display: Station name, logo, stream URL, description, city, categories, and live status.
- Social media integration: Links to official profiles; optional Open Graph/Twitter Card meta for sharing.
- Related recommendations: Algorithm suggests similar stations based on category, location, or listener behavior.

Data flow:
- Request station detail by ID.
- Controller fetches model and enriches with metadata and related stations.
- Response includes social links and recommendation list.

**Section sources**
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [front.php](file://modules/Radio/Routes/front.php)

### Search Algorithm (Fuzzy Matching, Autocomplete, Ranking)
- Fuzzy matching: Leverages database functions or libraries to match partial queries against station fields.
- Autocomplete: Returns top N suggestions based on prefix matches and popularity.
- Ranking: Scores results by exact match, category relevance, listener count, and recency.

Algorithm flow:
```mermaid
flowchart TD
Start(["Search Input"]) --> Normalize["Normalize Query<br/>Lowercase, trim, remove stop words"]
Normalize --> BuildQuery["Build Query Filters<br/>Name, Description, Tags, Category"]
BuildQuery --> FuzzyMatch["Fuzzy Match Against Fields"]
FuzzyMatch --> Score["Score Results<br/>Exact > Prefix > Partial"]
Score --> Rank["Rank by Popularity & Recency"]
Rank --> CacheCheck{"Cache Hit?"}
CacheCheck --> |Yes| ReturnCached["Return Cached Results"]
CacheCheck --> |No| FetchDB["Fetch From Database"]
FetchDB --> UpdateCache["Update Cache"]
UpdateCache --> ReturnResults["Return Ranked Results"]
ReturnCached --> End(["End"])
ReturnResults --> End
```

**Diagram sources**
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [cache.php](file://config/cache.php)

**Section sources**
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [cache.php](file://config/cache.php)

### URL Routing System (Inertia.js Seamless Navigation)
- Routes are defined in module routes and global web routes.
- Inertia middleware handles request/response transformation, enabling SPA-like navigation.
- Client-side navigation preserves application state and avoids full page reloads.

Key points:
- Use Inertia’s link component for smooth transitions.
- Configure inertia.php for SSR, versioning, and error handling.
- Handle 404/500 gracefully with Inertia error responses.

**Section sources**
- [front.php](file://modules/Radio/Routes/front.php)
- [web.php](file://routes/web.php)
- [inertia.php](file://config/inertia.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

### Practical Examples: Custom Discovery Filters and External APIs
- Custom filters: Extend the service layer to accept additional query parameters (e.g., language, bitrate, country). Implement validation and apply filters in the database query.
- External APIs: Integrate third-party services for metadata enrichment (e.g., last.fm for artist info, Spotify for track context). Use HTTP clients with retries and timeouts; cache responses to avoid rate limits.

Steps:
- Add new filter parameters to the request DTO.
- Update the controller to pass filters to the service.
- Implement the filter logic in the service/action.
- For external APIs, create a provider class with retry/backoff and caching.

**Section sources**
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### SEO Optimization (Meta Tags, Structured Data, Sitemap)
- Meta tags: Set title, description, canonical URLs, and Open Graph/Twitter Card properties per station page.
- Structured data: Include JSON-LD for RadioStation schema where applicable.
- Sitemap: Generate dynamic sitemaps listing all public station pages; update regularly.

Recommendations:
- Ensure unique meta per route.
- Validate structured data with Google Rich Results Test.
- Submit sitemap to search engines.

**Section sources**
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [App.blade.php](file://resources/views/app.blade.php)

### Caching Strategies (Improved Loading Times, Reduced Server Load)
- Server-side caching: Cache search results and station metadata with appropriate TTLs.
- Client-side caching: Use browser cache headers and service worker for static assets.
- Cache invalidation: Invalidate when station data changes; use tags or keys for granular control.

Best practices:
- Cache at multiple layers (HTTP, app, database).
- Monitor cache hit rates and adjust TTLs.
- Use Redis or file stores depending on deployment.

**Section sources**
- [cache.php](file://config/cache.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)

## Dependency Analysis
The discovery system depends on clear separation between controllers, services, and actions, with configuration and caching providing cross-cutting concerns.

```mermaid
classDiagram
class RadioController {
+discover(request)
+detail(id)
}
class StationController {
+show(id)
+recommendations(id)
}
class DiscoveryService {
+search(query, filters)
+autocomplete(prefix)
+rank(results)
}
class DiscoverStationAction {
+execute(params)
}
class CacheManager {
+get(key)
+put(key, value, ttl)
+forget(key)
}
class Config {
+inertia()
+cache()
+radio()
}
RadioController --> DiscoveryService : "uses"
StationController --> DiscoveryService : "uses"
DiscoveryService --> DiscoverStationAction : "delegates"
DiscoveryService --> CacheManager : "reads/writes"
RadioController --> Config : "reads"
StationController --> Config : "reads"
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [cache.php](file://config/cache.php)
- [inertia.php](file://config/inertia.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [cache.php](file://config/cache.php)
- [inertia.php](file://config/inertia.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Performance Considerations
- Debounce search inputs to reduce network calls.
- Paginate large result sets; consider virtual scrolling for very large grids.
- Optimize images with lazy loading and proper sizing.
- Use database indexes on frequently filtered columns (name, category, city).
- Enable query caching for repeated searches with identical parameters.
- Profile slow endpoints and add timeouts/retries for external APIs.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Empty search results: Verify query normalization and fuzzy matching settings; check database indexes.
- Slow autocomplete: Increase cache TTL; ensure prefix queries are indexed.
- Inertia navigation errors: Inspect middleware configuration and error responses; validate route names and payloads.
- Cache misses: Confirm cache driver configuration and key uniqueness; monitor eviction policies.

**Section sources**
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [cache.php](file://config/cache.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)

## Conclusion
The station discovery and navigation system combines a responsive frontend with robust backend services to deliver fast, intuitive browsing and search experiences. By leveraging Inertia.js for seamless navigation, implementing efficient search algorithms, optimizing SEO, and applying caching strategies, the platform ensures high performance and excellent user experience. Extensibility points allow for custom filters and external integrations, while structured troubleshooting guides help maintain reliability.

[No sources needed since this section summarizes without analyzing specific files]