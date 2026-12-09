# Shared primitive value objects

Status: ✅ Completed

Provide shared immutable bases for primitive-backed value objects while leaving domain-specific invariants and behavior in their concrete value objects.

## Work Order

1. [`shared-primitive-value-objects.md`](shared-primitive-value-objects.md): define shared string, integer, and float value objects and migrate compatible domain value objects.

## Scope decisions

- Shared bases store and expose a strictly typed primitive; they do not coerce values or impose generic validation.
- Concrete value objects retain domain-specific validation, exceptions, and additional behavior.
- `CategoryActive` continues to use the existing shared boolean base, and `Currency` remains an enum.
- There are no current float-backed domain value objects; the float base is covered directly by unit tests.
