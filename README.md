# php-graphql

A small, fluent query builder for hand-writing [GraphQL](https://graphql.org/) query documents in PHP — no code generation, no schema introspection, just a lightweight object API for assembling query strings and their variables payload.

## Documentation

- [QUICKSTART.md](QUICKSTART.md) — install the package and send your first query in a couple of minutes
- [TUTORIAL.md](TUTORIAL.md) — a guided, step-by-step walkthrough of every concept in the library
- [CHEATSHEET.md](CHEATSHEET.md) — terse, skimmable reference of every class and method
- [EXAMPLES.md](EXAMPLES.md) — a gallery of self-contained, copy-pasteable recipes
- [CONTRIBUTING.md](CONTRIBUTING.md) — how to set up the project, run the tests, and submit changes
- [CHANGELOG.md](CHANGELOG.md) — a history of notable changes to the project
- [LICENSE](LICENSE) — Apache License 2.0

## Requirements

- PHP 8.2 or later

## Installation

```bash
composer require joetjen/graphql
```

## Quick start

```php
use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLVariable;

$document = GraphQL::create()->query('GetUser', function ($query) {
    $query->select('user', function ($user) {
        $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
        $user->select('name');
        $user->select('email');
    });
});

echo $document->toString();
// query GetUser($id:Int){user(id:$id){name,email}}

print_r($document->variables());
// ['id' => 42]
```

The two return values map directly onto a standard GraphQL HTTP request body:

```php
$payload = json_encode([
    'query'     => $document->toString(),
    'variables' => $document->variables(),
]);
```

See [QUICKSTART.md](QUICKSTART.md) for the full round trip (including sending the request), or [TUTORIAL.md](TUTORIAL.md) for a deeper introduction to aliases, arguments, and variables.

## Development

```bash
composer install
composer test
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for coding standards and how to submit changes.

## License

Released under the [Apache License 2.0](LICENSE).
