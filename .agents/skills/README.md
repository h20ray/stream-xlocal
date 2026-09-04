# Agent Skills (canonical)

This directory is the **canonical** skill source for this repository. Every skill here is mirrored verbatim into `.claude/skills/` for Claude Code compatibility.

**Edit skills HERE first**, then re-sync the mirror:

```bash
for d in .agents/skills/*/; do name=$(basename "$d"); cp -r "$d." ".claude/skills/$name/"; done
```

(Do NOT use `cp -r "$d" ".claude/skills/$name"` when the target already exists — it nests a duplicate subfolder.)

If a copy drifts, the canonical version in this directory wins. The former `.kiro/` mirror was removed in September 2026 for this reason.
