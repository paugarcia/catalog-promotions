# Product management

Status: ✅ Completed

Expose separate product creation, partial update, logical deletion, detail and list use cases, following the category management patterns from initiative 005. Make creation idempotent and keep product, category and discount invariants safe under concurrent requests.

## Work order

1. [Lifecycle and persistence](product-lifecycle.md): product timestamps, logical deletion, SKU uniqueness among non-deleted products, repository changes and removal of the product in-memory repositories.
2. [Commands and concurrency](product-commands.md): `CreateProduct` replacing `SaveProduct`, idempotent creation, `UpdateProduct`, `DeleteProduct`, transactional category assignment and removal of the `SaveCategory` layer. Depends on work block 1.
3. [HTTP API and documentation](product-api.md): routes, controllers, error mapping, API tests and README. Depends on work blocks 1 and 2.

Work blocks overlap in product domain and persistence files and should be integrated in this order rather than edited in parallel.

## Scope decisions

- Product UUIDs never change and remain reserved after logical deletion.
- SKUs cannot be changed. They are unique among non-deleted products, and a deleted product's SKU can be reused by a new product with a different UUID. Discounts are matched by SKU, so a product that reuses a SKU receives that SKU's existing discounts.
- Name, category and price can be updated. Moving a product to another category requires an active, non-deleted category; a product can keep its current category after that category is deactivated.
- Products can always be deleted; no domain rule guards deletion. Deleted products are hidden from every read and no longer count as products of their category.
- Product timestamps are UTC; only creation time is exposed. Existing rows receive the migration time, not their unknown actual creation time.
- Product responses keep the `productId` field and add `created_at`.
- Discounts will be removed in the next initiative. Change discount code, including `GET /api/products-with-discounts` and its `404` for no products, only as far as the product changes require; do not fix, extend or refactor it.
- The product in-memory repositories are removed, as the category one was in initiative 003.
- The `SaveCategory` layer that `CreateCategoryApplicationService` wraps is removed, so category and product creation follow the same self-contained shape.
