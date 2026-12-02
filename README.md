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
- `PUT http://localhost:33000/api/products/{productId}` (create a product with a client-provided UUID)
- `GET http://localhost:33000/api/products/10000000-0000-4000-8000-000000000001` (product by UUID)
- `GET http://localhost:33000/api/products-with-discounts` (All products)
- `GET http://localhost:33000/api/products-with-discounts?filterByCategory=boots` (filter by category)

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

Categories are stored as a separate aggregate. Their unique `reference` keeps
the existing product API's `category` string stable, while products and
category discounts reference the category UUID in the database. Existing
category references are migrated as active categories. Category application
use cases are available internally; HTTP endpoints for category management
are not part of the current API.

The category schema change is split into sequential migrations: create and seed
categories, add nullable ID columns, backfill and verify the existing references,
add foreign-key constraints, then remove the legacy columns. The original
reference columns remain available until the backfill has been verified and the
constraints succeed.

Create a product with `PUT /api/products/{productId}` and JSON body
`{"sku":"new-sku","name":"Product","category":"boots","price":12345}`.
Price is a positive integer in the smallest currency unit. Success returns `201` and a
`Location` header; invalid input returns `400`, and a duplicate UUID or SKU returns `409`.
