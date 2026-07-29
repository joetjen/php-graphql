<?php

declare(strict_types=1);

namespace JOetjen\GraphQL;

/**
 * A single `name: value` argument attached to a field, e.g. the `id` in
 * `user(id: "42")`.
 *
 * The value may either be a literal (string, int, float, bool, or any other
 * scalar that can be represented inline in a GraphQL document) or a
 * {@see GraphQLVariable}, in which case the argument is rendered as a
 * reference to that variable (e.g. `id: $id`) instead of a literal.
 *
 * Note: array and object values are not supported as literal arguments,
 * since GraphQL's inline list/object literal syntax is not implemented by
 * this builder. Pass such values through a {@see GraphQLVariable} and
 * supply the actual structure via the operation's variables payload
 * instead.
 *
 * @package JOetjen\GraphQL
 */
class GraphQLArgument
{
    /** @var string The argument's name, as it appears before the colon. */
    protected string $_name;

    /**
     * @var string The GraphQL type name used for a {@see GraphQLVariable}
     *             value (e.g. {@see GraphQL::INT}), and, for literal
     *             values, the marker that decides whether the value is
     *             rendered as a quoted string.
     */
    protected string $_type;

    /** @var mixed The argument's literal value, or a {@see GraphQLVariable}. */
    protected mixed $_value;

    /**
     * @param string                     $name  The argument's name.
     * @param mixed|GraphQLVariable|null $value The literal value, or a
     *                                          {@see GraphQLVariable} to
     *                                          reference a query variable
     *                                          instead. `null` renders no
     *                                          output at all (see
     *                                          {@see self::toString()}).
     * @param string                     $type  The GraphQL scalar type of
     *                                          the value. Defaults to
     *                                          {@see GraphQL::STRING}, which
     *                                          causes the value to be
     *                                          quoted; any other type is
     *                                          rendered unquoted.
     */
    public function __construct(string $name, mixed $value = null, string $type = GraphQL::STRING)
    {
        $this->_name = $name;

        $this->setValue($value);
        $this->setType($type);
    }

    /**
     * Replaces the argument's value.
     *
     * @param mixed|GraphQLVariable|null $value
     *
     * @return $this
     */
    public function setValue(mixed $value): static
    {
        $this->_value = $value;

        return $this;
    }

    /**
     * Returns the {@see GraphQLVariable} this argument references, if any.
     *
     * Used by the field/operation/document tree to collect the variables
     * that must be declared in the operation signature and reported in the
     * request's "variables" payload.
     *
     * @return GraphQLVariable|null The referenced variable, or `null` if
     *                              this argument holds a literal value.
     */
    public function variable(): ?GraphQLVariable
    {
        if ($this->_value instanceof GraphQLVariable) {
            return $this->_value;
        }

        return null;
    }

    /**
     * Replaces the argument's GraphQL scalar type.
     *
     * @param string $type
     *
     * @return $this
     */
    public function setType(string $type): static
    {
        $this->_type = $type;

        return $this;
    }

    /**
     * Renders this argument as it appears inside a field's argument list,
     * e.g. `id:"42"`, `limit:10`, or `id:$id` when the value is a variable.
     *
     * A `null` value renders as an empty string, which causes the argument
     * to be omitted entirely from the parent field's argument list (see
     * {@see GraphQLField::toString()}); this makes it possible to
     * conditionally build up arguments without extra branching at the call
     * site.
     */
    public function toString(): string
    {
        $gql = '';

        if ($this->_value !== null) {
            if ($this->_value instanceof GraphQLVariable) {
                $gql .= "{$this->_name}:\${$this->_value->_name}";
            } else {
                $gql .= "{$this->_name}:";

                if ($this->_type === GraphQL::STRING) {
                    $gql .= "\"{$this->_value}\"";
                } else {
                    $gql .= $this->_value;
                }
            }
        }

        return $gql;
    }
}
