<?php

declare(strict_types=1);

namespace JOetjen\GraphQL\Tests;

use JOetjen\GraphQL\GraphQL;
use JOetjen\GraphQL\GraphQLDocument;
use JOetjen\GraphQL\GraphQLException;
use JOetjen\GraphQL\GraphQLField;
use JOetjen\GraphQL\GraphQLQueryOperation;
use JOetjen\GraphQL\GraphQLVariable;
use PHPUnit\Framework\TestCase;

final class GraphQLDocumentTest extends TestCase
{
    public function testEmptyDocumentRendersEmptyString(): void
    {
        $document = new GraphQLDocument();

        self::assertSame('', $document->toString());
    }

    public function testEmptyDocumentHasNoVariables(): void
    {
        $document = new GraphQLDocument();

        self::assertSame([], $document->variables());
    }

    public function testQueryAddsANamedOperation(): void
    {
        $document = new GraphQLDocument();
        $document->query('GetViewer', function (GraphQLQueryOperation $query): void {
            $query->select('viewer');
        });

        self::assertSame('query GetViewer{viewer}', $document->toString());
    }

    public function testQueryAcceptsACallbackOnlyForAnAnonymousOperation(): void
    {
        $document = new GraphQLDocument();
        $document->query(function (GraphQLQueryOperation $query): void {
            $query->select('viewer');
        });

        self::assertSame('query{viewer}', $document->toString());
    }

    public function testMultipleQueriesAreRenderedBackToBack(): void
    {
        $document = new GraphQLDocument();
        $document->query('First', function (GraphQLQueryOperation $query): void {
            $query->select('a');
        });
        $document->query('Second', function (GraphQLQueryOperation $query): void {
            $query->select('b');
        });

        self::assertSame('query First{a}query Second{b}', $document->toString());
    }

    public function testQueryReturnsSameInstanceForChaining(): void
    {
        $document = new GraphQLDocument();

        self::assertSame($document, $document->query('Q'));
    }

    public function testAliasThrowsGraphQLException(): void
    {
        $document = new GraphQLDocument();

        $this->expectException(GraphQLException::class);
        $this->expectExceptionMessage('Queries cannot have an alias!');

        $document->alias('doc');
    }

    public function testArgumentThrowsGraphQLException(): void
    {
        $document = new GraphQLDocument();

        $this->expectException(GraphQLException::class);
        $this->expectExceptionMessage('Queries cannot have an arguments, use variables instead!');

        $document->argument('id', '1');
    }

    public function testVariablesCollectsValuesFromNestedFields(): void
    {
        $document = new GraphQLDocument();
        $document->query('GetUser', function (GraphQLQueryOperation $query): void {
            $query->select('user', function (GraphQLField $user): void {
                $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
                $user->select('name');
            });
        });

        self::assertSame(['id' => 42], $document->variables());
    }

    public function testVariablesCastsStringTypedValues(): void
    {
        $document = new GraphQLDocument();
        $document->query('Search', function (GraphQLQueryOperation $query): void {
            $query->select('search', function (GraphQLField $search): void {
                $search->argument('term', new GraphQLVariable('term', 42, GraphQL::STRING));
            });
        });

        self::assertSame(['term' => '42'], $document->variables());
    }

    public function testVariablesOmitsVariablesWithANullValue(): void
    {
        $document = new GraphQLDocument();
        $document->query('GetUser', function (GraphQLQueryOperation $query): void {
            $query->select('user', function (GraphQLField $user): void {
                $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
                $user->argument('after', new GraphQLVariable('after', null, GraphQL::STRING));
            });
        });

        self::assertSame(['id' => 42], $document->variables());
    }

    public function testVariablesAreCollectedAcrossMultipleOperations(): void
    {
        $document = new GraphQLDocument();
        $document->query('First', function (GraphQLQueryOperation $query): void {
            $query->select('a', function (GraphQLField $a): void {
                $a->argument('x', new GraphQLVariable('x', 1, GraphQL::INT));
            });
        });
        $document->query('Second', function (GraphQLQueryOperation $query): void {
            $query->select('b', function (GraphQLField $b): void {
                $b->argument('y', new GraphQLVariable('y', 2, GraphQL::INT));
            });
        });

        self::assertSame(['x' => 1, 'y' => 2], $document->variables());
    }

    public function testFullDocumentRoundTrip(): void
    {
        $document = GraphQL::create()->query('GetUser', function (GraphQLQueryOperation $query): void {
            $query->select('user', function (GraphQLField $user): void {
                $user->argument('id', new GraphQLVariable('id', 42, GraphQL::INT));
                $user->alias('u');
                $user->select('name');
                $user->select('email');
                $user->select('posts', function (GraphQLField $posts): void {
                    $posts->argument('limit', 10, GraphQL::INT);
                    $posts->select('title');
                });
            });
        });

        self::assertSame(
            'query GetUser($id:Int){u:user(id:$id){name,email,posts(limit:10){title}}}',
            $document->toString()
        );
        self::assertSame(['id' => 42], $document->variables());
    }
}
