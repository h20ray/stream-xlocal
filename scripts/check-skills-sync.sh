#!/bin/sh

# Verify .agents/skills (canonical) and .claude/skills (mirror) are in sync.
# README.md files are per-tree and excluded. Exits 1 on drift with instructions.

canonical=".agents/skills"
mirror=".claude/skills"

if [ ! -d "$canonical" ] || [ ! -d "$mirror" ]; then
    echo "skills-sync: missing $canonical or $mirror" >&2
    exit 1
fi

drift=0

# Every canonical file must exist, byte-identical, in the mirror
for f in $(cd "$canonical" && find . -type f | sed 's|^\./||'); do
    [ "$f" = "README.md" ] && continue
    if ! cmp -s "$canonical/$f" "$mirror/$f"; then
        echo "skills-sync: mirror differs from canonical: $mirror/$f" >&2
        drift=1
    fi
done

# Mirror must not contain files absent from canonical
for f in $(cd "$mirror" && find . -type f | sed 's|^\./||'); do
    [ "$f" = "README.md" ] && continue
    if [ ! -f "$canonical/$f" ]; then
        echo "skills-sync: mirror has file missing from canonical: $mirror/$f" >&2
        drift=1
    fi
done

if [ "$drift" -ne 0 ]; then
    echo "skills-sync: re-sync with: for d in .agents/skills/*/; do name=\$(basename \"\$d\"); cp -r \"\$d.\" \".claude/skills/\$name/\"; done" >&2
    exit 1
fi

echo "skills-sync: OK"
exit 0
