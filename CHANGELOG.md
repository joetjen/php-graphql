# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- Licensed under the Apache License 2.0 (`Apache-2.0`); it was MIT.

## [0.1.0] - 2026-07-29

### Added

- PHPUnit 11 test suite (`composer test`): 71 tests / 83 assertions covering
  every class, including aliasing, argument rendering and quoting, variable
  collection, exception paths, and PHP 8 type enforcement.
- `LICENSE` file (MIT), matching the license already declared in
  `composer.json`.
- Full documentation set: `README.md` (rewritten as a concise entry point),
  `QUICKSTART.md`, `TUTORIAL.md`, `CHEATSHEET.md`, `EXAMPLES.md`,
  `CONTRIBUTING.md`, and this `CHANGELOG.md`, all cross-linked from the
  README.
- Detailed PHPDoc on every class and public method in `src/`.
- `phpunit.xml` configuration and `composer test` / `composer test:coverage`
  scripts.

### Changed

- **Breaking:** raised the minimum supported PHP version from `>=5.3` to
  `^8.2` in `composer.json`.
- Rewrote `src/` to use native PHP 8 type declarations (`declare(strict_types=1)`,
  typed properties/parameters/returns, covariant `never` return types on the
  methods that always throw). Output is unchanged and was verified
  byte-for-byte against the pre-refactor implementation.
- `.gitignore` now also excludes the PHPUnit cache.

## [0.0.1] - 2020-07-29

### Added

- Initial release of the fluent GraphQL query builder: `GraphQL`,
  `GraphQLDocument`, `GraphQLOperation`, `GraphQLQueryOperation`,
  `GraphQLField`, `GraphQLArgument`, `GraphQLVariable`, and
  `GraphQLException`.

[Unreleased]: https://github.com/joetjen/php-graphql/compare/0.1.0...HEAD
[0.1.0]: https://github.com/joetjen/php-graphql/compare/0.0.1...0.1.0
[0.0.1]: https://github.com/joetjen/php-graphql/releases/tag/0.0.1
