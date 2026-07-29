---
kind: dependency_management
name: Composer + npm Lockfiles with Dependabot Automation
category: dependency_management
scope:
    - '**'
source_files:
    - composer.json
    - composer.lock
    - package.json
    - package-lock.json
    - .github/dependabot.yml
    - .npmrc
    - pnpm-workspace.yaml
---

This repository manages dependencies across two ecosystems — PHP (Composer) and Node.js (npm) — using lockfiles for deterministic builds and GitHub Dependabot for automated update PRs.

**PHP side (Composer)**
- `composer.json` declares runtime (`require`) and development (`require-dev`) dependencies, including Laravel 13, Inertia, Fortify, Wayfinder, Chisel, Pint, Pail, Sail, Larastan, PHPUnit, etc.
- `composer.lock` is committed to the repo, pinning every transitive dependency to exact versions and source hashes so CI and local installs are reproducible.
- Autoloading is configured via PSR-4 for both application code (`App\`, `Database\Factories\`, `Database\Seeders\`) and the multi-module layout under `modules/` (`Modules\`).
- Composer scripts orchestrate setup (`setup`, `dev`), linting (`lint`, `lint:check`), type checking (`types:check` -> phpstan), testing (`test`), and post-install hooks that publish assets and run `laravel boost:update`.
- No private Packagist registry or vendoring strategy is configured; packages are resolved from Packagist with `preferred-install: dist` and `sort-packages: true`.

**Node.js side (npm)**
- `package.json` defines a single-root project (the workspace root itself) with `type: module`, listing production deps (Vue 3, Inertia, Tailwind v4, Reka UI, VueUse, CropperJS, etc.) and dev deps (Vite, ESLint, Prettier, TypeScript, vue-tsc).
- `package-lock.json` is committed, locking the entire tree to exact versions and integrity hashes.
- `.npmrc` sets `ignore-scripts=true` globally, preventing native build scripts from running during install.
- `pnpm-workspace.yaml` exists but only hoists `@inertiajs/core`; it does not define additional workspaces, so pnpm behaves like a flat npm install here.
- Optional platform-specific binaries (`@rollup/rollup-linux-x64-gnu`, `lightningcss-*`, `@tailwindcss/oxide-*`) are declared to avoid rebuilds on different OSes.

**Update automation**
- `.github/dependabot.yml` monitors GitHub Actions and groups all updates into a single weekly PR per ecosystem. There is no Dependabot configuration for `composer` or `npm` ecosystems yet, so PHP and JS dependency bumps must be raised manually or by adding those entries.

**Conventions & rules for developers**
- Always commit the generated lockfile (`composer.lock`, `package-lock.json`) alongside manifest changes so CI stays deterministic.
- Use caret ranges (`^x.y.z`) in manifests as the repo already does; let the lockfile fix exact versions.
- Keep `minimum-stability: stable` and `prefer-stable: true` in `composer.json` to avoid accidental dev-only package drift into production.
- Do not vendor third-party packages into `vendor/` or `node_modules/` — rely on Composer/npm resolution plus the lockfile.
- When adding new optional native binaries, mirror them in both `optionalDependencies` and the lockfile to keep cross-platform builds fast.