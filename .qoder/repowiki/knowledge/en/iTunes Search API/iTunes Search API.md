---
kind: external_dependency
name: iTunes Search API
slug: itunes-search-api
category: external_dependency
category_hints:
    - vendor_identity
scope:
    - '**'
---

Apple's public iTunes Search API used for album artwork resolution. Searches for tracks by artist/title combinations, falls back to artist entity lookup, and caches results for 30 days. Returns 600x600 artwork URLs from Apple's CDN.