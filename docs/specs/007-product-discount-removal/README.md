# Product discount removal

Status: 📝 Specified

Remove product discounts, the only promotion capability of the catalog, so the project keeps just the product and category aggregates. Initiative 006 deferred this work and left the discount code unchanged except where product changes required it.

## Work order

1. [Code and schema removal](discount-code-and-schema-removal.md): discount domain, use cases, persistence, HTTP endpoint, the `product_discounts` table, now-unused shared and category code, and the affected tests.
2. [Documentation](discount-documentation.md): the root README and the specs index. Depends on work block 1.

Work block 1 removes code, tests and the table together because the mixed category and product tests depend on all three. The blocks run in order, not in parallel: both describe the same API, and the test suite migrates a shared database.

## Scope decisions

- The removal is a breaking API change: `GET /api/products-with-discounts` and its `filterByCategory` parameter disappear. The implementation commit uses `refactor(api)!:` with a `BREAKING CHANGE` footer, and its pull request is labeled `refactor`.
- Filtering products by category is not moved to `GET /api/products`, which keeps returning every non-deleted product without filters.
- Existing discounts are deleted with their table. The migration cannot be reverted without that data, so `down()` is irreversible.
- Code that only discounts use is removed, including shared code left without callers: `Currency` and `FloatValueObject`. The `GetCategoryByReference` query, which already has no caller, is removed too.
- Code shared with products and categories stays: `CategoryRepository::getByReference`, `CategoryRepository::getByReferenceForUpdate`, `CategoryRepository::getAll`, `ProductRepository::getByCategoryId`, `CategoryNotFoundException` and `InactiveCategoryException`.
- Applied migrations that create, seed or alter `product_discounts` are not edited; they remain as schema history.
- Earlier specs are not rewritten; they record what was true when each initiative was completed.
- Renaming the repository and its folder (`catalog-promotions`) is out of scope.
