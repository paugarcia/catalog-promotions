# 002 - MySQL persistence

**Status:** Completed

## Goal

Persist product and discount data in local MySQL instead of process memory, and establish versioned schema migrations for future changes.

## Workstreams and implementation order

1. [Local MySQL and migrations](local-mysql-and-migrations.md) — add MySQL 8.4 to Docker, configure Doctrine DBAL/Migrations, and version product schema, discount schema, and sample data as separate migrations.
2. [Database repositories](database-repositories.md) — implement persistence adapters behind the existing domain interfaces, retain API behavior, and verify persistence.

Workstream 2 depends on the database connection and migration setup from workstream 1.
