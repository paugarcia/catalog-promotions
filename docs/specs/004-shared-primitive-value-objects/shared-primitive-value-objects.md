# Shared primitive value objects

## Context

`BooleanValueObject` provides a shared immutable base for boolean-backed domain value objects. Several existing string- and integer-backed value objects repeat the same primitive storage and `value()` accessor, while each has its own domain-specific validation.

## Expected Behavior

- Shared abstract readonly bases exist for `string`, `int`, and `float` values under `Catalog\Shared\Domain\ValueObjects`.
- Each base stores its corresponding primitive and exposes it through a typed `value()` accessor.
- Compatible domain value objects reuse the shared base without changing their validation rules, exceptions, or externally observable behavior.
- The existing boolean base and its consumers continue to work unchanged.

## Out of Scope

- Adding coercion, generic validation, or equality semantics to the shared bases.
- Migrating `Currency` from an enum or changing the existing boolean value object.
- Introducing float-backed domain concepts that are not currently present.

## Acceptance Criteria

- Given any primitive base, when a concrete test value object is created with a primitive value, then `value()` returns the same value with the corresponding scalar type.
- Given valid or invalid input for migrated domain value objects, when they are created, then their existing values, validation rules, and domain exceptions are preserved.
- Given the existing Category and Product behavior, when the relevant test suite runs, then behavior remains unchanged.
- Given the codebase, when PHPStan level 9 runs, then the shared bases and migrated value objects pass analysis.

## File Ownership

Own `src/Shared/Domain/ValueObjects/**`, compatible value objects under `src/Category/Domain/ValueObjects/**` and `src/Product/Domain/ValueObjects/**`, plus corresponding tests under `tests/Shared/Domain/ValueObjects/**`, `tests/Category/Domain/CategoryTest.php`, and `tests/Product/Domain/ProductTest.php`.
