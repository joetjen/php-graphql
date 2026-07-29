# Examples

Self-contained recipes for common query shapes. Each one is a complete, runnable snippet — assume this preamble throughout:

```php
require 'vendor/autoload.php';

use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLVariable;
```

For explanations of the concepts used below, see [TUTORIAL.md](TUTORIAL.md). For a terse method reference, see [CHEATSHEET.md](CHEATSHEET.md).

## A flat query

```php
$document = GraphQL::create()->query('Ping', function ($query) {
    $query->select('status');
});

echo $document->toString();
// query Ping{status}
```

## Aliased fields

Useful when requesting the same field twice with different arguments, or when the field name doesn't fit your PHP naming conventions:

```php
$document = GraphQL::create()->query('CompareUsers', function ($query) {
    $query->select('user', function ($user) {
        $user->alias('first');
        $user->argument('id', '1');
        $user->select('name');
    });
    $query->select('user', function ($user) {
        $user->alias('second');
        $user->argument('id', '2');
        $user->select('name');
    });
});

echo $document->toString();
// query CompareUsers{first:user(id:"1"){name},second:user(id:"2"){name}}
```

## Literal vs. variable arguments

```php
// Literal — baked into the query string.
$document = GraphQL::create()->query('GetUserLiteral', function ($query) {
    $query->select('user', function ($user) {
        $user->argument('id', '42');
        $user->select('name');
    });
});

echo $document->toString();
// query GetUserLiteral{user(id:"42"){name}}

// Variable — supplied separately at request time, reusable across requests.
$document = GraphQL::create()->query('GetUserByVariable', function ($query) {
    $query->select('user', function ($user) {
        $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
        $user->select('name');
    });
});

echo $document->toString();
// query GetUserByVariable($id:Int){user(id:$id){name}}
print_r($document->variables());
// ['id' => 42]
```

## Pagination-style nested arguments

```php
$document = GraphQL::create()->query('GetUserPosts', function ($query) {
    $query->select('user', function ($user) {
        $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
        $user->select('posts', function ($posts) {
            $posts->argument('first', new GraphQLVariable('first', 20, GraphQL::INT));
            $posts->argument('after', new GraphQLVariable('after', null, GraphQL::STRING));
            $posts->select('edges', function ($edges) {
                $edges->select('cursor');
                $edges->select('node', function ($node) {
                    $node->select('title');
                });
            });
        });
    });
});

echo $document->toString();
// query GetUserPosts($id:Int,$first:Int,$after:String){user(id:$id){posts(first:$first,after:$after){edges{cursor,node{title}}}}}

print_r($document->variables());
// ['id' => 42, 'first' => 20] — 'after' is dropped because its value is null,
// but it's still declared ($after:String) so the server sees it as unset.
```

## Multiple operations in one document

```php
$document = GraphQL::create();

$document->query('GetViewer', function ($query) {
    $query->select('viewer', function ($viewer) {
        $viewer->select('id');
    });
});

$document->query('GetSettings', function ($query) {
    $query->select('settings', function ($settings) {
        $settings->select('theme');
    });
});

echo $document->toString();
// query GetViewer{viewer{id}}query GetSettings{settings{theme}}
```

Send each operation's `toString()`/`variables()` pair separately per request — a single HTTP request executes one named operation from the document (pass `operationName` alongside `query`/`variables` if a server requires it).

## Conditionally including an argument

```php
function buildSearchQuery(?string $after): \JOetjen\GraphQL\GraphQLDocument
{
    return GraphQL::create()->query('Search', function ($query) use ($after) {
        $query->select('search', function ($search) use ($after) {
            $search->argument('term', 'graphql');
            $search->argument('after', $after); // omitted entirely when $after is null
            $search->select('results', function ($results) {
                $results->select('title');
            });
        });
    });
}

echo buildSearchQuery(null)->toString();
// query Search{search(term:"graphql"){results{title}}}

echo buildSearchQuery('cursor123')->toString();
// query Search{search(term:"graphql",after:"cursor123"){results{title}}}
```

## Custom scalar and enum types

Any string can be used as the type name for an argument or variable — it doesn't have to be one of the `GraphQL::*` constants:

```php
$document = GraphQL::create()->query('FilterOrders', function ($query) {
    $query->select('orders', function ($orders) {
        $orders->argument('status', new GraphQLVariable('status', 'SHIPPED', 'OrderStatus'));
        $orders->select('id');
    });
});

echo $document->toString();
// query FilterOrders($status:OrderStatus){orders(status:$status){id}}
print_r($document->variables());
// ['status' => 'SHIPPED']
```

## Full round trip with cURL

```php
$document = GraphQL::create()->query('GetUser', function ($query) {
    $query->select('user', function ($user) {
        $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
        $user->select('name');
        $user->select('email');
    });
});

$payload = json_encode([
    'query'     => $document->toString(),
    'variables' => $document->variables(),
]);

$ch = curl_init('https://example.com/graphql');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
]);

$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
print_r($result['data']['user'] ?? $result['errors']);
```

## Handling builder misuse

```php
use JOetjen\GraphQL\GraphQLException;

$document = GraphQL::create();

try {
    $document->argument('id', '1'); // the root can't carry arguments
} catch (GraphQLException $e) {
    echo $e->getMessage();
    // Queries cannot have an arguments, use variables instead!
}
```
