<?php

declare(strict_types=1);

namespace JOetjen\GraphQL;

/**
 * A single node in a GraphQL selection set, e.g. `user` in
 * `{ user { name } }`.
 *
 * A field may have:
 *
 * - An alias ({@see self::alias()}).
 * - Arguments ({@see self::argument()}).
 * - A nested selection set of child fields ({@see self::select()}).
 *
 * Documents and operations ({@see GraphQLDocument}, {@see GraphQLOperation})
 * are themselves `GraphQLField` subclasses, since a GraphQL query document
 * is really just a tree of fields with a couple of special nodes at the
 * root; the two subclasses override {@see self::alias()} and
 * {@see self::argument()} to forbid operations not permitted by the
 * specification at that level of the tree.
 *
 * @package JOetjen\GraphQL
 */
class GraphQLField
{
    /**
     * @var string|null The field's name, as it appears in the selection
     *                  set. `null` for the document root, which has no
     *                  name of its own.
     */
    protected ?string $_name;

    /** @var string|null The alias this field is rendered under, if any. */
    protected ?string $_alias = null;

    /** @var list<GraphQLField> The field's child selection set, in insertion order. */
    protected array $_nodes = [];

    /** @var array<string, GraphQLArgument> The field's arguments, keyed by name. */
    protected array $_args = [];

    /**
     * @param string|null $name The field's name. Pass `null` for nodes that
     *                          render no name of their own (used
     *                          internally by the document root).
     */
    public function __construct(?string $name)
    {
        $this->_name = $name;
    }

    /**
     * Adds a child field to this field's selection set.
     *
     * Usage:
     * ```php
     * $field->select('name');
     *
     * $field->select('posts', function (GraphQLField $posts) {
     *     $posts->argument('limit', 10, GraphQL::INT);
     *     $posts->select('title');
     * });
     * ```
     *
     * The field name may be omitted when only a configuration callback is
     * needed; pass the callback as the first argument in that case.
     *
     * Note: because PHP treats any string that names a callable (e.g. a
     * built-in function like `"strlen"`) as callable, a field name that
     * happens to collide with one would be misread as the `$func`
     * argument. This is extremely unlikely for real GraphQL field names,
     * but worth being aware of.
     *
     * @param string|callable|null $name The child field's name, or the
     *                                   configuration callback when the
     *                                   name is omitted.
     * @param callable|null        $func Optional callback invoked with the
     *                                   new {@see GraphQLField} so it can be
     *                                   aliased, given arguments, or given
     *                                   its own nested selection.
     *
     * @return $this
     */
    public function select(string|callable|null $name, ?callable $func = null): static
    {
        if (is_callable($name)) {
            $func = $name;
            $name = null;
        }

        $field = new GraphQLField($name);

        if (is_callable($func)) {
            $func($field);
        }

        $this->add($field);

        return $this;
    }

    /**
     * Renders this field under an alias, e.g. `alias:fieldName`.
     *
     * @param string $alias
     *
     * @return $this
     */
    public function alias(string $alias): static
    {
        $this->_alias = $alias;

        return $this;
    }

    /**
     * Adds a literal (or variable-backed) argument to this field.
     *
     * Usage:
     * ```php
     * $field->argument('id', '42');
     * $field->argument('limit', 10, GraphQL::INT);
     * $field->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
     * ```
     *
     * Adding an argument under a name that was already used replaces the
     * previous argument.
     *
     * @param string                     $name  The argument's name.
     * @param mixed|GraphQLVariable|null $value The literal value, or a
     *                                          {@see GraphQLVariable} to
     *                                          defer the value to request
     *                                          time.
     * @param string                     $type  The GraphQL scalar type of
     *                                          the value; defaults to
     *                                          {@see GraphQL::STRING}.
     *
     * @return $this
     */
    public function argument(string $name, mixed $value, string $type = GraphQL::STRING): static
    {
        $this->_args[$name] = new GraphQLArgument($name, $value, $type);

        return $this;
    }

    /**
     * Appends a fully built child node to this field's selection set.
     *
     * @param GraphQLField $node
     *
     * @return $this
     */
    protected function add(GraphQLField $node): static
    {
        $this->_nodes[] = $node;

        return $this;
    }

    /**
     * Recursively collects every {@see GraphQLVariable} referenced by this
     * field's own arguments and by its descendants' arguments.
     *
     * Used by {@see GraphQLOperation::toString()} to build the operation's
     * variable signature (e.g. `query GetUser($id:Int)`) and by
     * {@see GraphQLDocument::variables()} to build the request's
     * "variables" payload.
     *
     * If two variables in different parts of the tree share the same name,
     * the one encountered later (in document order, depth-first) wins,
     * matching the last-write-wins semantics of PHP's `array_merge()`.
     *
     * @return array<string, GraphQLVariable> Variables keyed by name.
     */
    protected function variables(): array
    {
        $variables = [];

        foreach ($this->_args as $name => $arg) {
            $variable = $arg->variable();

            if ($variable !== null) {
                $variables[$name] = $variable;
            }
        }

        foreach ($this->_nodes as $node) {
            $variables = array_merge($variables, $node->variables());
        }

        return $variables;
    }

    /**
     * Renders this field, its alias and arguments, and its nested selection
     * set as a GraphQL query fragment, e.g. `alias:field(arg:"v"){child}`.
     *
     * Arguments and child fields whose own rendering is empty (for example,
     * an argument whose value is `null`) are omitted from the output.
     */
    public function toString(): string
    {
        $gql = '';

        if ($this->_name !== null) {
            if ($this->_alias !== null) {
                $gql .= "{$this->_alias}:";
            }

            $gql .= $this->_name;
        }

        if (!empty($this->_args)) {
            $vals = array_map(
                static fn (GraphQLArgument $arg): string => $arg->toString(),
                array_values($this->_args)
            );

            $gql .= '(' . implode(',', array_filter($vals)) . ')';
        }

        if (!empty($this->_nodes)) {
            $vals = array_map(
                static fn (GraphQLField $node): string => $node->toString(),
                $this->_nodes
            );

            $gql .= '{' . implode(',', array_filter($vals)) . '}';
        }

        return $gql;
    }
}
