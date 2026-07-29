<?php

declare(strict_types=1);

namespace JOetjen\GraphQL\Tests;

use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLException;
use JOetjen\GraphQL\GraphQLField;
use JOetjen\GraphQL\GraphQLOperation;
use JOetjen\GraphQL\GraphQLVariable;
use PHPUnit\Framework\TestCase;

final class GraphQLOperationTest extends TestCase
{
    public function testUnnamedOperationRendersTypeOnly(): void
    {
        $operation = new GraphQLOperation(GraphQL::QUERY);
        $operation->select('viewer');

        self::assertSame('query{viewer}', $operation->toString());
    }

    public function testNamedOperationRendersTypeThenName(): void
    {
        $operation = new GraphQLOperation(GraphQL::QUERY, 'GetViewer');
        $operation->select('viewer');

        self::assertSame('query GetViewer{viewer}', $operation->toString());
    }

    public function testVariablesUsedInTheSelectionSetAreCollectedIntoTheSignature(): void
    {
        $operation = new GraphQLOperation(GraphQL::QUERY, 'GetUser');
        $operation->select('user', function (GraphQLField $user): void {
            $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
            $user->select('name');
        });

        self::assertSame('query GetUser($id:Int){user(id:$id){name}}', $operation->toString());
    }

    public function testMultipleVariablesAreCollectedFromNestedFields(): void
    {
        $operation = new GraphQLOperation(GraphQL::QUERY, 'Search');
        $operation->select('search', function (GraphQLField $search): void {
            $search->argument('term', new GraphQLVariable('term', 'ada', GraphQL::STRING));
            $search->select('results', function (GraphQLField $results): void {
                $results->argument('limit', new GraphQLVariable('limit', 10, GraphQL::INT));
                $results->select('title');
            });
        });

        self::assertSame(
            'query Search($term:String,$limit:Int){search(term:$term){results(limit:$limit){title}}}',
            $operation->toString()
        );
    }

    public function testOperationWithoutVariablesRendersNoSignature(): void
    {
        $operation = new GraphQLOperation(GraphQL::QUERY, 'GetViewer');
        $operation->select('viewer', function (GraphQLField $viewer): void {
            $viewer->argument('id', '1');
        });

        self::assertSame('query GetViewer{viewer(id:"1")}', $operation->toString());
    }

    public function testAliasThrowsGraphQLException(): void
    {
        $operation = new GraphQLOperation(GraphQL::QUERY);

        $this->expectException(GraphQLException::class);
        $this->expectExceptionMessage('Queries cannot have an alias!');

        $operation->alias('op');
    }

    public function testArgumentThrowsGraphQLException(): void
    {
        $operation = new GraphQLOperation(GraphQL::QUERY);

        $this->expectException(GraphQLException::class);
        $this->expectExceptionMessage('Queries cannot have an arguments, use variables instead!');

        $operation->argument('id', '1');
    }
}
