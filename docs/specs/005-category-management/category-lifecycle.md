# Category lifecycle and persistence

## Context

Categories currently have immutable IDs, names, references and active flags. The repository only inserts and looks up categories, and the database enforces global reference uniqueness.

## Expected Behavior

- Introduce a shared immutable date-time value object normalized to UTC, following existing shared value object conventions.
- Add `created_at`, `updated_at` and nullable `deleted_at` with a new migration. Backfill existing rows with migration time in UTC; do not imply this is their actual creation time.
- Preserve IDs and creation times on updates. Set update time on effective changes, including deletion; repeated identical operations do not change it.
- Allow changing name, reference and active state. A category can be deleted only when inactive and without products; deletion records a timestamp and retains relationships.
- Normal ID, reference and list queries exclude deleted rows. Creation detects reserved deleted IDs through the primary-key constraint.
- Enforce reference uniqueness among all non-deleted rows in the database, including under concurrency. Retain the existing comparison semantics and allow multiple historical deleted rows with the same reference.

## Out of Scope

- Restoring deleted categories, physical deletion, and timestamps on other aggregates.
- Optimistic versioning for ordinary concurrent edits.

## Acceptance Criteria

- Given a deleted category, normal queries cannot find it, its UUID cannot be reused, and its reference can be used by a new category with a different UUID.
- Given two non-deleted categories, concurrent attempts to use the same reference cannot both succeed; changing a reference to its own existing value succeeds.
- An inactive category with no products can be deleted; an active category or one with products cannot. Repeated deletion does not change the original deletion time.
- Creation time survives updates; UTC timestamps and existing-row backfill are verified against MySQL.
- Identical updates preserve `updated_at`; changed updates and deletion advance it.

## File ownership

Shared date-time value objects and tests, `src/Category/Domain/**`, category persistence, migrations and corresponding tests. Coordinate repository changes with the next work block.
