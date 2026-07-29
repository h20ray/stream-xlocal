# Artist & Track Matching Algorithms

<cite>
**Referenced Files in This Document**
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)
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
This document explains the artist and track matching algorithms used to identify and normalize metadata across different sources. It focuses on:
- Fuzzy artist name matching via the ArtistMatcher class
- Accurate song identification using title matching, duration comparison, and contextual analysis via the TrackMatcher algorithm
- Text normalization techniques provided by the TextNormalizer utility

It also provides practical guidance for configuring thresholds, implementing custom rules, handling edge cases (featured artists, remixes), optimizing performance, tuning accuracy, preventing false positives, and debugging issues.

## Project Structure
The matching logic is implemented under the Radio module’s Artwork services:
- ArtistMatcher: fuzzy matching of artist names
- TrackMatcher: multi-criteria song identification
- TextNormalizer: text cleaning and standardization utilities

```mermaid
graph TB
subgraph "Radio Module - Artwork Services"
AM["ArtistMatcher"]
TM["TrackMatcher"]
TN["TextNormalizer"]
end
AM --> TN
TM --> TN
```

[No sources needed since this diagram shows conceptual structure]

## Core Components
- ArtistMatcher: Performs fuzzy matching between candidate artist names from different sources. It normalizes inputs, applies similarity scoring, and returns ranked matches with confidence scores.
- TrackMatcher: Identifies tracks by combining normalized title matching, duration tolerance checks, and contextual signals such as featured artists or version tags. It produces a match decision with an overall score and contributing factors.
- TextNormalizer: Provides reusable text processing steps including lowercasing, punctuation removal, whitespace normalization, stopword filtering, and optional stemming/phonetic hints.

Key responsibilities:
- Normalize raw strings consistently before any comparison
- Compute robust similarity metrics resilient to common variations
- Combine multiple signals into a single, interpretable score
- Expose configuration points for thresholds and weights

**Section sources**
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)

