# Tutorial

This walks through every concept in `php-graphql`, building up a single example query step by step. If you just want working code to copy, see [EXAMPLES.md](EXAMPLES.md) or the terser [CHEATSHEET.md](CHEATSHEET.md).

Every snippet below assumes:

```php
use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLField;
use JOetjen\GraphQL\GraphQLVariable;
use JOetjen\GraphQL\GraphQLException;
```

## 1. Documents and operations

Every query starts with `GraphQL::create()`, which returns a `GraphQLDocument` — the root of the query tree. A document holds one or more **operations**, added with `query()`:

```php
$document = GraphQL::create();

$document->query('GetUser', function ($query) {
    // build the operation here
});
```

`query()` takes an optional name and an optional configuration callback. The callback receives a `GraphQLQueryOperation` that the rest of this tutorial builds on.

The name can be omitted entirely if you don't need one — pass the callback as the first (and only) argument instead:

```php
$document->query(function ($query) {
    $query->select('viewer');
});

echo $document->toString();
// query{viewer}
```

A document can hold more than one operation; they're rendered back to back with no separator:

```php
$document->query('First', function ($query) { $query->select('a'); });
$document->query('Second', function ($query) { $query->select('b'); });

echo $document->toString();
// query First{a}query Second{b}
```

Only `query` operations exist today (no `mutation` or `subscription`), but the internal `GraphQLOperation` base class is written so those could be added the same way in the future.

## 2. Fields and selections

Inside an operation — or inside any field — `select()` adds a child field to the selection set:

```php
$document->query('GetUser', function ($query) {
    $query->select('user', function ($user) {
        $user->select('name');
        $user->select('email');
    });
});

echo $document->toString();
// query GetUser{user{name,email}}
```

Just like `query()`, the field name can be omitted when only a configuration callback is needed. Fields nest arbitrarily deep — each callback receives a fresh `GraphQLField` that supports the exact same API (`select()`, `alias()`, `argument()`) as everything else in this tutorial:

```php
$user->select('posts', function ($posts) {
    $posts->select('comments', function ($comments) {
        $comments->select('author');
    });
});
// posts{comments{author}}
```

> **Watch out:** PHP considers a plain string "callable" if it names an existing function (e.g. `"strlen"`). If you called `$field->select('strlen')` intending a field literally named `strlen`, it would be misread as the `$func` callback instead of a field name. This is extremely unlikely to matter for real GraphQL field names, but it's the reason `select()`'s first argument is documented as accepting a callback in place of a name.

## 3. Aliases

An alias renders as `alias:fieldName` and is added with `alias()`:

```php
$user->alias('u');
$user->select('name');

echo $document->toString();
// ...u:user{name}...
```

Per the GraphQL specification, the document root and operations themselves cannot carry an alias — only fields can. Calling `alias()` on a document or an operation throws:

```php
try {
    $document->alias('doc');
} catch (GraphQLException $e) {
    echo $e->getMessage();
    // Queries cannot have an alias!
}
```

## 4. Literal arguments

`argument()` attaches a `name: value` pair to a field. The third parameter is the GraphQL scalar type, which controls whether the value is quoted; it defaults to `GraphQL::STRING`:

```php
$user->argument('id', '42');                        // id:"42"
$posts->argument('limit', 10, GraphQL::INT);         // limit:10
$posts->argument('active', true, GraphQL::BOOLEAN);  // active:1
```

Available constants: `GraphQL::INT`, `GraphQL::FLOAT`, `GraphQL::STRING`, `GraphQL::BOOLEAN`, `GraphQL::ID`. Custom scalar or enum type names can be passed as plain strings, e.g. `$field->argument('status', 'ACTIVE', 'StatusEnum')`.

Multiple arguments are rendered in the order they were added, comma-separated:

```php
$posts->argument('limit', 10, GraphQL::INT);
$posts->argument('offset', 0, GraphQL::INT);
// posts(limit:10,offset:0)
```

Adding an argument under a name that's already in use replaces the previous one — there's no need to remove an argument before changing it.

### Conditional arguments

An argument whose value is `null` renders as nothing, which makes it easy to build up optional filters without extra `if` branching at the call site:

```php
$user->argument('after', $cursor); // simply omitted whenever $cursor is null
```

Note that the parentheses themselves appear as soon as `argument()` has been called at all, even if every value ends up `null` and renders nothing inside them — a field with a single `null`-valued argument renders as `posts()`, not `posts`. If you want to avoid empty parentheses entirely, skip the `argument()` call rather than calling it with a `null` value.

### What arguments can't hold

Array and object values aren't supported as *literal* arguments — GraphQL's inline list/object literal syntax (`[1,2,3]`, `{key: "value"}`) isn't implemented by this builder. If you need to pass a list or an input object, use a variable instead (next section), which hands the structure to the request's `variables` payload where JSON encoding handles it correctly.

Arguments also cannot be added directly to the document root or to an operation:

```php
try {
    $document->argument('id', '1');
} catch (GraphQLException $e) {
    echo $e->getMessage();
    // Queries cannot have an arguments, use variables instead!
}
```

That error message is your cue to move to the next section.

## 5. Variables

Wrap a value in a `GraphQLVariable` to defer it to request time instead of inlining it into the query text — the recommended way to pass any value that comes from user input, since it sidesteps manual string escaping entirely and lets the same query string be reused across requests with different values.

```php
$user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
```

`GraphQLVariable` takes the same `(name, value, type)` shape as `argument()`. Every variable used anywhere in an operation's selection set is automatically collected into that operation's signature:

```php
echo $document->toString();
// query GetUser($id:Int){user(id:$id){...}}
```

To get the values back out for the request payload, call `variables()` on the *document* (not on individual fields):

```php
$document->variables();
// ['id' => 42]
```

A few details worth knowing:

- Variables typed as `GraphQL::STRING` are cast to `string` in the output of `variables()`; every other type (int, float, bool, array, ...) passes through unchanged, so JSON encoding produces the right shape.
- A variable whose value is `null` is *dropped* from `variables()` entirely, but is still declared in the operation signature (so the server sees `$id: Int` even if the client sends no value for it).
- If two variables anywhere in the same document share a name, whichever was encountered later (depth-first, in the order fields were built) wins — matching PHP's own `array_merge()` semantics. In practice, just don't reuse variable names for different values within one document.

## 6. Putting it together

```php
$document = GraphQL::create()->query('GetUser', function ($query) {
    $query->select('user', function ($user) {
        $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
        $user->alias('u');
        $user->select('name');
        $user->select('email');
        $user->select('posts', function ($posts) {
            $posts->argument('limit', 10, GraphQL::INT);
            $posts->select('title');
        });
    });
});

echo $document->toString();
// query GetUser($id:Int){u:user(id:$id){name,email,posts(limit:10){title}}}

print_r($document->variables());
// ['id' => 42]
```

## 7. Sending the request

`toString()` and `variables()` are the only two things a GraphQL HTTP endpoint needs:

```php
$payload = json_encode([
    'query'     => $document->toString(),
    'variables' => $document->variables(),
]);
```

See [QUICKSTART.md](QUICKSTART.md) for a complete, runnable HTTP example.

## Next steps

- [EXAMPLES.md](EXAMPLES.md) for more recipes (pagination, multiple operations, custom types, ...)
- [CHEATSHEET.md](CHEATSHEET.md) for a terse, complete API reference
