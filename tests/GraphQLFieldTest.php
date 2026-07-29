<?php

declare(strict_types=1);

namespace JOetjen\GraphQL\Tests;

use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLField;
use PHPUnit\Framework\TestCase;

final class GraphQLFieldTest extends TestCase
{
    public function testFieldWithNoNameRendersEmptyString(): void
    {
        $field = new GraphQLField(null);

        self::assertSame('', $field->toString());
    }

    public function testFieldWithNameRendersItsName(): void
    {
        $field = new GraphQLField('user');

        self::assertSame('user', $field->toString());
    }

    public function testAliasIsRenderedBeforeTheFieldName(): void
    {
        $field = (new GraphQLField('user'))->alias('u');

        self::assertSame('u:user', $field->toString());
    }

    public function testAliasReturnsSameInstanceForChaining(): void
    {
        $field = new GraphQLField('user');

        self::assertSame($field, $field->alias('u'));
    }

    public function testSelectAddsAChildFieldByName(): void
    {
        $field = new GraphQLField('user');
        $field->select('name');

        self::assertSame('user{name}', $field->toString());
    }

    public function testSelectAddsMultipleChildFieldsInOrder(): void
    {
        $field = new GraphQLField('user');
        $field->select('name');
        $field->select('email');

        self::assertSame('user{name,email}', $field->toString());
    }

    public function testSelectPassesTheChildFieldToTheCallback(): void
    {
        $field = new GraphQLField('user');
        $field->select('posts', function (GraphQLField $posts): void {
            $posts->alias('p');
            $posts->select('title');
        });

        self::assertSame('user{p:posts{title}}', $field->toString());
    }

    public function testSelectAcceptsACallbackOnlyForAnAnonymousChild(): void
    {
        $field = new GraphQLField(null);
        $field->select(function (GraphQLField $child): void {
            $child->select('name');
        });

        self::assertSame('{{name}}', $field->toString());
    }

    public function testSelectReturnsSameInstanceForChaining(): void
    {
        $field = new GraphQLField('user');

        self::assertSame($field, $field->select('name'));
    }

    public function testArgumentIsRenderedInParentheses(): void
    {
        $field = new GraphQLField('user');
        $field->argument('id', '42');

        self::assertSame('user(id:"42")', $field->toString());
    }

    public function testMultipleArgumentsAreCommaSeparatedInInsertionOrder(): void
    {
        $field = new GraphQLField('posts');
        $field->argument('limit', 10, GraphQL::INT);
        $field->argument('offset', 0, GraphQL::INT);

        self::assertSame('posts(limit:10,offset:0)', $field->toString());
    }

    public function testArgumentWithSameNameOverwritesThePreviousOne(): void
    {
        $field = new GraphQLField('posts');
        $field->argument('limit', 10, GraphQL::INT);
        $field->argument('limit', 20, GraphQL::INT);

        self::assertSame('posts(limit:20)', $field->toString());
    }

    public function testArgumentWithNullValueIsOmittedFromOutput(): void
    {
        $field = new GraphQLField('posts');
        $field->argument('after', null, GraphQL::STRING);
        $field->argument('limit', 10, GraphQL::INT);

        self::assertSame('posts(limit:10)', $field->toString());
    }

    public function testAllArgumentsNullStillProducesEmptyParentheses(): void
    {
        // The argument list is present as soon as one argument was added,
        // regardless of whether its rendered value ends up empty.
        $field = new GraphQLField('posts');
        $field->argument('after', null, GraphQL::STRING);

        self::assertSame('posts()', $field->toString());
    }

    public function testArgumentReturnsSameInstanceForChaining(): void
    {
        $field = new GraphQLField('user');

        self::assertSame($field, $field->argument('id', '1'));
    }

    public function testFieldWithAliasArgumentsAndChildren(): void
    {
        $field = new GraphQLField('user');
        $field->alias('u');
        $field->argument('id', '42');
        $field->select('name');
        $field->select('email');

        self::assertSame('u:user(id:"42"){name,email}', $field->toString());
    }

    public function testDeeplyNestedSelections(): void
    {
        $field = new GraphQLField('a');
        $field->select('b', function (GraphQLField $b): void {
            $b->select('c', function (GraphQLField $c): void {
                $c->select('d');
            });
        });

        self::assertSame('a{b{c{d}}}', $field->toString());
    }
}
