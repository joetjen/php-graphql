<?php

declare(strict_types=1);

namespace JOetjen\GraphQL\Tests;

use JOetjen\GraphQL\GraphQLQueryOperation;
use PHPUnit\Framework\TestCase;

final class GraphQLQueryOperationTest extends TestCase
{
    public function testRendersAsAQueryOperation(): void
    {
        $operation = new GraphQLQueryOperation();
        $operation->select('viewer');

        self::assertSame('query{viewer}', $operation->toString());
    }

    public function testRendersWithNameWhenProvided(): void
    {
        $operation = new GraphQLQueryOperation('GetViewer');
        $operation->select('viewer');

        self::assertSame('query GetViewer{viewer}', $operation->toString());
    }

    public function testDefaultsToNoName(): void
    {
        $operation = new GraphQLQueryOperation();

        self::assertSame('query', $operation->toString());
    }
}
