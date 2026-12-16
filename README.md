# Pau Garcia -> Catalog promotions

## 📚 Made with
- PHP 8.4
- DDD
- Hexagonal Architecture (Ports and Adapters)
- CQRS
- Docker
- Testing with PHPUnit

## 🚀 Main Instructions 
- Install and start Docker Desktop (or another Docker Engine with Compose v2). PHP and Composer run inside the container; no host installation is required.
- Build and start the project: `make up`
- Install PHP dependencies: `make install`
- Generate a new versioned migration: `make migration`
- Apply database migrations: `make migrate`
- Stop the project: `make down`
- See all available commands: `make help`
- For code structure and development conventions, see [AGENTS.md](./AGENTS.md).

The local stack includes MySQL 8.4. Its database files are stored in the Compose
volume `mysql-data`, so they survive container restarts and `make down`. The
development connection defaults are in `.env`; update them together with the
MySQL environment values if needed. These defaults are for local development
only.

## 🖇️ API ROUTES 
The API listens on `http://localhost:33000`.

### Product management

| Method and path | Behavior |
|---|---|
| `PUT /api/products/{productId}` | Create with a client-provided UUID. Returns `201` with an empty body and `Location` on creation, `204` for an identical retry, `409` for an existing UUID with different data, a deleted UUID, a SKU in use or an inactive category, or `422` for a missing or deleted category. |
| `PATCH /api/products/{productId}` | Update one or more of `name`, `category` and `price`. Returns `204`, `404` if absent or deleted, `409` for an inactive target category, or `422` for a missing or deleted category. |
| `DELETE /api/products/{productId}` | Delete logically. Returns `204`, or `404` if absent or already deleted. |
| `GET /api/products/{productId}` | Return one non-deleted product, or `404`. |
| `GET /api/products` | List non-deleted products as a JSON array ordered by SKU, without discounts, pagination or filters. An empty catalog returns `[]`. |
| `GET /api/products-with-discounts` | List non-deleted products with their best discount, keyed by SKU. Returns `404` when no product matches. |
| `GET /api/products-with-discounts?filterByCategory=boots` | Same, filtered by category reference. |

Create with `{"sku":"new-sku","name":"Product","category":"boots","price":12345}`.
All four fields are required: `category` is a category reference and `price` is a
positive JSON integer in the smallest currency unit. A retry is identical when its
SKU, name and price match and its category reference resolves to the product's
current category, so it still succeeds after that category is deactivated. For an
update, send one or more of `name`, `category` and `price`, for example
`{"name":"Renamed","price":9900}`; omitted fields remain unchanged. Malformed
JSON, invalid field values, invalid UUIDs, unknown fields (including `sku` in
PATCH), null values and empty PATCH objects return `400`.

A product is returned as `{"productId","sku","name","category","price","created_at"}`
with `created_at` in UTC; a migrated product's creation date is the migration time
because its original creation date is unknown.

The UUID identifies the product permanently and stays reserved after deletion.
The SKU cannot be changed and must be unique among non-deleted products; a
deleted product's SKU can be reused by a new product with a different UUID.
Discounts are matched by SKU, so a product that reuses a SKU receives that SKU's
existing discounts. A product can only be created in or moved to an active,
non-deleted category, but it keeps its current category after that category is
deactivated. Deleted products are hidden from every read and no longer count as
products of their category.

### Category management

| Method and path | Behavior |
|---|---|
| `PUT /api/categories/{categoryId}` | Create with a client-provided UUID. Returns `201` and `Location` on creation, `204` for an identical retry, or `409` for an existing UUID with different data, a deleted UUID, or a reference in use. |
| `PATCH /api/categories/{categoryId}` | Update the supplied fields. Returns `204`, `404` if absent or deleted, or `409` if the reference is in use. |
| `DELETE /api/categories/{categoryId}` | Delete logically. Returns `204`, `404` if absent or already deleted, or `409` if active or associated with products. |
| `GET /api/categories/{categoryId}` | Return one non-deleted category, or `404`. |
| `GET /api/categories` | List non-deleted categories, including inactive ones, without pagination or filters. |

Create with `{"name":"Shoes","reference":"shoes","active":true}`. All three
fields are required. For an update, send one or more of those fields, for example
`{"name":"Footwear","active":false}`; omitted fields remain unchanged. Malformed
JSON, invalid field values, invalid UUIDs, unknown fields, null values and empty
PATCH objects return `400`.

The UUID identifies the category permanently. Its reference can change and must
be unique among non-deleted categories. Deleted references can be reused with a
new UUID. Responses expose `created_at` in UTC; a migrated category's creation
date is the migration time because its original creation date is unknown.

Deletion requires an inactive category without products. Deleted categories are
hidden from normal reads and cannot receive new assignments. Inactive categories
remain visible but cannot receive new products or discounts; existing assignments
are retained. Deleting a category retains its existing discounts.

## TESTS
- Run the complete suite: `make test`
- Generate an HTML coverage report in `build/test/phpunit/`: `make coverage-html`
- Run PHPStan level 9: `make phpstan`

## SPEC-DRIVEN DEVELOPMENT
- This project is beginning to adopt Spec-Driven Development (SDD): define the expected behavior and acceptance criteria before implementation.
- Browse the numbered initiatives and their work order in [docs/specs](./docs/specs/README.md).
- Add new initiative specs under `docs/specs/` using the next available number. Each initiative README describes its workstreams, dependencies, and implementation order.

## EXPLANATIONS ON DECISIONS
- I had used Symfony for developing a simple API product/discounts, and the response from them is a list of product with discounts applied.
- I use a simple Docker environment (Nginx, PHP-FPM, and MySQL) to run the project.
- Doctrine DBAL repositories persist products and discounts in MySQL; Doctrine Migrations versions schema changes.
- I had created all structure with Hexagonal Architecture and DDD, with this technic separate our business rules with the rest of the code.
- One bounder context "Catalog" inside this have 3 entities (Product, ProductDiscount and ProductPriceSummary).
- I had used the CQRS pattern in our use cases (Commands and Queries), this helps us in test them.


Versioned migrations create the product and discount tables separately, then
load the example products and discounts. Run `make migrate` to apply them.
`make test` migrates the isolated `catalog_test` database before running the
test suite.
For future schema changes, run `make migration`, implement the generated
migration, and apply it with `make migrate`.

Categories are stored as a separate aggregate. Their `reference` is used by
the existing product API's `category` string, while products and
category discounts reference the category UUID in the database. Existing
category references are migrated as active categories. Changing a reference
changes the category value returned by the product API and used in filters.

The category schema change is split into sequential migrations: create and seed
categories, add nullable ID columns, backfill and verify the existing references,
add foreign-key constraints, then remove the legacy columns. The original
reference columns remain available until the backfill has been verified and the
constraints succeed.
