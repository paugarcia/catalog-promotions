# Local MySQL and migrations

## Context

The application currently stores sample products and discounts in memory. Developers need a local database that preserves data across container restarts and a standard, versioned way to evolve its schema.

## Expected behavior

- Docker Compose runs MySQL 8.4 with a persistent named data volume and a health check.
- PHP has the MySQL PDO driver and Symfony can connect through Doctrine DBAL.
- Doctrine Migrations discovers migrations from the repository's migration directory.
- Developers can generate a new versioned migration through the Makefile.
- Separate migrations create the product table, create the discount table, and load the existing sample data.
- Development and test use separate databases; the normal test command migrates the test database before running tests.

## Out of scope

- Production database hosting, credentials, backups, or deployment automation.
- Doctrine ORM entities or automatic schema generation.
- An API for editing discounts.

## Acceptance criteria

- `make up` starts the PHP, webserver, and MySQL services and waits for MySQL readiness.
- `make migrate` applies pending development migrations.
- `make migration` generates a versioned migration file.
- `make test` applies pending test migrations against a separate database.
- Each migration can be rolled back and reapplied independently in reverse order.
- The MySQL data volume survives `make down`.
