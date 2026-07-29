<?php

declare(strict_types=1);

namespace JOetjen\GraphQL\Tests;

use JOetjen\GraphQL\GraphQLException;
use PHPUnit\Framework\TestCase;

final class GraphQLExceptionTest extends TestCase
{
    public function testIsAnException(): void
    {
        self::assertInstanceOf(\Exception::class, new GraphQLException());
    }

    public function testCarriesACustomMessage(): void
    {
        $exception = new GraphQLException('Something went wrong');

        self::assertSame('Something went wrong', $exception->getMessage());
    }
}
