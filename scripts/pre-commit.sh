#!/bin/sh

# Fail fast when the .claude skill mirror has drifted from the canonical .agents skills
if [ -f "$(dirname "$0")/check-skills-sync.sh" ]; then
    "$(dirname "$0")/check-skills-sync.sh" || {
        echo "Commit aborted: run scripts/check-skills-sync.sh guidance and re-stage."
        exit 1
    }
fi

# Format staged PHP files with Pint
STAGED_PHP=$(git diff --cached --name-only --diff-filter=d | grep '\.php$')
if [ -n "$STAGED_PHP" ]; then
    ./vendor/bin/pint --dirty > /dev/null 2>&1 || true
    echo "$STAGED_PHP" | xargs git add
fi

# Format staged frontend files with Prettier
STAGED_FRONTEND=$(git diff --cached --name-only --diff-filter=d | grep -E '\.(vue|ts|js|json|css|yml|yaml)$')
if [ -n "$STAGED_FRONTEND" ]; then
    echo "$STAGED_FRONTEND" | xargs npx prettier --write --ignore-unknown > /dev/null 2>&1 || true
    echo "$STAGED_FRONTEND" | xargs git add
fi

exit 0
