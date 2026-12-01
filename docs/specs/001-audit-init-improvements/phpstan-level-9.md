# PHPStan Level 9

## Context

`AGENTS.md` sets PHPStan level 9 as the target. At the start of this phase, the project had no direct dependency, configuration, or analysis command, so the audit could not estimate the annotations or changes required until the tool was run.

This is an integration phase: begin only after the strict-types, domain, and delivery/test workstreams are integrated.

## Expected Behavior

The repository provides a repeatable static analysis at level 9 for maintained code. Analysis passes without lowering the level, hiding errors with broad exclusions, or changing application behavior.

## Out of Scope

- Switching to another PHPStan level or creating a baseline that silences the existing state.
- Analyzing `vendor/`, `var/`, or `build/`.
- Restructuring the domain or changing behavior to satisfy rules that are not actual defects.
- Running this phase in parallel with other specifications that may modify PHP files.

## Acceptance Criteria

- Given the project has no PHPStan configuration, when this phase is complete, then PHPStan is declared as a development dependency and locked in `composer.lock`.
- Given the maintained code in `src/`, `app/src/`, `app/public/`, `tests/`, and `migrations/`, when analysis runs, then it uses level 9 and reports no diagnostics.
- Given a genuine diagnostic, when it is fixed, then the solution expresses the correct type/contract in the code; it does not lower the level or add broad exclusions or a baseline to hide it.
- Given the PHPStan configuration, when the documented command runs, then it analyzes the listed maintained paths, including versioned migrations, and excludes dependencies and generated artifacts.
- Given `AGENTS.md`, when the tool is configured, then the temporary note that PHPStan is not yet configured is replaced with the exact analysis command, while retaining the level 9 standard.
- Given the completed integration, when `make test` and the PHPStan command run in Docker, then both succeed.
- Given the complete diff from the preceding specifications, when this phase is reviewed, then every additional PHP change is justified by specific PHPStan diagnostics and preserves existing behavior.

## Findings Resolved

The first level 9 run reported 58 diagnostics. The fixes document array contracts, narrow unsafe external/database values, or correct test assertions and container types in these affected files:

- `app/src/Controller/Catalog/Product/GetProductsWithDiscountsController.php` — query parameter was not guaranteed to be `string|null`.
- `src/Shared/Application/CommandHandler.php` — command handler contract lacked a command-specific static type.
- `src/Product/Application/Commands/SaveProduct/SaveProductCommandHandler.php` and `src/Product/Application/Commands/SaveProductDiscount/SaveProductDiscountCommandHandler.php` — handler methods called command-specific methods on the generic `Command` type.
- `src/Product/Application/Queries/GetProductsWithDiscounts/GetProductsWithDiscountsApplicationService.php` — array return types omitted their value types.
- `src/Product/Application/Queries/GetProductsWithDiscounts/GetProductsWithDiscountsQueryHandler.php` — handler query methods were unavailable on generic `Query`, and the result array lacked a value type.
- `src/Product/Domain/Product.php`, `src/Product/Domain/ProductDiscount.php`, and `src/Product/Domain/ProductPriceSummary.php` — `toArray()` results lacked array shapes; discount serialization also called methods through nullable values.
- `src/Product/Domain/Repository/ProductDiscountRepository.php` and `src/Product/Domain/Repository/ProductRepository.php` — repository array return types omitted value types.
- `src/Product/Domain/Services/MatchProductsDiscountsService.php` — input and output arrays lacked element and result shapes.
- `src/Product/Infrastructure/Persistence/Doctrine/ProductDiscountDoctrineRepository.php` and `src/Product/Infrastructure/Persistence/Doctrine/ProductDoctrineRepository.php` — return arrays lacked value types, and untrusted DBAL row values were mixed before construction/casting.
- `src/Product/Infrastructure/Persistence/Memory/ProductDiscountInMemoryRepository.php` and `src/Product/Infrastructure/Persistence/Memory/ProductInMemoryRepository.php` — in-memory array properties and return values lacked element shapes.
- `tests/Product/Domain/ProductTest.php` — expected-exception tests discarded newly constructed objects.
- `tests/Product/Infrastructure/Http/CreateProductTest.php`, `tests/Product/Infrastructure/Http/GetProductByIdTest.php`, and `tests/Product/Infrastructure/Http/GetProductsWithDiscountsTest.php` — response content and decoded JSON were insufficiently narrowed; test-container services were typed only as `object`.
- `tests/Product/Infrastructure/Persistence/Doctrine/ProductDiscountDoctrineRepositoryTest.php` and `tests/Product/Infrastructure/Persistence/Doctrine/ProductDoctrineRepositoryTest.php` — the test service container was typed only as `object`.
- `tests/Shared/Domain/ValueObjects/CurrencyTest.php` — literal unsupported values made `assertNull(tryFrom(...))` statically always true.

## File Ownership and Order

Run this phase alone at the end. Initial ownership:

- `composer.json`
- `composer.lock`
- New PHPStan configuration at the repository root
- `AGENTS.md`

If analysis requires PHP changes, document each affected file and the diagnostic that motivates it. Do not start until the preceding three specifications are integrated.
