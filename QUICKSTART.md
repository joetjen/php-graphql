# Quickstart

Get from "nothing installed" to "query sent" in a few minutes. For a deeper explanation of the concepts used here, see [TUTORIAL.md](TUTORIAL.md). For a full method-by-method reference, see [CHEATSHEET.md](CHEATSHEET.md).

## 1. Install

```bash
composer require joetjen/graphql
```

Requires PHP 8.2 or later.

## 2. Build a query

```php
<?php

require 'vendor/autoload.php';

use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLVariable;

$document = GraphQL::create()->query('GetUser', function ($query) {
    $query->select('user', function ($user) {
        $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
        $user->select('name');
        $user->select('email');
    });
});
```

`$document` now holds the whole query tree. Two things can be pulled out of it:

```php
echo $document->toString();
// query GetUser($id:Int){user(id:$id){name,email}}

print_r($document->variables());
// ['id' => 42]
```

## 3. Send the request

These two pieces are exactly what a GraphQL HTTP endpoint expects in the request body:

```php
$payload = json_encode([
    'query'     => $document->toString(),
    'variables' => $document->variables(),
]);

$context = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\nAccept: application/json",
        'content' => $payload,
    ],
]);

$response = file_get_contents('https://example.com/graphql', false, $context);
$result   = json_decode($response, true);
```

(Any HTTP client works here — Guzzle, cURL, Symfony HttpClient, etc. `php-graphql` only builds the `query` and `variables` values; sending them is up to you.)

## Where to go next

- [TUTORIAL.md](TUTORIAL.md) — aliases, arguments, variables, nested selections, and multiple operations, explained step by step
- [EXAMPLES.md](EXAMPLES.md) — copy-pasteable recipes for common query shapes
- [CHEATSHEET.md](CHEATSHEET.md) — every class and method at a glance
