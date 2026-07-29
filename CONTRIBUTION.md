# Contributing

Thanks for considering a contribution to `php-graphql`. This is a small library, so the process is deliberately lightweight.

## Ways to contribute

- **Bug reports** — open an issue at the [issue tracker](https://github.com/joetjen/php-graphql/issues) with a minimal reproduction (the query-building code and the output you got vs. expected).
- **Feature requests** — open an issue describing the use case first, ideally before writing code, so the approach can be discussed. This is a small, focused query builder; features that would meaningfully grow its scope (e.g. full schema-aware validation) are likely out of scope.
- **Documentation fixes** — typos, unclear explanations, or missing examples in [README.md](README.md), [QUICKSTART.md](QUICKSTART.md), [TUTORIAL.md](TUTORIAL.md), [CHEATSHEET.md](CHEATSHEET.md), or [EXAMPLES.md](EXAMPLES.md) are all welcome as pull requests.
- **Pull requests** — for anything beyond a trivial fix, please open an issue first to make sure the change is wanted before investing time in it.

Notable changes should be added to the `[Unreleased]` section of [CHANGELOG.md](CHANGELOG.md), following the [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) format already used there.

## Development setup

```bash
git clone https://github.com/joetjen/php-graphql.git
cd php-graphql
composer install
```

Requires PHP 8.2 or later and Composer.

## Running the tests

```bash
composer test
```

This runs the full PHPUnit suite (`vendor/bin/phpunit`). All tests must pass before a pull request will be merged; `phpunit.xml` also fails the build on any warning, deprecation, or notice, so keep the source and tests free of those too.

For a coverage report (requires the `pcov` or `xdebug` extension):

```bash
composer test:coverage
```

## Coding standards

Follow the conventions already used throughout `src/`:

- `declare(strict_types=1)` at the top of every PHP file.
- Native PHP 8 type declarations on every property, parameter, and return type — no relying on PHPDoc alone for types PHP itself can express.
- PSR-4 autoloading (`JOetjen\GraphQL\` → `src/`, `JOetjen\GraphQL\Tests\` → `tests/`).
- A PHPDoc block on every class and public method explaining *why*, not just restating the signature — see the existing files for the expected level of detail.
- Tabs vs. spaces, brace placement, etc. follow [.editorconfig](.editorconfig); most editors pick this up automatically.
- New behavior needs new tests. Bug fixes should add a test that fails without the fix.

## Submitting a change

1. Fork the repository and create a branch off `master`.
2. Make your change, with tests, following the standards above.
3. Run `composer test` and make sure it's green.
4. Open a pull request describing what changed and why. Reference the related issue if there is one.

## Reporting a security issue

This library only builds query strings and a variables array from values you already control in your own PHP code — it does not parse untrusted GraphQL, execute network requests, or handle authentication. If you believe you've nonetheless found a security-relevant issue, please open an issue at the [issue tracker](https://github.com/joetjen/php-graphql/issues) describing it.
