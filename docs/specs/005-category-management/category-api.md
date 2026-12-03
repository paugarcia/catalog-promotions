# Category HTTP API

## Context

Category use cases are internal. Expose separate operations while retaining CQRS and keeping controllers as thin HTTP adapters.

## Expected Behavior

| Method and path | Behavior |
|---|---|
| `PUT /api/categories/{id}` | Create with client UUID and complete `name`, `reference`, `active`. Return 201 and `Location` on creation, 204 for an identical existing non-deleted representation, 409 for a different existing representation or deleted UUID. |
| `PATCH /api/categories/{id}` | Update one or more provided fields; 204 on success, 404 if missing or deleted, 409 for a conflicting reference. |
| `DELETE /api/categories/{id}` | Logically delete an inactive category without products; 204 on success, 404 if missing or deleted, 409 if active or associated with products. Check active state first. |
| `GET /api/categories/{id}` | Return the non-deleted category or 404. |
| `GET /api/categories` | Return all non-deleted categories, including inactive ones, without pagination or filters. |

- Reject malformed JSON, invalid UUIDs, invalid types, unknown fields, nulls and empty PATCH objects with 400. Fields omitted from PATCH remain unchanged.
- Use separate creation, update and deletion commands and handlers; retain query handlers for reads. Application services coordinate use cases and domain owns business decisions. Controllers translate requests and responses without business decisions.
- Return category ID, name, reference, active state and `created_at` in ISO 8601 UTC. Do not expose update or deletion timestamps. An empty list returns 200 with an empty array.
- Preserve the current API error format. Document routes, examples, statuses, logical deletion and assignment rules in the root README once implemented.

## Out of Scope

- Pagination, filters, restoration, and version or ETag preconditions.

## Acceptance Criteria

- HTTP tests cover each route, valid and invalid input, unchanged retries, UUID and reference conflicts, deletion rules, deleted visibility, and UTC creation time.
- Updating a reference retains the UUID and product relationships; product responses and filters reflect the new reference.
- An inactive category appears in detail and list; a deleted category appears in neither. Repeating DELETE returns 404 without changing its deletion timestamp.
- Run the relevant test suite and `make phpstan`; document results and any environmental limitation.

## File ownership

Category application commands and queries, HTTP controllers and routes, category HTTP tests, product HTTP error mapping and root README. Coordinate shared application and persistence files with earlier blocks.
