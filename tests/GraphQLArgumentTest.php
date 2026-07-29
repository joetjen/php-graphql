<?php

declare(strict_types=1);

namespace JOetjen\GraphQL\Tests;

use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLArgument;
use JOetjen\GraphQL\GraphQLVariable;
use PHPUnit\Framework\TestCase;

final class GraphQLArgumentTest extends TestCase
{
    public function testNullValueRendersEmptyString(): void
    {
        $argument = new GraphQLArgument('id');

        self::assertSame('', $argument->toString());
    }

    public function testStringValueIsQuoted(): void
    {
        $argument = new GraphQLArgument('name', 'Ada');

        self::assertSame('name:"Ada"', $argument->toString());
    }

    public function testNonStringTypeIsRenderedUnquoted(): void
    {
        $argument = new GraphQLArgument('limit', 10, GraphQL::INT);

        self::assertSame('limit:10', $argument->toString());
    }

    public function testBooleanValueIsRenderedUnquoted(): void
    {
        $argument = new GraphQLArgument('active', true, GraphQL::BOOLEAN);

        self::assertSame('active:1', $argument->toString());
    }

    public function testFloatValueIsRenderedUnquoted(): void
    {
        $argument = new GraphQLArgument('score', 4.5, GraphQL::FLOAT);

        self::assertSame('score:4.5', $argument->toString());
    }

    public function testDefaultTypeIsString(): void
    {
        $argument = new GraphQLArgument('name', 'Ada');

        self::assertSame('name:"Ada"', $argument->toString());
    }

    public function testVariableValueRendersAsVariableReference(): void
    {
        $argument = new GraphQLArgument('id', new GraphQLVariable('userId', 1, GraphQL::INT));

        self::assertSame('id:$userId', $argument->toString());
    }

    public function testVariableReturnsNullForLiteralValue(): void
    {
        $argument = new GraphQLArgument('id', '42');

        self::assertNull($argument->variable());
    }

    public function testVariableReturnsNullWhenValueIsNull(): void
    {
        $argument = new GraphQLArgument('id');

        self::assertNull($argument->variable());
    }

    public function testVariableReturnsTheGraphQLVariableInstance(): void
    {
        $variable = new GraphQLVariable('userId', 1, GraphQL::INT);
        $argument = new GraphQLArgument('id', $variable);

        self::assertSame($variable, $argument->variable());
    }

    public function testSetValueIsFluentAndUpdatesValue(): void
    {
        $argument = new GraphQLArgument('id');

        $result = $argument->setValue('42');

        self::assertSame($argument, $result);
        self::assertSame('id:"42"', $argument->toString());
    }

    public function testSetTypeIsFluentAndUpdatesType(): void
    {
        $argument = new GraphQLArgument('limit', '10', GraphQL::STRING);

        $result = $argument->setType(GraphQL::INT);

        self::assertSame($argument, $result);
        self::assertSame('limit:10', $argument->toString());
    }

    public function testZeroValueIsNotTreatedAsNull(): void
    {
        $argument = new GraphQLArgument('offset', 0, GraphQL::INT);

        self::assertSame('offset:0', $argument->toString());
    }

    public function testEmptyStringValueIsNotTreatedAsNull(): void
    {
        $argument = new GraphQLArgument('search', '', GraphQL::STRING);

        self::assertSame('search:""', $argument->toString());
    }
}
