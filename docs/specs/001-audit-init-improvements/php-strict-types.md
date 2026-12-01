# Strict Types in PHP

## Context

At the initiative baseline on `main`, 61 of 68 tracked PHP files lacked `declare(strict_types=1);`. The seven PHP files added for MySQL persistence already complied. The rule is documented in `AGENTS.md` and must be consistently applied to all maintained PHP files.

## Expected Behavior

Tracked PHP code consistently enables strict typing without changing logic, unrelated formatting, or application behavior.

## Out of Scope

- Changing method signatures, names, enums, or responsibilities.
- PHP files in `vendor/`, ignored local scripts, and generated artifacts.
- Configuring PHPStan; that work is specified in [`phpstan-level-9.md`](phpstan-level-9.md).

## Acceptance Criteria

- Given any of the 68 tracked PHP files, when this specification is implemented, then `declare(strict_types=1);` appears after `<?php` and before any namespace or executable statement.
- Given a file with an opening comment or namespace declaration, when the declaration is added, then valid PHP syntax and the file's existing style are preserved.
- Given the diff for this task, when it is reviewed, then strict-types declarations are the only functional changes and no files outside the tracked PHP inventory are modified.
- Given the project's Docker environment, when `make test` is run, then the test suite still passes.

## File Ownership and Order

This is the initial, sequential phase. It covers all 68 tracked PHP files in `src/`, `app/`, `tests/`, and `migrations/`; the 61 files missing the declaration are updated, and the seven already-compliant files remain unchanged. Complete this phase before either convention workstream begins.
