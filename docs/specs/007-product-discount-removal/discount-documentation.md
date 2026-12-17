# Documentation

## Context

The root README is titled "Catalog promotions" and describes discounts in the product routes table, the SKU reuse rules, the category lifecycle, the design explanations and the migration notes. The specs index lists initiative 007 as specified.

## Expected Behavior

- Retitle the root README for the catalog without promotions.
- Remove the `GET /api/products-with-discounts` rows and the sentence about SKU reuse inheriting existing discounts.
- Remove discounts from the category lifecycle rules: inactive categories cannot receive new products, and deletion has no discount effect.
- Rewrite the design explanations and migration notes so they describe products and categories only. Mention that the discounts table was dropped by a migration that cannot be reverted.
- Mark this initiative ✅ Completed in `docs/specs/README.md` once the acceptance criteria are verified.

## Out of Scope

- Rewriting earlier specs or other README sections.
- Renaming the repository or its folder.

## Acceptance Criteria

- The README describes only the product and category routes and rules that the code implements.
- The README mentions discounts only to say that the table was dropped.
- The specs index shows the initiative status.

## File ownership

The root README and the specs index.
