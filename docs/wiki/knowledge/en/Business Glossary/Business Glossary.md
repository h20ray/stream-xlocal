---
kind: business_term
name: Business Glossary
category: business_term
scope:
    - '**'
---

### Station Provider
- Definition：The underlying streaming server technology (AzuraCast, Icecast, Shoutcast, or Manual) that powers a radio station. Each provider has different capabilities for metadata, health checks, and listener tracking.
- Aliases：provider、streaming_provider

### Station Identifier
- Definition：The unique identifier used by a streaming provider to reference a specific station within their system (e.g., AzuraCast shortcode, Shoutcast server ID).
- Aliases：station_id、identifier

### Mount Name
- Definition：The specific stream endpoint path on a streaming server (e.g., /live.mp3, /stream). Different mounts may have different codecs and bitrates.
- Aliases：mount、stream_mount

### Health Status
- Definition：A computed score (0-100) indicating station availability based on API reachability and stream endpoint responsiveness. States: healthy (>75), warning (50-75), offline (<50).
- Aliases：health_score、status_score

### Metadata Cache
- Definition：Cached song information (title, artist, album, artwork) stored locally to reduce external API calls and provide historical track data.
- Aliases：metadata_cache、song_cache

### Promotion Type
- Definition：Station visibility enhancement types: premium (paid featured placement), featured (editorial selection), verified (authenticity badge). Stations can have multiple active promotions simultaneously.
- Aliases：promotion、featured_type

### Route Alias
- Definition：Custom URL slugs that map to radio stations, allowing human-friendly URLs like /radio/jazz-fm instead of numeric IDs.
- Aliases：custom_slug、route_slug

### Station Manager
- Definition：User role granting administrative access to a specific station without full site administration privileges. Distinct from owner (creator) and super admin roles.
- Aliases：station_admin、manager_role

### Artwork Resolution Pipeline
- Definition：Multi-stage process for finding album artwork: primary iTunes search → artist lookup fallback → Last.fm → Spotify → local cache. Each stage uses scoring algorithms to match artist/track combinations.
- Aliases：artwork_pipeline、image_resolution

### Lyrics Provider Chain
- Definition：Ordered sequence of lyrics sources (Genius → Musixmatch → ChartLyrics) attempted when fetching song lyrics, with each provider requiring separate API keys.
- Aliases：lyrics_chain、lyrics_providers
