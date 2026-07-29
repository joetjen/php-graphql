# Cheatsheet

A terse, skimmable reference for every class and method. For explanations, see [TUTORIAL.md](TUTORIAL.md); for runnable recipes, see [EXAMPLES.md](EXAMPLES.md).

All classes live under the `JOetjen\GraphQL` namespace.

## Entry point

```php
GraphQL::create(): GraphQLDocument
```
Starts a new, empty document. Always the first call.

### Constants (`GraphQL`)

| Constant           | Value      |
| ------------------- | ----------- |
| `GraphQL::QUERY`    | `'query'`  |
| `GraphQL::INT`      | `'Int'`    |
| `GraphQL::FLOAT`    | `'Float'`  |
| `GraphQL::STRING`   | `'String'` |
| `GraphQL::BOOLEAN`  | `'Boolean'`|
| `GraphQL::ID`       | `'ID'`     |

Custom scalar/enum type names: pass any string, e.g. `'StatusEnum'`.

## `GraphQLDocument`

The document root, returned by `GraphQL::create()`.

| Method                                     | Returns             | Notes                                              |
| -------------------------------------------- | --------------------- | ----------------------------------------------------- |
| `query(string\|callable\|null $name, ?callable $func = null)` | `$this`              | Adds a `query` operation. Name optional.           |
| `toString()`                               | `string`             | Renders every operation, back to back.             |
| `variables()`                              | `array<string,mixed>`| Request-ready `name => value` map; `null`s dropped.|
| `alias(string $alias)`                     | *(throws)*           | Always throws `GraphQLException` — root has no alias. |
| `argument(...)`                            | *(throws)*           | Always throws `GraphQLException` — use variables.  |

## `GraphQLOperation` / `GraphQLQueryOperation`

`GraphQLQueryOperation` = `GraphQLOperation` fixed to `GraphQL::QUERY`. Created via `GraphQLDocument::query()`; not normally instantiated directly. Inherits everything from `GraphQLField` below except `alias()` and `argument()`, which always throw `GraphQLException` (operations declare inputs as variables, not arguments or aliases).

`toString()` renders: `<type>[ <name>][(<variable signature>)]{<selection set>}`.

## `GraphQLField`

A node in a selection set. `GraphQLDocument` and `GraphQLOperation` are themselves subclasses.

| Method                                              | Returns   | Notes                                                              |
| ------------------------------------------------------ | ----------- | ----------------------------------------------------------------------- |
| `new GraphQLField(?string $name)`                   | —         | `$name = null` for an unnamed node.                                 |
| `select(string\|callable\|null $name, ?callable $func = null)` | `$this`   | Adds a child field. Name optional (pass callback first instead).    |
| `alias(string $alias)`                              | `$this`   | Renders as `alias:name`.                                            |
| `argument(string $name, mixed $value, string $type = GraphQL::STRING)` | `$this`   | `null` value → argument omitted from output. Same name → overwritten.|
| `toString()`                                        | `string`  | Renders `[alias:]name[(args)][{children}]`.                         |

## `GraphQLArgument`

A single `name: value` pair, or a reference to a `GraphQLVariable`. Normally created for you by `GraphQLField::argument()`.

| Method                                                                 | Returns                | Notes                                        |
| ------------------------------------------------------------------------- | ------------------------- | ------------------------------------------------- |
| `new GraphQLArgument(string $name, mixed $value = null, string $type = GraphQL::STRING)` | —                       |                                               |
| `setValue(mixed $value)`                                               | `$this`                 |                                               |
| `setType(string $type)`                                                | `$this`                 |                                               |
| `variable()`                                                           | `?GraphQLVariable`      | The referenced variable, or `null` if literal. |
| `toString()`                                                           | `string`                | `name:"value"`, `name:value`, `name:$var`, or `''` if value is `null`. |

## `GraphQLVariable` (extends `GraphQLArgument`)

Used as the `$value` of an argument to defer it to request time.

```php
new GraphQLVariable(string $name, mixed $value = null, string $type = GraphQL::STRING)
```

| Method       | Returns              | Notes                                                              |
| -------------- | ----------------------- | ------------------------------------------------------------------------ |
| `toString()` | `string`              | `$name:Type` — used in the operation's variable signature.         |
| `asArray()`  | `array<string,mixed>`| `[name => value]`; `STRING`-typed values cast to `string`, others passed through, `null` stays `null`. |

## `GraphQLException` (extends `\Exception`)

Thrown by `alias()`/`argument()` on `GraphQLDocument` and `GraphQLOperation`. Catch it, or avoid triggering it by only calling those methods on `GraphQLField` instances returned from `select()`.

## Common one-liners

```php
GraphQL::create()->query('Name', fn ($q) => $q->select('field'));

$field->alias('a');
$field->argument('id', '42');
$field->argument('id', 42, GraphQL::INT);
$field->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));

$document->toString();     // the query string
$document->variables();    // the variables payload
```
