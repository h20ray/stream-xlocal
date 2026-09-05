# Claude Code Skills (mirror)

This directory is a **verbatim mirror** of the canonical skills in `.agents/skills/`. Do not edit copies here — edit `.agents/skills/` and re-sync:

```bash
for d in .agents/skills/*/; do name=$(basename "$d"); cp -r "$d." ".claude/skills/$name/"; done
```

Project-local slash commands remain in `.claude/commands/` (they are Claude-specific and not mirrored).
