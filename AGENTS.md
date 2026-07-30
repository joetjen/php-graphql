# AGENTS.md

Instructions for AI agents working in this PHP codebase.

## Communication

- Every response starts with the user's first name. Determine it from `git config user.name` (take the first name); if that's unavailable or ambiguous, ask once. Remember the answer for the rest of the session rather than re-deriving or re-asking.

## Before every commit

- Run `composer test` and make sure it passes. No exceptions.
- If static analysis (PHPStan, Psalm, PHP_CodeSniffer, etc.) is ever added to `composer.json`, run it too — currently none is configured, so `composer test` is the full gate.

## Tests

- Tests must stay current with behavior: a change to what code does needs its tests updated in the same commit, not "later" — a passing suite that no longer exercises real current behavior is worse than a failing one.
- Add tests for new behavior as you write it, not as a follow-up.
- Put new tests in the file that matches what you're touching (see `CONTRIBUTION.md` for the current mapping: configuration, parsing, getters, output, run-integration, exceptions). Add a new test file only when a change doesn't fit any existing one.
- `AbstractCLIRunIntegrationTest` exercises `run()` as a real child PHP process via `RunsCliProcess`, because `run()` calls `exit()` on error and for `-h`/`-V`. Follow that pattern for any new behavior that also calls `exit()` — don't try to test it in-process.
- Where inputs form a space bigger than a handful of examples usefully covers (parsers, encoders/decoders, merge/normalization logic, anything with an invariant that should hold for *all* inputs, not just the ones you thought of), prefer a property-based/fuzz-style test over enumerating more example cases by hand where practical. Use ordinary example-based tests for fixed, specific scenarios and regressions.
- If you're not sure whether something is a "real" behavior or an accidental quirk, write a test that pins down the current behavior either way and say so in the test name/comment, rather than silently "fixing" it.

## Documentation

- Treat every documentation surface touched by a change as part of that change, not optional polish — PHPDoc blocks, README, guides, changelog, code comments explaining non-obvious behavior. None of it is allowed to go stale.
- Every public class needs a class-level PHPDoc block. Every public method needs a `@param`/`@return`/`@throws`-annotated PHPDoc block.
- Inline PHPDoc in `src/` should explain *why* a piece of logic behaves the way it does when that's non-obvious (see the docblocks on `parseOption()` and `addArgument()` for the tone to aim for), not restate what a well-named method obviously does.
- Update PHPDoc whenever behavior changes — stale docs are worse than none.
- Keep external docs in sync with code changes in the same commit/PR: `README.md`, `QUICKSTART.md`, `TUTORIAL.md`, `CHEATSHEET.md`, `EXAMPLES.md`.
- Before documenting *any* example or claim about behavior, run it — this codebase has more than one place where the obvious reading of a method name or docblock doesn't match the actual implementation. Trust the running code over existing prose.
- Update `CHANGELOG.md` for every user-facing change, following [Keep a Changelog](https://keepachangelog.com/):
  - Add entries under `[Unreleased]` as you work.
  - Move them under a version heading on release, and remove the (now-empty) `[Unreleased]` section — a published release's changelog must not contain one.

## Coding style

- Follow `.editorconfig`. Note that it currently declares tab indentation for PHP files, but the existing files in `src/` and `tests/` are actually indented with two spaces — match the surrounding file's real indentation rather than the stale `.editorconfig` rule until that's reconciled.
- Keep PHP 7.4 compatible unless a discussion first agrees to raise the minimum version in `composer.json` (currently `^7.4 || ^8.0`).
- Prefer small, focused pull requests over broad refactors — this project is deliberately small and stable; the bar for changes is "clear improvement, well tested, well documented," not "adds a feature."

## Git workflow

- Use [git flow](https://nvie.com/posts/a-successful-git-branching-model/): `master` (releases), `develop` (integration), `feature/*`, `release/*`, `hotfix/*`, `support/*`.
- No direct commits to `master` or `develop`. Branch, then merge/PR back. Base pull requests on `develop` unless you're specifically preparing a release.
- Before starting work, check out onto a git flow branch (`feature/*`, `release/*`, `hotfix/*`, `support/*`) — never work directly on `develop`, unless explicitly told to.

## Commits

- Use [Conventional Commits](https://www.conventionalcommits.org/): `<type>[optional scope]: <description>`.
- Common types: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `chore`, `build`, `ci`.
- Breaking changes: `!` after type/scope, or a `BREAKING CHANGE:` footer.

## Versioning

- Use [Semantic Versioning](https://semver.org/): `MAJOR.MINOR.PATCH`.
- `MAJOR` — breaking changes. `MINOR` — backward-compatible features. `PATCH` — backward-compatible fixes.
- Tag naming has varied historically (`v0.0.1`/`v0.0.2`, then `0.0.3`/`0.0.4` without the `v` prefix) — match the changelog entry when tagging a release.
