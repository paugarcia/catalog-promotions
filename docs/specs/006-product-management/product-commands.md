# Product commands and concurrency

## Context

Product creation goes through `SaveProductCommand`, `SaveProductCommandHandler` and `SaveProductApplicationService`. An identical retry fails with a conflict, and there are no update or deletion use cases. Category creation wraps a separate `SaveCategory` layer.

## Expected Behavior

### Create a product

- Replace the `SaveProduct` use case entirely with `CreateProduct`: `CreateProductCommand` with `public readonly` properties, `CreateProductCommandHandler` and `CreateProductApplicationService`. Remove the `SaveProduct` classes; do not keep them as an intermediate layer.
- `CreateProductApplicationService` owns its whole use case inside one transaction: idempotency check, category assignment and saving. It does not wrap another saving service.
- Steps, in this order:
  1. If `getById` finds a non-deleted product with the UUID, compare it with the request and stop: an identical request raises `ProductAlreadyCreatedException` (application layer, fixed `MESSAGE`); anything else raises `ProductAlreadyExistByIdException`.
  2. Lock the category with `getByReferenceForUpdate`. A missing or deleted category raises `CategoryNotFoundException`; an inactive one raises `InactiveCategoryException`.
  3. Save the product. A primary-key conflict, from a concurrent identical request or a deleted UUID, is resolved as in step 1 when a non-deleted product with the UUID now exists, as `CreateCategoryApplicationService` does; otherwise it stays `ProductAlreadyExistByIdException`. A SKU conflict raises `ProductAlreadyExistBySkuException`.
- A request is identical when SKU, name and price match and the requested reference resolves, through `getByReference`, to the product's current category ID. Because the comparison happens before the category state check, an identical retry succeeds even after the category is deactivated.
- Once the UUID exists, any difference is a conflict, including a reference that no longer resolves because the category was renamed. `CategoryNotFoundException` applies only when the UUID is new.

### Update a product

- `UpdateProduct` (`UpdateProductCommand`, handler and application service) applies the supplied name, category reference and price and keeps omitted fields. No supplied field raises an `InvalidArgumentException`, as `UpdateCategoryApplicationService` does.
- Lock the product with `getByIdForUpdate` first. A missing or deleted product raises `ProductNotFoundByIdException` (`MESSAGE_TEMPLATE` with the ID), as does an `update` that reports the product no longer exists.
- Resolve a supplied category reference with `getByReferenceForUpdate`, after the product lock. The category changes only when the resolved ID differs from the current one. Then a missing or deleted category raises `CategoryNotFoundException` and an inactive one raises `InactiveCategoryException`. Supplying the product's own category reference is not a change and succeeds even if that category is inactive.

### Delete a product

- `DeleteProduct` (`DeleteProductCommand`, handler and application service) locks the product with `getByIdForUpdate` and logically deletes it; a missing or deleted product raises `ProductNotFoundByIdException`. There is no domain guard and no `DeletedProduct` type.

### Locking

- Always lock the product before the category. Category deletion locks only the category and counts products without locking them, so the two orders cannot deadlock.
- Creating or moving a product locks the target category, so the assignment cannot race with deactivation or deletion. Locking the product for updates and deletion prevents a concurrent update from changing or restoring a deleted product.

### Align category creation

- Move the transaction and saving into `CreateCategoryApplicationService`, keeping its current behavior, and remove `SaveCategoryCommand`, `SaveCategoryCommandHandler` and `SaveCategoryApplicationService`.
- Their only consumers are `CreateCategoryApplicationService`, `CreateCategoryApplicationServiceTest` and `SaveCategoryBehaviourTest`. Move the behavior covered by `SaveCategoryBehaviourTest` into the creation tests and remove it.

## Out of Scope

- Changing SKUs, discount commands, and category behavior beyond removing the `SaveCategory` layer.

## Acceptance Criteria

- An identical creation retry succeeds without changes, including after the category is deactivated and when two identical requests run concurrently; a retry with different data, a renamed category reference or a deleted UUID fails with a UUID conflict.
- Creating or moving a product to an inactive, deleted or missing category fails; keeping the current inactive category while changing name or price succeeds.
- Concurrent product assignment versus category deactivation or deletion cannot both succeed in a way that violates the lifecycle rules. Concurrent update versus deletion cannot modify or restore the deleted product. Integration tests exercise these races, as `CategoryConcurrencyTest` does.
- No `SaveProduct` or `SaveCategory` class or reference remains, and the existing category creation behavior is unchanged.

## File ownership

`src/Product/Application/Commands/**`, `src/Category/Application/Commands/CreateCategory/**` and `SaveCategory/**`, product exceptions, their tests and product concurrency tests. Coordinate shared repository files with block 1.
