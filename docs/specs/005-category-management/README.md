# Category management

Status: ✅ Completed

Expose separate category creation, partial update, logical deletion, detail and list use cases. Preserve category identity and historical relationships while preventing new assignments to unavailable categories.

## Work order

1. [Lifecycle and persistence](category-lifecycle.md): shared date-time value object, category lifecycle, timestamps, persistence and reference uniqueness.
2. [Assignments and concurrency](category-assignments.md): product and discount assignment rules and transactional protection of lifecycle invariants. Depends on work block 1.
3. [HTTP API and documentation](category-api.md): separate command and query paths, HTTP adapters, API tests and README. Depends on work blocks 1 and 2.

Work blocks overlap in category and persistence files and should be integrated in this order rather than edited in parallel.

## Scope decisions

- Category UUIDs never change and remain reserved after logical deletion. References can change and are unique among non-deleted categories; deleted references can be reused.
- Active categories can receive products and discounts. Inactive categories remain visible but cannot receive new assignments. Existing relationships and discount behavior remain intact.
- Only inactive categories without products can be logically deleted. Existing discounts remain associated with their original UUID.
- Normal reads and assignment lookups exclude deleted categories. There is no restore operation in this initiative.
- Category timestamps are UTC; only creation time is exposed. Existing rows receive the migration time, not their unknown actual creation time.
- Concurrent ordinary edits use last-write-wins; lifecycle and assignment invariants require transactional protection.
