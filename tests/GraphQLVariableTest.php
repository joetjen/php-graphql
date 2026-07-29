<?php

declare(strict_types=1);

namespace JOetjen\GraphQL\Tests;

use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLVariable;
use PHPUnit\Framework\TestCase;

final class GraphQLVariableTest extends TestCase
{
    public function testToStringRendersNameAndType(): void
    {
        $variable = new GraphQLVariable('id', 42, GraphQL::INT);

        self::assertSame('$id:Int', $variable->toString());
    }

    public function testToStringWithCustomTypeName(): void
    {
        $variable = new GraphQLVariable('status', 'ACTIVE', 'StatusEnum');

        self::assertSame('$status:StatusEnum', $variable->toString());
    }

    public function testAsArrayCastsStringTypedValueToString(): void
    {
        $variable = new GraphQLVariable('name', 42, GraphQL::STRING);

        self::assertSame(['name' => '42'], $variable->asArray());
    }

    public function testAsArrayPreservesIntValueForNonStringType(): void
    {
        $variable = new GraphQLVariable('id', 42, GraphQL::INT);

        self::assertSame(['id' => 42], $variable->asArray());
    }

    public function testAsArrayPreservesBooleanValueForNonStringType(): void
    {
        $variable = new GraphQLVariable('active', true, GraphQL::BOOLEAN);

        self::assertSame(['active' => true], $variable->asArray());
    }

    public function testAsArrayPreservesArrayValueForNonStringType(): void
    {
        $variable = new GraphQLVariable('ids', [1, 2, 3], '[ID]');

        self::assertSame(['ids' => [1, 2, 3]], $variable->asArray());
    }

    public function testAsArrayKeepsNullValueAsNullRegardlessOfType(): void
    {
        $variable = new GraphQLVariable('id', null, GraphQL::INT);

        self::assertSame(['id' => null], $variable->asArray());
    }

    public function testAsArrayUsesTheVariableName(): void
    {
        $variable = new GraphQLVariable('userId', 7, GraphQL::INT);

        self::assertSame(['userId' => 7], $variable->asArray());
    }
}