## Architecture Overview
The matching pipeline integrates normalization and scoring:
- Input data (artist names, titles, durations) are normalized first
- ArtistMatcher computes similarity between normalized artist strings
- TrackMatcher composes title similarity, duration proximity, and context to decide a match
- Scores are returned with diagnostics for transparency and debugging

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant TN as "TextNormalizer"
participant AM as "ArtistMatcher"
participant TM as "TrackMatcher"
Caller->>TN : "normalize(text)"
TN-->>Caller : "normalized_text"
Caller->>AM : "match(candidate, target, options)"
AM->>TN : "normalize both sides"
AM-->>Caller : "{score, details}"
Caller->>TM : "identify(titleA, titleB, durA, durB, ctx)"
TM->>TN : "normalize titles"
TM->>AM : "optional artist/context matching"
TM-->>Caller : "{decision, score, breakdown}"
```

[No sources needed since this diagram shows conceptual workflow]

## Detailed Component Analysis

### TextNormalizer
Purpose:
- Standardize text to reduce noise and improve matching reliability
- Provide consistent preprocessing for both artist and track matching

Typical operations:
- Lowercase conversion
- Punctuation and symbol stripping
- Whitespace collapsing and trimming
- Removal of common filler words or brackets
- Optional phonetic encoding or stemming where applicable

Usage patterns:
- Preprocess all inputs before calling matching functions
- Reuse normalization results to avoid redundant work
- Keep normalization deterministic and idempotent

Configuration tips:
- Enable/disable specific transformations based on source quality
- Maintain a curated list of stopwords and bracketed tokens to remove
- Avoid aggressive stemming that may alter meaningful distinctions

Edge case handling:
- Preserve essential separators when they carry meaning (e.g., “feat.” vs “featuring”)
- Handle non-Latin scripts carefully; consider transliteration if needed
- Ensure Unicode normalization to prevent invisible differences

**Section sources**
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)

### ArtistMatcher
Purpose:
- Match artist names across sources despite spelling differences, ordering changes, and formatting inconsistencies

Core approach:
- Normalize both candidate and target names using TextNormalizer
- Apply one or more similarity measures (e.g., token-based overlap, edit distance, phonetic hashing)
- Aggregate scores into a final confidence value
- Return ranking information and per-signal breakdowns

Scoring considerations:
- Weight exact token matches higher than partial overlaps
- Penalize missing or extra tokens proportionally
- Account for order-insensitive comparisons when appropriate
- Consider phonetic similarity for known mispellings

Thresholding:
- Use a minimum confidence threshold to accept a match
- Allow soft matches for UI suggestions while keeping hard matches strict

Common scenarios:
- “Eminem” vs “Emim”
- “Daft Punk” vs “Punk Daft”
- “DJ Khaled” vs “Dj Khaled”

Customization:
- Add domain-specific synonyms or aliases
- Introduce custom similarity functions for niche naming conventions
- Adjust weights per source reliability

**Section sources**
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)

### TrackMatcher
Purpose:
- Identify whether two records refer to the same song using title matching, duration comparison, and contextual signals

Algorithm outline:
- Normalize titles via TextNormalizer
- Compute title similarity using token-level overlap and edit distance
- Compare durations within a configurable tolerance window
- Incorporate context such as featured artists, version tags (Remix, Edit, Live), and explicit indicators
- Combine signals into a composite score and make a decision

Decision logic:
- High title similarity plus close duration yields strong positive signal
- Significant duration mismatch reduces confidence even with similar titles
- Contextual cues can boost or penalize matches (e.g., “(Original Mix)” vs “(Radio Edit)”)

Handling edge cases:
- Featured artists: compare primary artist sets and treat features as secondary signals
- Remixes and edits: detect version suffixes/prefixes and adjust expectations
- Instrumentals and acapellas: use explicit markers to avoid false positives
- Multi-artist titles: split and compare sets rather than whole-string equality

Tuning guidance:
- Title similarity weight vs duration proximity weight
- Duration tolerance window (absolute seconds or percentage)
- Minimum composite score for acceptance
- Penalty/bonus rules for known variants

**Section sources**
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)

#### Sequence Diagram: Track Identification Flow
```mermaid
sequenceDiagram
participant Client as "Client"
participant TM as "TrackMatcher"
participant TN as "TextNormalizer"
participant AM as "ArtistMatcher"
Client->>TM : "identify(titleA, titleB, durA, durB, ctx)"
TM->>TN : "normalize(titleA), normalize(titleB)"
TN-->>TM : "normTitleA, normTitleB"
TM->>TM : "compute title similarity"
TM->>TM : "compare durations within tolerance"
TM->>AM : "optional artist/context match"
AM-->>TM : "artist_score"
TM->>TM : "aggregate scores"
TM-->>Client : "{decision, score, breakdown}"
```

[No sources needed since this diagram shows conceptual workflow]

## Dependency Analysis
- TextNormalizer is a foundational dependency used by both ArtistMatcher and TrackMatcher
- ArtistMatcher depends only on normalization utilities and its own similarity logic
- TrackMatcher orchestrates multiple signals and may delegate artist matching to ArtistMatcher

```mermaid
classDiagram
class TextNormalizer {
+normalize(text) string
+removePunctuation(text) string
+collapseWhitespace(text) string
+filterStopwords(text) string
}
class ArtistMatcher {
-normalizer TextNormalizer
+match(candidate, target, options) Result
-tokenize(text) array
-similarity(a, b) float
}
class TrackMatcher {
-normalizer TextNormalizer
-artistMatcher ArtistMatcher
+identify(titleA, titleB, durA, durB, ctx) Result
-titleSimilarity(a, b) float
-durationProximity(durA, durB) float
-contextScore(ctx) float
}
ArtistMatcher --> TextNormalizer : "uses"
TrackMatcher --> TextNormalizer : "uses"
TrackMatcher --> ArtistMatcher : "optional"
```

**Diagram sources**
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)

**Section sources**
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)

## Performance Considerations
- Cache normalized forms to avoid repeated computation
- Short-circuit early when similarity is clearly below threshold
- Prefer token-based comparisons over full-string edit distance when possible
- Limit search space by pre-filtering candidates (e.g., by initial letters or length)
- Batch normalization calls when processing large datasets
- Tune tolerance windows to balance recall and precision

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and remedies:
- False positives due to overly broad title similarity: tighten title weight and increase minimum score
- Missed matches because of strict duration tolerance: widen tolerance or allow percentage-based checks
- Confusion from remixes/edits: add explicit variant detection and apply penalties unless explicitly allowed
- Inconsistent artist names: expand synonym lists and refine normalization rules
- Poor performance: enable caching, reduce unnecessary computations, and filter candidates earlier

Debugging strategies:
- Log intermediate normalized strings and per-signal scores
- Inspect breakdown fields returned by matchers to understand contributions
- Validate normalization outputs against known good examples
- Run regression tests with curated edge cases (features, remixes, instrumentals)

**Section sources**
- [ArtistMatcher.php](file://modules/Radio/Services/Artwork/ArtistMatcher.php)
- [TrackMatcher.php](file://modules/Radio/Services/Artwork/TrackMatcher.php)
- [TextNormalizer.php](file://modules/Radio/Services/Artwork/TextNormalizer.php)

## Conclusion
The matching system combines robust text normalization with flexible scoring to handle real-world metadata variability. By tuning thresholds, weights, and normalization rules, you can achieve high accuracy while minimizing false positives. The modular design allows easy extension with custom similarity functions and context-aware heuristics.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Configuration Examples
- Configure minimum confidence thresholds for artist matches
- Set duration tolerance windows for track identification
- Adjust weights for title similarity, duration proximity, and context signals
- Enable or disable specific normalization steps based on source characteristics

[No sources needed since this section provides general guidance]

### Custom Matching Rules
- Add domain-specific synonyms and aliases for artists
- Implement custom variant detectors for remixes, live versions, and edits
- Introduce language-specific normalization rules
- Extend similarity functions with phonetic encodings or embeddings

[No sources needed since this section provides general guidance]

### Edge Cases Reference
- Featured artists: compare primary artists strictly and treat features as secondary signals
- Remixes and edits: detect version markers and adjust scoring accordingly
- Instrumentals/acapellas: rely on explicit markers to avoid incorrect matches
- Non-Latin scripts: ensure proper Unicode normalization and consider transliteration

[No sources needed since this section provides general guidance]