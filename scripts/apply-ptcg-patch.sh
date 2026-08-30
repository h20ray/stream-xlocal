#!/usr/bin/env bash
#
# Apply the PTCG daily-claim UI patch to the vendor package.
#
# The ptcg package (xlocal/ptcg-xlocal) lives in git-ignored vendor/ and is
# installed from a private GitHub repo. This repo overlays a small UI patch
# (scripts/vendor/ptcg-claim-daily.patch) onto the package's PackOpenerSection
# so the daily-claim button + countdown appear without forking the package.
#
# The script is idempotent: running it repeatedly is a no-op once the patch is
# already applied. It is wired into `composer post-autoload-dump` (runs on a
# normal `composer install`) and invoked explicitly by CI jobs that use
# `composer install --no-scripts`.

set -euo pipefail

PATCH_FILE="scripts/vendor/ptcg-claim-daily.patch"
TARGET="vendor/xlocal/ptcg-xlocal/resources/js/components/ptcg/PackOpenerSection.vue"

cd "$(dirname "$0")/.." # repo root

if [[ ! -f "$PATCH_FILE" ]]; then
    echo "apply-ptcg-patch: missing $PATCH_FILE — nothing to apply" >&2
    exit 0
fi

if [[ ! -f "$TARGET" ]]; then
    echo "apply-ptcg-patch: $TARGET not found (package not installed) — skipping" >&2
    exit 0
fi

# Already applied? The patch adds the daily-claim block; its absence means the
# patch still needs to be applied.
if grep -q "ptcg.claim_daily" "$TARGET"; then
    echo "apply-ptcg-patch: already applied — nothing to do"
    exit 0
fi

# Apply via git apply so a stale package version fails loudly instead of
# silently corrupting the file. `-p1` strips the leading `a/` `b/` from the
# diff header; `--directory` places `resources/...` under the package folder.
git apply --check -p1 --directory=vendor/xlocal/ptcg-xlocal "$PATCH_FILE"
git apply -p1 --directory=vendor/xlocal/ptcg-xlocal "$PATCH_FILE"

echo "apply-ptcg-patch: applied $PATCH_FILE"
