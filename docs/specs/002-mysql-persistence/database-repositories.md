# Database repositories

## Context

Product and discount persistence is currently implemented by in-memory adapters. The domain repository interfaces and CQRS application services already define the boundaries the database adapters should implement.

## Expected behavior

- Product reads and writes are backed by MySQL through the existing `ProductRepository` interface.
- Discount reads and writes are backed by MySQL through the existing `ProductDiscountRepository` interface.
- Product identity and SKU remain unique, and the API continues returning `409` for duplicate product IDs or SKUs.
- Existing product and discount sample data and API responses remain available after migration.
- Repository tests verify that created products and discounts can be read back from the database.

## Out of scope

- Changing domain behavior, API routes, payload formats, or discount calculation rules.
- Removing the in-memory adapters used directly by isolated unit tests.

## Acceptance criteria

- Symfony wires its repository interfaces to the MySQL adapters.
- `GET` endpoints read persistent data, and product creation survives across requests.
- Existing unit and HTTP behavior tests pass, along with database-backed repository tests.
