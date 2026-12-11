# Working agreements

## Keep the design coherent

- Follow the existing Catalog structure: put business decisions with the domain, use application code to coordinate use cases, and keep delivery and persistence concerns in their adapters.
- Keep commands and queries on their separate paths. Extend the nearby project pattern before introducing a new abstraction or layer.
- Read the [README](./README.md) for setup, API behavior, and available commands instead of restating those details here.

## Create coherent commits

- Create commits only when the user explicitly asks for them or the requested workflow requires them.
- Before staging, inspect the repository status and staged and unstaged diffs. Commit only changes in scope; do not stage unreviewed changes with a blanket `git add -A`.
- Group changes by coherent intent and dependency, not mechanically by file, layer, or directory. A single functional change may include its domain, application, adapter, and related test changes.
- Keep tests with the change they verify. Use a separate test commit only when the tests are an independent change.
- Split unrelated changes into separate commits. Order dependent commits so each is understandable and, where practical, leaves the project in a working state. Do not split commits just to distribute files evenly.
- Follow the commit-message convention already used in the repository. Use a concise subject; add a body when it helps explain the reason for the change.
- Run the relevant validation before committing. After committing, check the working-tree status and report the commits created and validation run.
- Do not push, amend, rewrite existing history, or bypass hooks without the user's explicit approval. If hooks modify files or block a commit, report what happened rather than automatically creating another commit.
- Ask the user only when the intended scope or grouping is materially ambiguous; otherwise, use your judgment and create the coherent commits requested.

## Write maintainable PHP

- Start every PHP file with `declare(strict_types=1);`.
- Give every method typed parameters and an explicit return type. Run PHPStan level 9 with `make phpstan`, which executes `vendor/bin/phpstan analyse --configuration=phpstan.neon --no-progress` in Docker.
- Spell enum cases in PascalCase, reserving SCREAMING_SNAKE_CASE for class constants. For string-backed enums, use SCREAMING_SNAKE_CASE values and keep each value consistent with its case's meaning. Ensure code resolving external strings handles unsupported values, since `from()` raises `ValueError` when no case matches.
- Let each custom exception own its message instead of receiving it from the caller. Store a fixed message in a `public const string MESSAGE` and pass it to the parent constructor. When the message needs values, store it in a `public const string MESSAGE_TEMPLATE` with `sprintf` placeholders, and build it in the constructor from typed parameters. Tests reference these constants instead of repeating the text.
- Keep methods focused. When a method accumulates distinct steps, move them into small, semantically named methods; place each responsibility where it belongs rather than adding abstractions without a need.
- Use descriptive variable names longer than three characters; avoid abbreviations that hide what a value represents.
- Write code comments in English, and retain them only when they clarify something that the code cannot express well on its own.
- End PHP files with a blank line.
