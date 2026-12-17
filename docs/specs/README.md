# Development Specifications

An index of specification-driven initiatives. Each initiative has a stable ID, a status, and its own work plan.

## Initiatives

| ID | Initiative | Status | Summary |
|:---:|---|---|---|
| 001 | [Initial audit improvements](001-audit-init-improvements/README.md) | ✅ Completed | Apply the PHP conventions in `AGENTS.md` and configure PHPStan level 9. |
| 002 | [MySQL persistence](002-mysql-persistence/README.md) | ✅ Completed | Persist the catalog in local MySQL and manage schema changes with versioned migrations. |
| 003 | [Category aggregate](003-category-aggregate/README.md) | ✅ Completed | Add categories with unique business references and link products and discounts while preserving existing API values. |
| 004 | [Shared primitive value objects](004-shared-primitive-value-objects/README.md) | ✅ Completed | Reuse shared immutable bases for common primitive-backed value objects. |
| 005 | [Category management](005-category-management/README.md) | ✅ Completed | Expose category management and enforce lifecycle rules for products and discounts. |
| 006 | [Product management](006-product-management/README.md) | ✅ Completed | Expose idempotent product creation, update, logical deletion and reads, following the category management patterns. |
| 007 | [Product discount removal](007-product-discount-removal/README.md) | ✅ Completed | Remove product discounts and their endpoint, table and tests, keeping only the product and category aggregates. |

## Conventions

- **Numbering:** create each initiative in `NNN-short-feature-name/`, using the next available number (`001`, `002`, `003`, ...).
- **Structure:** include a `README.md` with the goal, status, and implementation order, plus one specification per work block.
- **Content:** each specification covers Context, Expected Behavior, Out of Scope, and Acceptance Criteria.
- **Parallel work:** define dependencies and file ownership; only mark tasks as parallel when they neither edit the same files nor depend on changes that have not yet been integrated.

### Statuses

| Status | Meaning |
|---|---|
| 💡 Proposed | An idea awaiting specification. |
| 📝 Specified | Scope and acceptance criteria are defined; implementation has not started. |
| 🚧 In Progress | Implementation has started. |
| ⛔ Blocked | Work cannot proceed; the reason is documented in the specification. |
| ✅ Completed | Acceptance criteria have been verified. |

Update the initiative status in this table as work progresses.
