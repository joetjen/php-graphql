<?php

declare(strict_types=1);

namespace JOetjen\GraphQL;

/**
 * Base class for the top-level operations a GraphQL document can contain
 * (currently only {@see GraphQLQueryOperation}; mutation and subscription
 * support can be added the same way).
 *
 * An operation renders as its type keyword, an optional name, an optional
 * variable signature derived from every {@see GraphQLVariable} used
 * anywhere in its selection set, and the selection set itself, e.g.:
 *
 * ```
 * query GetUser($id:Int){user(id:$id){name}}
 * ```
 *
 * Per the GraphQL specification, operations cannot themselves carry an
 * alias or literal arguments — inputs to an operation are always declared
 * as variables — so both {@see self::alias()} and
 * {@see GraphQLField::argument()} are overridden here to reject those
 * calls with a {@see GraphQLException}.
 *
 * @package JOetjen\GraphQL
 */
class GraphQLOperation extends GraphQLField
{
    /** @var string The operation type keyword, e.g. {@see GraphQL::QUERY}. */
    protected string $_type;

    /**
     * @param string      $type The operation type keyword, e.g.
     *                          {@see GraphQL::QUERY}.
     * @param string|null $name The operation's optional name.
     */
    public function __construct(string $type, ?string $name = null)
    {
        parent::__construct($name);

        $this->_type = $type;
    }

    /**
     * Operations cannot carry an alias.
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
     * Operations cannot carry literal arguments; declare a
     * {@see GraphQLVariable} on a field instead, which is automatically
     * collected into the operation's variable signature.
     *
     * @param string     $name
     * @param mixed      $value
     * @param string     $type
     *
     * @throws GraphQLException Always.
     */
    public function argument(string $name, mixed $value, string $type = GraphQL::STRING): never
    {
        throw new GraphQLException('Queries cannot have an arguments, use variables instead!');
    }

    /**
     * Renders the operation type, optional name, variable signature (e.g.
     * `($id:Int)`), and selection set.
     */
    public function toString(): string
    {
        $this->_args = $this->variables();

        $gql = $this->_type;

        if ($this->_name !== null) {
            $gql .= ' ';
        }

        $gql .= parent::toString();

        return $gql;
    }
}
