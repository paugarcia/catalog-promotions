# Category aggregate

Status: ✅ Completed

Add a Category aggregate to Catalog, persist it with a unique business reference, and migrate products and category discounts to UUID foreign keys without changing their existing `category` API values.

## Work Order

1. [`category-domain-and-use-cases.md`](category-domain-and-use-cases.md): define the aggregate, value objects, repository port/adapters, and application commands/queries.
2. [`category-relations-and-migration.md`](category-relations-and-migration.md): migrate product and discount relationships to category UUIDs, preserve reference-based contracts, and verify behavior.

## Scope decisions

- Category IDs reuse the shared UUID value object.
- `reference` is a unique business code distinct from `id`.
- Existing product and discount references become active categories during migration; their initial names match their references.
- Inactive categories remain usable by products and discounts.
- Category management is not exposed through HTTP in this initiative.
