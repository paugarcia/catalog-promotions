# Assignments and concurrency

## Context

Products and discounts resolve a category reference and persist its UUID. A foreign key alone does not enforce active or logical-deletion state.

## Expected Behavior

- Reject new product and discount assignments when the category is inactive, deleted or nonexistent. Product creation with an inactive category maps to HTTP 409; preserve a distinct not-found outcome for nonexistent and deleted categories.
- Allow deactivation with existing products and discounts; retain those relationships and existing discount application behavior.
- Preserve discounts after category deletion. Discounts matching a SKU independently continue to match that SKU, including discounts that also refer to the deleted category.
- Coordinate category state changes, logical deletion and product/discount assignments transactionally, including concurrent reference changes. Recheck state under a shared locking protocol so a successful assignment cannot race with deactivation or deletion.
- Serialize product assignment and deletion so a category cannot be deleted while a product is attached. Prevent a concurrent update from changing or restoring a deleted category. Keep database uniqueness constraints as the final guard against reference races.

## Out of Scope

- Changing the existing discount matching rules or deleting historical discounts.
- Version-based rejection of concurrent ordinary category edits.

## Acceptance Criteria

- Creating a product or discount with an inactive, deleted or missing category fails; an active category succeeds.
- Products and discounts already attached remain usable after deactivation; existing SKU matching continues after deletion of a category.
- Concurrent product or discount assignment versus deactivation or deletion cannot both succeed in a way that violates the lifecycle rules. Concurrent category update versus deletion cannot modify or restore the deleted category.
- Integration tests exercise transaction boundaries and database constraints, including competing operations and reference reuse.

## File ownership

Product and discount application services, repository ports/adapters and their tests; category transaction coordination and related integration tests. Coordinate shared files with blocks 1 and 3.
