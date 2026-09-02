---
name: testing
description: 'Use when writing or running tests, adding test coverage, or debugging a failing test. Trigger on: test, unit test, feature test, phpunit, vitest, describe, it, coverage, regression, assertion, factory, mock.'
license: MIT
metadata:
    author: project
---

# Testing

## Rules

- This app uses **PHPUnit** for backend tests (never Pest). Create tests with `php artisan make:test --phpunit`.
- Frontend tests run on **Vitest** (`npm run test:frontend`).
- Every behavior change adds/updates meaningful coverage. Bugs get a regression test when practical. Never weaken or delete tests to make them pass.

## Running

- Run the minimal set: `php artisan test --compact` all, or `--compact tests/Feature/XTest.php` per file, or `--compact --filter=testName` per test.
- Frontend: `npm run test:frontend`.
- When a feature's tests pass, offer to run the full suite.

## What to cover

Happy path, failure path, and edge cases. Test behavior, not implementation details. Do not mock unnecessarily.

## When not to create scripts

Do not create verification scripts or tinker when tests already cover the behavior. Tests are the proof.

Related: Boost `laravel-best-practices` for backend patterns, [[database-development]] for factory/model test setup.
