#!/usr/bin/env bash
#
# Apply PTCG patches onto the vendor package.
#
# The ptcg package (xlocal/ptcg-xlocal) lives in git-ignored vendor/ and is
# installed from a private GitHub repo. This repo overlays small patches onto
# the package so its behavior can be fixed/extended without forking it:
#   - scripts/vendor/ptcg-lazy-load.patch    : eager-load packs.expansion so
#     PackController@index does not lazy-load under Model::shouldBeStrict()
#   - scripts/vendor/ptcg-layout-fix.patch   : pack-art sizing fix in
#     BoosterPack.vue
#   - scripts/vendor/ptcg-claim-url.patch    : post the daily claim to the
#     prefixed route (ptcgRoutes.claimDaily()) instead of a hardcoded
#     /currency/claim-daily that does not exist
#   - scripts/vendor/ptcg-claim-guard.patch  : gate the optimistic coin bump on
#     a successful claim (claimSucceeded) so a failed claim doesn't credit coins
#   - scripts/vendor/ptcg-claim-award.patch  : bump the optimistic balance by the
#     server-reported coins_awarded instead of a hardcoded 500
#
# Note: ptcg-claim-daily.patch was removed — the upstream package now ships the
# daily-claim button + countdown itself, so this repo no longer overlays it.
#
# The script is idempotent: each patch is skipped once its marker is already
# present. It is wired into `composer post-autoload-dump` (runs on a normal
# `composer install`) and invoked explicitly by CI jobs that use
# `composer install --no-scripts`.

set -euo pipefail

cd "$(dirname "$0")/.." # repo root

# Apply a single patch (repo-root-relative header paths, package-relative
# under vendor/xlocal/ptcg-xlocal) idempotently. `--directory` places the
# patch's `src/...`/`resources/...` paths under the package folder; `-p1`
# strips the leading `a/` `b/` from the diff header.
apply_patch() {
    local patch_file="$1"
    local target="$2"
    local marker="$3"

    if [[ ! -f "$patch_file" ]]; then
        echo "apply-ptcg-patch: missing $patch_file — skipping" >&2
        return 0
    fi

    if [[ ! -f "$target" ]]; then
        echo "apply-ptcg-patch: $target not found (package not installed) — skipping" >&2
        return 0
    fi

    # Fixed-string match so the marker can't be a false substring hit.
    if grep -qF "$marker" "$target"; then
        echo "apply-ptcg-patch: $patch_file already applied — nothing to do"
        return 0
    fi

    # Apply via git apply so a stale package version fails loudly instead of
    # silently corrupting the file.
    if ! git apply --check -p1 --directory=vendor/xlocal/ptcg-xlocal "$patch_file"; then
        echo "apply-ptcg-patch: $patch_file does not apply cleanly — package version out of sync?" >&2
        return 1
    fi
    git apply -p1 --directory=vendor/xlocal/ptcg-xlocal "$patch_file"

    echo "apply-ptcg-patch: applied $patch_file"
}

apply_patch \
    "scripts/vendor/ptcg-layout-fix.patch" \
    "vendor/xlocal/ptcg-xlocal/resources/js/components/pokemon/BoosterPack.vue" \
    "max-h-[310px]"

apply_patch \
    "scripts/vendor/ptcg-lazy-load.patch" \
    "vendor/xlocal/ptcg-xlocal/src/Http/Controllers/PackController.php" \
    "packs.expansion"

apply_patch \
    "scripts/vendor/ptcg-claim-url.patch" \
    "vendor/xlocal/ptcg-xlocal/resources/js/composables/useClaimDailyCoins.ts" \
    "ptcgRoutes.claimDaily()"

apply_patch \
    "scripts/vendor/ptcg-claim-guard.patch" \
    "vendor/xlocal/ptcg-xlocal/resources/js/composables/useClaimDailyCoins.ts" \
    "claimSucceeded"

apply_patch \
    "scripts/vendor/ptcg-claim-award.patch" \
    "vendor/xlocal/ptcg-xlocal/resources/js/composables/useClaimDailyCoins.ts" \
    "lastClaimAward"
