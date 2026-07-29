<?php

declare(strict_types=1);

namespace JOetjen\GraphQL\Tests;

use JOetjen\GraphQL\GraphQLField;
use PHPUnit\Framework\TestCase;

/**
 * Confirms the library's native PHP 8 type declarations are actually
 * enforced, rather than silently accepting the wrong shape of input.
 */
final class TypeSafetyTest extends TestCase
{
    public function testArgumentNameMustBeAString(): void
    {
        $field = new GraphQLField('user');

        $this->expectException(\TypeError::class);

        /** @phpstan-ignore-next-line intentionally wrong type to prove strict_types enforcement */
        $field->argument(123, 'value');
    }

    public function testSelectNameMustBeStringCallableOrNull(): void
    {
        $field = new GraphQLField('user');

        $this->expectException(\TypeError::class);

        /** @phpstan-ignore-next-line intentionally wrong type to prove strict_types enforcement */
        $field->select(123);
    }

    public function testFieldNameAcceptsNull(): void
    {
        $field = new GraphQLField(null);

        self::assertSame('', $field->toString());
    }
}
