<?php

declare(strict_types=1);

namespace JOetjen\GraphQL;

/**
 * The root of a GraphQL query document.
 *
 * A document is a sequence of one or more operations
 * ({@see GraphQLQueryOperation}, added via {@see self::query()}), rendered
 * back to back with no separator, e.g.:
 *
 * ```
 * query A{fieldA} query B{fieldB}
 * ```
 *
 * Build a document starting from {@see GraphQL::create()}:
 *
 * ```php
 * $document = GraphQL::create()->query('GetUser', function (GraphQLQueryOperation $query) {
 *     $query->select('user', function (GraphQLField $user) {
 *         $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
 *         $user->select('name');
 *     });
 * });
 *
 * $queryString = $document->toString();
 * $variables   = $document->variables();
 * ```
 *
 * Per the GraphQL specification, the document root itself cannot carry an
 * alias or literal arguments, so both {@see self::alias()} and
 * {@see self::argument()} are overridden here to reject those calls with a
 * {@see GraphQLException}.
 *
 * @package JOetjen\GraphQL
 */
class GraphQLDocument extends GraphQLField
{
    public function __construct()
    {
        parent::__construct(null);
    }

    /**
     * Adds a `query` operation to the document.
     *
     * The operation name may be omitted when only a configuration callback
     * is needed; pass the callback as the first argument in that case.
     *
     * @param string|callable|null $name The operation's name, or the
     *                                   configuration callback when the
     *                                   name is omitted.
     * @param callable|null        $func Optional callback invoked with the
     *                                   new {@see GraphQLQueryOperation} so
     *                                   its selection set and variables can
     *                                   be built up.
     *
     * @return $this
     */
    public function query(string|callable|null $name, ?callable $func = null): static
    {
        if (is_callable($name)) {
            $func = $name;
            $name = null;
        }

        $query = new GraphQLQueryOperation($name);

        if (is_callable($func)) {
            $func($query);
        }

        $this->add($query);

        return $this;
    }

    /**
     * The document root cannot carry an alias.
     *
     * @param string $alias
     *
     * @throws GraphQLException Always.
     */
    public function alias(string $alias): never
    {
        throw new GraphQLException('Queries cannot have an alias!');
    }

    /**
     * The document root cannot carry literal arguments.
     *
     * @param string $name
     * @param mixed  $value
     * @param string $type
     *
     * @throws GraphQLException Always.
     */
    public function argument(string $name, mixed $value, string $type = GraphQL::STRING): never
    {
        throw new GraphQLException('Queries cannot have an arguments, use variables instead!');
    }

    /**
     * Collects the runtime values of every {@see GraphQLVariable} used
     * anywhere in the document, ready to be sent as the "variables" object
     * of a GraphQL request payload alongside the string from
     * {@see self::toString()}.
     *
     * Variables with a `null` value are omitted from the result.
     *
     * @return array<string, mixed> Values keyed by variable name.
     */
    public function variables(): array
    {
        $variables = [];

        foreach ($this->_nodes as $node) {
            /** @var GraphQLField $node */
            $variables = array_merge($variables, $node->variables());
        }

        $values = [];

        foreach ($variables as $variable) {
            /** @var GraphQLVariable $variable */
            $values = array_merge($values, $variable->asArray());
        }

        return array_filter($values, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Renders every operation in the document back to back.
     */
    public function toString(): string
    {
        $gql = '';

        foreach ($this->_nodes as $node) {
            $gql .= $node->toString();
        }

        return $gql;
    }
}
