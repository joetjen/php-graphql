<?php

declare(strict_types=1);

namespace JOetjen\GraphQL;

/**
 * A named, typed GraphQL query variable, e.g. `$id: Int`.
 *
 * A `GraphQLVariable` doubles as both:
 *
 * - The *definition* used in an operation's signature, rendered by
 *   {@see self::toString()} as `$name:Type`.
 * - The *value holder* used to populate the request's "variables" payload,
 *   rendered by {@see self::asArray()} as `['name' => value]`.
 *
 * It is used as the value of a {@see GraphQLField} argument (see
 * {@see GraphQLField::argument()}) whenever a value should be supplied at
 * request time rather than inlined into the query text, which both keeps
 * the query string reusable across requests and avoids manual escaping of
 * user-supplied values.
 *
 * @package JOetjen\GraphQL
 */
class GraphQLVariable extends GraphQLArgument
{
    /**
     * Returns this variable's current value as a `name => value` pair,
     * suitable for merging into the "variables" object of a GraphQL
     * request payload (see {@see GraphQLDocument::variables()}).
     *
     * Values declared with {@see GraphQL::STRING} are cast to `string`;
     * every other type is passed through unchanged so that ints, floats,
     * bools, arrays and objects survive JSON encoding correctly. A `null`
     * value is preserved as `null` rather than cast.
     *
     * @return array<string, mixed> A single-element array keyed by the
     *                              variable's name.
     */
    public function asArray(): array
    {
        $value = $this->_value !== null
            ? ($this->_type === GraphQL::STRING ? (string) $this->_value : $this->_value)
            : null;

        return [
            $this->_name => $value,
        ];
    }

    /**
     * Renders the variable definition used in an operation's signature,
     * e.g. `$id:Int`.
     */
    public function toString(): string
    {
        return "\${$this->_name}:{$this->_type}";
    }
}
