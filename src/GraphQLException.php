<?php

declare(strict_types=1);

namespace JOetjen\GraphQL;

/**
 * Raised when the query builder API is used in a way that would produce an
 * invalid GraphQL document.
 *
 * At the moment this is limited to two cases, both enforced by the GraphQL
 * specification itself:
 *
 * - Calling {@see GraphQLField::alias()} on the document root or on an
 *   operation ({@see GraphQLDocument}, {@see GraphQLOperation}), neither of
 *   which may carry an alias.
 * - Calling {@see GraphQLField::argument()} on the document root or on an
 *   operation; operations declare their inputs as variables
 *   ({@see GraphQLVariable}) instead of literal arguments.
 */
class GraphQLException extends \Exception
{
}
