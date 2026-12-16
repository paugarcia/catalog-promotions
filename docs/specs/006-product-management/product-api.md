# Product HTTP API

## Context

Only product creation and reads are exposed. The creation controller accepts unknown fields, answers `201` with a `{}` body, and maps every domain exception that is not a conflict to `400`, including a missing category.

## Expected Behavior

| Method and path | Behavior |
|---|---|
| `PUT /api/products/{id}` | Create with client UUID and complete `sku`, `name`, `category`, `price`. Return `201` with an empty body and `Location` on creation, `204` for an identical existing non-deleted product, `409` for a different existing product, a deleted UUID, a SKU in use or an inactive category, and `422` for a missing or deleted category. |
| `PATCH /api/products/{id}` | Update one or more of `name`, `category`, `price`; `204` on success, `404` if missing or deleted, `409` for an inactive target category, `422` for a missing or deleted category. |
| `DELETE /api/products/{id}` | Logically delete; `204` on success, `404` if missing or already deleted. |
| `GET /api/products/{id}` | Return the non-deleted product, or `404`. |
| `GET /api/products` | Return all non-deleted products without discounts, pagination or filters, ordered by SKU; an empty list returns `200` with `[]`. |
| `GET /api/products-with-discounts` | Unchanged, including its `404` for no products and its body keyed by SKU, but excludes deleted products. |

### Requests

- Validate the body as the category controllers do: decode to `\stdClass` and reject malformed JSON, non-object bodies, invalid types, unknown fields (including `sku` in PATCH), nulls and empty PATCH objects with `400`. `price` must be a JSON integer.
- An invalid UUID in the path returns `400`.
- Map each exception to its status explicitly; do not catch `\DomainException` or `\Exception` as a fallback. `CategoryNotFoundException` maps to `422`, `InactiveCategoryException` to `409`, `ProductAlreadyCreatedException` to `204`, `ProductNotFoundByIdException` to `404`.

### Responses

- A product is `{"productId", "sku", "name", "category", "price", "created_at"}`: `category` is the category reference and `created_at` is formatted `Y-m-d\TH:i:s.u\Z`, as `CategoryResponseMapper` does. Do not expose update or deletion timestamps.
- `GET /api/products` returns a JSON array of products in that shape, not an object keyed by SKU; apply `array_values` to the repository result.
- Keep mapping in `ProductResponseMapper`, the existing product pattern. For lists, load all categories once and map from them, as `mapProductsWithDiscounts` does, instead of fetching each product's category.
- Preserve the current API error format (`{"message": "[Error] ..."}`).

### Routes and documentation

- Route names follow the category naming: `product_list`, `product_update`, `product_delete`, alongside the existing `product_by_id` and `product_create`.
- Rewrite the product section of the root README as a table like the category one: routes, examples, statuses, immutable SKU, SKU reuse and its discount effect, and logical deletion.
- Mark this initiative ✅ Completed in `docs/specs/README.md` once the acceptance criteria are verified.

## Out of Scope

- Pagination, filters, restoration, version or ETag preconditions.
- Any other change to `GET /api/products-with-discounts`, including its `404` when no product matches: discounts will be removed in the next initiative.

## Acceptance Criteria

- HTTP tests cover each route, valid and invalid input, identical and different retries, UUID and SKU conflicts, category statuses `409` and `422`, deleted visibility, the list as a JSON array and UTC creation time. The existing unknown-category creation test expects `422` instead of `400`.
- A deleted product appears in no read; repeating DELETE returns `404` without changing its deletion timestamp.
- `make test` and `make phpstan` pass; report any failure with its output.

## File ownership

Product HTTP controllers and routes, product HTTP tests, product query handlers and `ProductResponseMapper`, the root README and the specs index.
