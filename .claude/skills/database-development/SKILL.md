---
name: database-development
description: 'Use when working with the database: migrations, models, Eloquent queries, factories, seeders, schema changes, indexes, relationships, or data integrity. Trigger on: migration, migration:fresh, schema, table, column, foreign key, index, model, factory, seeder, Eloquent, query performance, N+1.'
license: MIT
metadata:
    author: project
---

# Database Development

## Rules

- Every schema change is a standard Laravel migration. Never hand-edit the schema directly.
- Inspect the current schema with Boost `database-schema` before writing migrations or models — don't guess columns, indexes, or relationships.
- Use Boost `database-query` (read-only) to inspect live data. Prefer it over raw tinker SQL.
- Create factories + seeders for any new model. Use `php artisan make:model` and check `--help` first.

## Migrations

- Use the framework's schema builder. Match existing index/constraint conventions in `database/migrations/`.
- Consider indexes and foreign keys for relationship columns.
- Never casually rename or delete columns/tables. Production data is not disposable.

## Eloquent

- Use relationships, eager loading (`with`) to avoid N+1.
- Use transactions (DB transaction) for atomic multi-step writes.
- Prefer query scopes, model methods, and relationships over duplicating query logic.
- Optimize as a last resort — correctness first. Do not optimize for hypothetical scale.

## Testing

- Model/feature tests use factories. Check for existing custom factory states before hand-building models.
- Tests are the proof — do not create ad-hoc verification scripts or tinker when a test covers the behavior.

Related: [[architecture-development]] for monolith/DRY on where DB logic lives.
