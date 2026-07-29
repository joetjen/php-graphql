<?php

declare(strict_types=1);

namespace JOetjen\GraphQL;

/**
 * A `query` operation, e.g. `query GetUser($id:Int){user(id:$id){name}}`.
 *
 * Created via {@see GraphQLDocument::query()}; there is normally no need to
 * instantiate this class directly.
 *
 * @package JOetjen\GraphQL
 */
class GraphQLQueryOperation extends GraphQLOperation
{
    /**
     * @param string|null $name The operation's optional name, e.g.
     *                          `"GetUser"`.
     */
    public function __construct(?string $name = null)
    {
        parent::__construct(GraphQL::QUERY, $name);
    }
}
