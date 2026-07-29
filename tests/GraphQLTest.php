<?php

declare(strict_types=1);

namespace JOetjen\GraphQL\Tests;

use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLDocument;
use PHPUnit\Framework\TestCase;

final class GraphQLTest extends TestCase
{
    public function testCreateReturnsAGraphQLDocument(): void
    {
        self::assertInstanceOf(GraphQLDocument::class, GraphQL::create());
    }

    public function testCreateReturnsAFreshEmptyDocumentEveryCall(): void
    {
        $first = GraphQL::create();
        $first->query('A');

        $second = GraphQL::create();

        self::assertSame('query A', $first->toString());
        self::assertSame('', $second->toString());
    }

    public function testScalarTypeConstants(): void
    {
        self::assertSame('Int', GraphQL::INT);
        self::assertSame('Float', GraphQL::FLOAT);
        self::assertSame('String', GraphQL::STRING);
        self::assertSame('Boolean', GraphQL::BOOLEAN);
        self::assertSame('ID', GraphQL::ID);
    }

    public function testQueryOperationTypeConstant(): void
    {
        self::assertSame('query', GraphQL::QUERY);
    }
}
