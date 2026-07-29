<?php

declare(strict_types=1);

namespace JOetjen\GraphQL;

/**
 * Entry point of the query builder and namespace for its GraphQL scalar
 * type and operation type constants.
 *
 * A document is always started via {@see self::create()}:
 *
 * ```php
 * use JOetjen\GraphQL\GraphQL;
 * use JOetjen\GraphQL\GraphQLVariable;
 *
 * $document = GraphQL::create()->query('GetUser', function ($query) {
 *     $query->select('user', function ($user) {
 *         $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
 *         $user->alias('u');
 *         $user->select('name');
 *         $user->select('email');
 *     });
 * });
 *
 * echo $document->toString();
 * // query GetUser($id:Int){u:user(id:$id){name,email}}
 *
 * print_r($document->variables());
 * // ['id' => 42]
 * ```
 *
 * `GraphQL` itself extends {@see GraphQLField} purely so its scalar type
 * constants ({@see self::INT}, {@see self::STRING}, ...) sit next to the
 * builder API in the same class; there is normally no reason to build a
 * field selection set directly on a `GraphQL` instance — use
 * {@see self::create()} instead.
 *
 * @package JOetjen\GraphQL
 */
class GraphQL extends GraphQLField
{
    /** The `query` operation type keyword. */
    public const QUERY = 'query';

    /** The GraphQL `Int` scalar type. */
    public const INT = 'Int';

    /** The GraphQL `Float` scalar type. */
    public const FLOAT = 'Float';

    /** The GraphQL `String` scalar type. */
    public const STRING = 'String';

    /** The GraphQL `Boolean` scalar type. */
    public const BOOLEAN = 'Boolean';

    /** The GraphQL `ID` scalar type. */
    public const ID = 'ID';

    /**
     * Starts a new, empty GraphQL query document.
     *
     * @return GraphQLDocument
     */
    public static function create(): GraphQLDocument
    {
        return new GraphQLDocument();
    }
}
