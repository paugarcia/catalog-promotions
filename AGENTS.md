# Working agreements

## Keep the design coherent

- Follow the existing Catalog structure: put business decisions with the domain, use application code to coordinate use cases, and keep delivery and persistence concerns in their adapters.
- Keep commands and queries on their separate paths. Extend the nearby project pattern before introducing a new abstraction or layer.
- Read the [README](./README.md) for setup, API behavior, and available commands instead of restating those details here.

## Finish a change completely

A change is done only when all of these hold:

- `make test` and `make phpstan` pass. Report any failure with its output instead of presenting the change as finished.
- When the API behavior changes, the related spec under `docs/specs/` and the [README](./README.md) describe the new behavior.
- When the database schema changes, a migration implements it, following the migration rules below.

## Write in English

- Write everything stored in the repository or its history in English: code and identifiers, code comments, commit messages, pull request titles and descriptions, specs, and documentation.

## Create coherent commits

- Create commits only when the user explicitly asks for them or the requested workflow requires them.
- Before staging, inspect the repository status and staged and unstaged diffs. Commit only changes in scope; do not stage unreviewed changes with a blanket `git add -A`.
- Group changes by coherent intent and dependency, not mechanically by file, layer, or directory. A single functional change may include its domain, application, adapter, and related test changes.
- Keep tests with the change they verify. Use a separate test commit only when the tests are an independent change.
- Split unrelated changes into separate commits. Order dependent commits so each is understandable and, where practical, leaves the project in a working state. Do not split commits just to distribute files evenly.
- Follow the commit-message convention described below. Use a concise subject; add a body when it helps explain the reason for the change.
- Run the relevant validation before committing. After committing, check the working-tree status and report the commits created and validation run.
- Do not push, amend, rewrite existing history, or bypass hooks without the user's explicit approval. If hooks modify files or block a commit, report what happened rather than automatically creating another commit.
- Ask the user only when the intended scope or grouping is materially ambiguous; otherwise, use your judgment and create the coherent commits requested.

## Follow the commit and branch conventions

- Write commit messages following [Conventional Commits 1.0.0](https://www.conventionalcommits.org/en/v1.0.0/): `<type>[optional scope]: <description>`, then an optional body and optional footers, each separated by one blank line.
- Use `feat` for a new feature and `fix` for a bug fix. For other changes, use the types already in the history: `refactor`, `test`, `docs`, `build`, and `chore`.
- Add a scope only when it clarifies the affected area, as a noun in parentheses: `fix(category): protect concurrent updates`.
- Mark a breaking change with `!` before the colon, such as `feat(api)!:`, or with a `BREAKING CHANGE: <description>` footer that explains what breaks.
- Keep the description consistent with the history: imperative mood, lowercase, and no trailing period, as in `fix: protect concurrent category updates`.
- Work on a `feature/<name>` branch with a short kebab-case name, such as `feature/category-management`.
- Reach `main` only through a pull request; never commit directly to `main`.

## Label every pull request

- Give every pull request exactly one label that matches the main intent of the change, chosen from the project labels:
  - `feature`: adds or extends product or domain capabilities (`feat` commits).
  - `bugfix`: fixes incorrect behavior or a defect (`fix` commits).
  - `refactor`: restructures code without changing intended behavior.
  - `quality`: code quality, static analysis, conventions, or maintainability.
  - `docs`: documentation, specs, or project guidance such as this file.
  - `build`: build, runtime, dependency, or developer tooling changes.
  - `infra`: infrastructure or persistence platform changes.
- Do not use GitHub's default labels, such as `documentation`, `enhancement`, or `bug`, and do not create new labels.
- Apply the label when creating the pull request, as in `gh pr create --label feature`, and state the chosen label when reporting the pull request.
- When a change mixes several intents, label it by the one that motivates it. When no label clearly fits, ask the user instead of guessing.

## Change the schema with migrations

- Generate every migration with `make migration` and apply it with `make migrate`; do not write migration classes or their version names by hand.
- Never edit a migration that has already been applied or merged into `main`. Correct it with a new migration.
- Make `down()` restore the previous schema without losing data or breaking constraints. When that is not possible, call `throwIrreversibleMigrationException()` with the reason instead of writing an unsafe rollback.

## Respect the project boundaries

- Do not change `.env` or `.env.test` without the user's approval: both are versioned and shared. Put local values in `.env.local` or `.env.test.local`, which Git ignores.
- Do not edit generated or third-party files in `vendor/`, `var/`, or `build/`.
- Ask the user before adding, removing, or upgrading a Composer dependency, and change `composer.json` and `composer.lock` only through Composer.

## Write maintainable PHP

- Start every PHP file with `declare(strict_types=1);`.
- Give every method typed parameters and an explicit return type. Run PHPStan level 9 with `make phpstan`, which executes `vendor/bin/phpstan analyse --configuration=phpstan.neon --no-progress` in Docker.
- Spell enum cases in PascalCase, reserving SCREAMING_SNAKE_CASE for class constants. For string-backed enums, use SCREAMING_SNAKE_CASE values and keep each value consistent with its case's meaning. Ensure code resolving external strings handles unsupported values, since `from()` raises `ValueError` when no case matches.
- Let each custom exception own its message instead of receiving it from the caller. Store a fixed message in a `public const string MESSAGE` and pass it to the parent constructor. When the message needs values, store it in a `public const string MESSAGE_TEMPLATE` with `sprintf` placeholders, and build it in the constructor from typed parameters. Tests reference these constants instead of repeating the text.
- Keep methods focused. When a method accumulates distinct steps, move them into small, semantically named methods; place each responsibility where it belongs rather than adding abstractions without a need.
- Use descriptive variable names longer than three characters; avoid abbreviations that hide what a value represents.
- Do not write code comments. Make the code explain itself through names, small methods, value objects, and types, and let tests document the behavior. If code needs a comment to be understood, rename, extract, or introduce a type instead.
- Add PHPDoc only when it gives PHPStan type information that native types cannot express, such as array shapes, `list<...>`, or generics. Never repeat a native type or describe a method in prose.
- Record the reason behind a decision in the commit body or the related spec under `docs/specs/`, not in the code.
- End PHP files with a blank line.
