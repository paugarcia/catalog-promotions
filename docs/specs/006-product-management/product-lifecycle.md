# Product lifecycle and persistence

## Context

Products have immutable IDs, SKUs, names, category IDs and prices. The repository only inserts and looks up products, the database enforces global SKU uniqueness, and products have no timestamps. Category deletion treats any product row as an attached product.

## Expected Behavior

### Domain

- Add a `ProductCreatedAt` value object on the shared date-time value object, following `CategoryCreatedAt`.
- Add `Product::update()` for name, category ID and price, preserving ID, SKU and creation time. `Product::create()` takes an optional creation time, as `Category::create()` does.

### Migration

- Generate the migration with `make migration` and apply it with `make migrate`; do not write the class or its version name by hand.
- Add `created_at DATETIME(6)`, `updated_at DATETIME(6)` and nullable `deleted_at DATETIME(6)` to `products`. Backfill existing rows with `UTC_TIMESTAMP(6)`, then make `created_at` and `updated_at` `NOT NULL`. Do not imply the backfill is their actual creation time.
- Replace `uniq_products_sku` with a stored generated column `active_sku`, which holds `sku` while `deleted_at IS NULL` and `NULL` otherwise, and a unique key on it. Use the same type and collation as `sku` (`VARCHAR(700)`, `utf8mb4_0900_bin`), as `Version20261202141400` does for `active_reference`.
- `down()` calls `throwIrreversibleMigrationException()`: reverting would restore global SKU uniqueness, which reused SKUs can violate.

### Repository

- Add `update`, `getByIdForUpdate` and `delete`, following `CategoryRepository`:
  - `update` writes name, category ID and price and sets `updated_at = UTC_TIMESTAMP(6)` only when at least one of them differs, comparing with `BINARY` as the category update does. It targets only non-deleted rows and returns whether the product still exists and is not deleted.
  - `getByIdForUpdate` selects a non-deleted product `FOR UPDATE`.
  - `delete` sets `deleted_at` and `updated_at` to `UTC_TIMESTAMP(6)` only where `deleted_at IS NULL`, so repeated deletion keeps the original time.
- `save` writes `created_at` and `updated_at` from the product's creation time. A primary-key conflict raises `ProductAlreadyExistByIdException`, including for a deleted UUID; an `active_sku` conflict raises `ProductAlreadyExistBySkuException`.
- `getById`, `getAll` and `getByCategoryId` exclude deleted products. `getBySku` looks up `active_sku = ?` so it uses the unique index.
- Category deletion counts only non-deleted products through `getByCategoryId`.
- Hydration reads `created_at` as UTC, as `CategoryDoctrineRepository` does.
- Do not write code comments or prose PHPDoc. `CategoryRepository::update()` has a prose PHPDoc; do not copy it. Express the product update contract through the method name and return type, and add PHPDoc only for types native PHP cannot express.

### In-memory repositories

- Remove `ProductInMemoryRepository`, `ProductDiscountInMemoryRepository` and `ProductInMemoryRepositoryTest`.
- Move `GetProductsWithDiscountsBehaviourTest`, `GetProductsWithDiscountsQueryTest` and `CreateProductTest` off them the way commit `cb553ce` moved the same tests off the category in-memory repository.

## Out of Scope

- Restoring deleted products, physical deletion, and timestamps on discounts.
- Changing SKUs or the discount matching rules.
- Optimistic versioning for ordinary concurrent edits.

## Acceptance Criteria

- Given a deleted product, normal queries cannot find it, its UUID cannot be reused, and its SKU can be used by a new product with a different UUID.
- Two non-deleted products cannot share a SKU, including under concurrent creation.
- A category whose products are all deleted can be deleted if it is inactive.
- Creation time survives updates; identical updates preserve `updated_at`; changed updates and deletion advance it; repeated deletion keeps the deletion time.
- A migration test verifies UTC timestamps, the existing-row backfill and SKU reuse against MySQL, as `CategoryLifecycleMigrationTest` does.
- No product in-memory repository or reference to one remains.

## File ownership

`src/Product/Domain/**`, product persistence, the new migration, the category product-count query and the corresponding tests. Coordinate repository changes with the next work block.
