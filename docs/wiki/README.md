# Wiki

In-repo documentation for Stream XLocal, maintained under version control alongside the code. Start from [Home.md](Home.md).

## Layout

```
docs/wiki/
├── Home.md              ← entry point / index
├── en/content/          ← documentation pages grouped by area
└── knowledge/en/        ← static external reference (streaming servers, lyrics APIs, frameworks)
```

## Conventions

- Every page opens with a `<cite>` block linking the source files it documents (`file://` links resolve from the repo root).
- The code is authoritative: when a page and the code disagree, fix the page.
- Keep pages factual — document what the code does, not what it could do. Do not reintroduce `[No sources needed since ...]` boilerplate or any generator branding; this wiki is maintained by hand (or by agents following these conventions).
