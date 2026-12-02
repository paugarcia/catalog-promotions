# Category domain and use cases

## Context

Catalog currently stores category labels as strings on products and category discounts. There is no independent category identity, name, or active state.

## Expected Behavior

- `Category` contains a UUID `id`, non-empty `name`, unique non-empty `reference`, and boolean `active`.
- `CategoryId` reuses the shared UUID value object. The remaining fields have dedicated value objects.
- The Category repository supports saving and lookup by ID/reference, and provides an in-memory adapter for tests.
- Application use cases support saving categories and querying categories, without adding HTTP controllers.
- Duplicate IDs and references and invalid values surface as domain exceptions.

## Out of Scope

- HTTP endpoints for creating, updating, or querying categories.
- Rules preventing inactive categories from being used.
- Category update/deactivation workflows.

## Acceptance Criteria

- Given a valid category, when it is created, then all four attributes are retained and `id` is validated by the shared UUID implementation.
- Given an empty name/reference or invalid UUID, when the value object is created, then a domain exception is raised.
- Given a category ID or reference already present, when another category is saved, then a domain duplicate exception is raised.
- Given a category saved through the Doctrine adapter, when it is read by ID/reference, then all attributes, including active state, are preserved.
- Given a category saved through the in-memory adapter, when it is read by ID/reference, then the same aggregate is returned.

## File Ownership

Own `src/Category/**` and `tests/Category/**`, plus Category service bindings in `app/config/services.yaml`.
