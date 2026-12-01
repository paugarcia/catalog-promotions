# AGENTS.md Compliance Improvements

These specifications break down the initial audit into small, verifiable tasks. Implement them on a development branch based on the latest `main`, without changing the API's public behavior.

## Work Order

1. **First, sequentially:** [`php-strict-types.md`](php-strict-types.md). It covers all 68 tracked PHP files; add the declaration to the 61 files that do not yet have it before starting convention work.
2. **Then:** complete [`catalog-domain-conventions.md`](catalog-domain-conventions.md), owning `src/**` and its assigned domain tests, and [`delivery-and-test-conventions.md`](delivery-and-test-conventions.md), owning `app/**` and its assigned tests. Their file ownership is disjoint; they may run in parallel in separate branches/worktrees when multiple workers are available. For this single-worker implementation, complete them sequentially in the integration worktree.
3. **Last, sequentially:** [`phpstan-level-9.md`](phpstan-level-9.md). This integration task may require changes across multiple areas, so start it only after both parallel workstreams are integrated.
4. Run final validation for all four specifications and review the complete diff before considering the feature done.

## Audit Baseline

- Inventory on the MySQL-enabled `main`: 68 tracked PHP files (45 in `src/`, 7 in `app/`, 13 in `tests/`, and 3 in `migrations/`). The 7 PHP files added for MySQL persistence already declare strict types.
- No PHPStan configuration was found.
- The original pre-MySQL Docker baseline was 25 tests and 49 assertions. Before this initiative, the MySQL-enabled `main` passed 28 tests and 64 assertions.
- Host PHP is 7.3; use the Docker environment described in the README for validation.
- Dependencies, `var/`, `build/`, and ignored files are outside the inventory. Tracked migration classes are included.

Each agent must follow the Context / Expected Behavior / Out of Scope / Acceptance Criteria template in its specification. If a rule or diagnostic requires an uncovered decision, update the specification and coordinate before editing shared files.
