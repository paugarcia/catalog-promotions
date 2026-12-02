# Category relations and migration

## Context

Products and category discounts currently persist category labels directly. The new Category aggregate needs to become their relational target without breaking the existing product API or seeded data.

## Expected Behavior

- Add a `categories` table with UUID primary key, name, unique reference, and active state.
- Migrate all distinct category references in products and category discounts to active Category rows, using each old reference as its initial name.
- Store product and discount category relationships as `category_id` foreign keys; keep discount category optional for SKU-only discounts.
- Preserve `category` values as business references in existing API input/output and query filters.
- Resolve input references to category IDs in application code and translate IDs back to references in product responses.
- Keep category matching and filtering behavior, including the example category discount.

## Out of Scope

- Category HTTP endpoints or a public API contract change.
- Rejecting inactive categories.
- Removing or changing the existing product and discount seed data.

## Acceptance Criteria

- Given the existing database schema/data, when the migration runs, then each distinct product/discount reference has a corresponding active category and every existing relationship is retained.
- Given a product or category discount referencing a known category, when it is saved, then its row stores the category UUID and the database enforces the foreign key.
- Given the existing reference-based product API and category filter, when used after migration, then the same reference values and discount behavior are returned.
- Given an unknown reference on product/discount creation, when the application use case runs, then it reports a domain error rather than persisting an invalid relationship.
- Given the migration is reverted, when old category columns are restored, then existing product and discount references are recovered.

## File Ownership

Own the migration, the affected product/discount domain/application/persistence code, response mapping, and their related tests.
