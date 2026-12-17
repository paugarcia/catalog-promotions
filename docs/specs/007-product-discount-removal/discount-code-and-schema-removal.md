# Code and schema removal

## Context

Discounts live inside the product module. `ProductDiscount` targets a SKU, a category ID or both, and `MatchProductsDiscountsService` applies the best matching percentage to build a `ProductPriceSummary`. `GET /api/products-with-discounts` is the only consumer of that matching and the only route that filters products by category reference. `SaveProductDiscountApplicationService` has no HTTP route and is used only by tests. Discounts are stored in `product_discounts`, which has a foreign key to `categories`.

Several category and product tests also exercise discounts to verify category locking, category history and product visibility.

## Expected Behavior

### Domain

- Remove `ProductDiscount`, `ProductPriceSummary`, `MatchProductsDiscountsService` and `ProductDiscountRepository`.
- Remove the `DiscountPercentage` and `ProductPriceDiscountPercentage` value objects.
- Remove `InvalidDiscountPercentageException`, `InvalidProductDiscountException` and `InvalidProductPriceDiscountPercentageException`.

### Application

- Remove the `SaveProductDiscount` command and the `GetProductsWithDiscounts` query, each with its application service and handler.
- Remove `ProductResponseMapper::mapProductsWithDiscounts()` and the private mapping it uses. Keep `mapProduct()` and `mapProducts()` unchanged.
- Remove the `GetCategoryByReference` query and its handler, which have no caller.

### Shared

- Remove `Currency` and `FloatValueObject`, which have no remaining caller.

### Persistence and delivery

- Remove `ProductDiscountDoctrineRepository` and its `services.yaml` alias.
- Remove `GetProductsWithDiscountsController` and its `index` route. The path then returns `404`, as any unknown route does.

### Migration

- Generate the migration with `make migration` and apply it with `make migrate`; do not write the class or its version name by hand.
- `up()` drops `product_discounts`, which also removes its foreign key to `categories` and its seeded rows.
- `down()` calls `throwIrreversibleMigrationException()`: the discounts cannot be restored once their table is dropped.
- Do not edit the applied migrations that create, seed, backfill or constrain `product_discounts`.

### Tests

- Remove the tests that only exercise discounts: `SaveProductDiscountBehaviourTest`, `GetProductsWithDiscountsBehaviourTest`, `GetProductsWithDiscountsQueryTest`, the `GetProductsWithDiscountsTest` HTTP test, `ProductDiscountDoctrineRepositoryTest`, `CategoryHistoryTest` and `CurrencyTest`.
- `ProductTest`: remove the discount percentage and product price discount percentage tests.
- `PrimitiveValueObjectTest`: remove the `FloatValueObject` test and its test value class.
- `CategoryConcurrencyTest`: remove the discount assertions; keep the product assertions that verify the category lock.
- `CategoryDoctrineRepositoryTest`: in the migration seed test, remove the discount assertion and keep the product links.
- `GetCategoriesTest`: remove the `filterByCategory` assertions; the product detail already verifies that a reference change reaches the product API.
- `ProductManagementTest`: verify that a deleted product is hidden from `GET /api/products` instead of `GET /api/products-with-discounts`.
- Add an integration test that verifies the migrated database has no `product_discounts` table and that `GET /api/products-with-discounts` returns `404`.

## Out of Scope

- Any new pricing, promotion or filtering behavior.
- Changes to product or category behavior other than removing discount references.
- Removing the example products and categories seeded by earlier migrations.

## Acceptance Criteria

- No class, route, service alias or table for discounts remains. A case-insensitive search for `discount` in `src/` and `app/` finds nothing; in `tests/` it finds only the removal test, and in `migrations/` only the applied migrations and the new one.
- `GET /api/products-with-discounts` returns `404`; every product and category route behaves as before.
- After `make migrate`, `product_discounts` does not exist.
- Migrating down from the new migration fails with the irreversibility message instead of recreating an empty table.
- `make test` and `make phpstan` pass; report any failure with its output.

## File ownership

Discount, product query and shared value object files under `src/`, the `GetCategoryByReference` query, the discount controller, `routes.yaml`, `services.yaml`, the new migration and the affected tests.
