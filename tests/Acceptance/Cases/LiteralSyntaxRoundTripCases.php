<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\Test\Acceptance\Fixtures\ExtendedLiteralFields;
use Eventjet\Json\Test\Acceptance\Fixtures\StringBackedStatus;
use ReflectionException;
use RuntimeException;

use const PHP_INT_MAX;
use const PHP_INT_MIN;

/** @internal */
final class LiteralSyntaxRoundTripCases
{
    /**
     * @return iterable<string, array{object}>
     * @throws ReflectionException
     * @throws RuntimeException
     */
    public static function objects(): iterable
    {
        foreach ([...self::values(), ...self::numericValues()] as $index => [$declaration, $native, $value]) {
            foreach (['param', 'var'] as $tag) {
                yield 'literal syntax ' . $index . ' ' . $declaration . ' in ' . $tag =>
                    [CollectionDeclarationFixture::object($native, $declaration, $tag, $value)];
                yield 'list literal syntax ' . $index . ' ' . $declaration . ' in ' . $tag =>
                    [CollectionDeclarationFixture::object('array', 'list<' . $declaration . '>', $tag, [$value])];
            }
        }
        yield from self::collectionUnions();
        foreach (['param', 'var'] as $tag) {
            yield 'integer shape keys of any base ' . $tag => [CollectionDeclarationFixture::object(
                'array',
                'array{0x0: int, 0b1: string}',
                $tag,
                [1, 'a'],
            )];
        }
    }

    /** @return list<array{string, string, string|int|float|bool|StringBackedStatus|null}> */
    private static function values(): array
    {
        return [
            ['null', 'null', null],
            ["'foo'|string", 'string', 'other'],
            ['int<0, 10>|string', 'int|string', 5],
            ['float|3.0', 'float', 4.0],
            ['\\' . ExtendedLiteralFields::class . '::NUMBER|43', 'int', 43],
            ['43|\\' . ExtendedLiteralFields::class . '::NUMBER', 'int', 43],
            ['\\' . StringBackedStatus::class . "|'other'", '\\' . StringBackedStatus::class . '|string', 'other'],
            ['\\' . ExtendedLiteralFields::class . '::CLASS', 'string', ExtendedLiteralFields::class],
            ['namespace\\ArrayObject::class', 'string', 'ArrayObject'],
            [
                '\\' . StringBackedStatus::class . '|\\' . StringBackedStatus::class . '::Ready',
                '\\' . StringBackedStatus::class,
                StringBackedStatus::Pending,
            ],
            ["'foo'", 'string', 'foo'],
            ['"foo"', 'string', 'foo'],
            ["'it\\'s'", 'string', "it's"],
            ['"a\\"b"', 'string', 'a"b'],
            ["'back\\\\slash'", 'string', 'back\\slash'],
            ['"\\n"', 'string', "\n"],
            ["'\\n'", 'string', '\n'],
            ['"\\x41"', 'string', 'A'],
            ['"\\101"', 'string', 'A'],
            ['"\\u{1f600}"', 'string', "\u{1f600}"],
            ['"\\u{20ac}"', 'string', "\u{20ac}"],
            ['"\\q"', 'string', '\q'],
            ['"$literal"', 'string', '$literal'],
            ['"\\$literal"', 'string', '\\$literal'],
            ["'foo@bar'", 'string', 'foo@bar'],
            ['"hello @var world"', 'string', 'hello @var world'],
            ['"\\r\\t\\f\\v\\e"', 'string', "\r\t\f\v\e"],
            ['"\\0"', 'string', "\0"],
        ];
    }

    /** @return list<array{string, string, string|int|float|StringBackedStatus}> */
    private static function numericValues(): array
    {
        return [
            ['0', 'int', 0],
            ['-0', 'int', 0],
            ['+4_2', 'int', 42],
            ['-42', 'int', -42],
            ['1_000_000', 'int', 1_000_000],
            [(string) PHP_INT_MIN, 'int', PHP_INT_MIN],
            [(string) PHP_INT_MAX, 'int', PHP_INT_MAX],
            ['0x2A', 'int', 42],
            ['-0b10_1010', 'int', -42],
            ['+0O52', 'int', 42],
            ['052', 'int', 42],
            ['00', 'int', 0],
            ['0x7FFF_FFFF_FFFF_FFFF', 'int', PHP_INT_MAX],
            ['-0x8000000000000000', 'int', PHP_INT_MIN],
            ['0x2a|0b1', 'int', 1],
            ['int<+5, 0x10>', 'int', 7],
            ['3.0', 'float', 3.0],
            ['int<-5, 1_0>', 'int', -5],
            ['int<min, -0>|1', 'int', 1],
            ['3.0|42', 'float|int', 3.0],
            ['.5', 'float', 0.5],
            ['1.', 'float', 1.0],
            ['-1.5e2', 'float', -150.0],
            ['1_2.5e+1', 'float', 125.0],
            ['1E3', 'float', 1000.0],
            ['007.5', 'float', 7.5],
            ['+.5e-1', 'float', 0.05],
            ['PHP_INT_MAX', 'int', PHP_INT_MAX],
            ['\\PHP_INT_MIN', 'int', PHP_INT_MIN],
            ['\\' . ExtendedLiteralFields::class . '::NUMBER', 'int', 42],
            ['\\' . ExtendedLiteralFields::class . '::class', 'string', ExtendedLiteralFields::class],
            ['\\' . StringBackedStatus::class . '::Ready', '\\' . StringBackedStatus::class, StringBackedStatus::Ready],
            [
                '\\' . StringBackedStatus::class . "::Ready|'pending'",
                '\\' . StringBackedStatus::class . '|string',
                'pending',
            ],
            [
                '\\' . StringBackedStatus::class . "::Ready|'pending'",
                '\\' . StringBackedStatus::class . '|string',
                StringBackedStatus::Ready,
            ],
            ...self::integerSpellings(),
        ];
    }

    /** @return list<array{string, string, int}> */
    private static function integerSpellings(): array
    {
        $values = [];
        foreach (new IntegerSpellings()->generate(perBase: 10) as [$spelling, $value]) {
            if ($value === null) {
                continue;
            }
            $values[] = [$spelling, 'int', $value];
        }
        return $values;
    }

    /**
     * @return iterable<string, array{object}>
     * @throws ReflectionException
     * @throws RuntimeException
     */
    private static function collectionUnions(): iterable
    {
        foreach (['param', 'var'] as $tag) {
            foreach ([true, false] as $boolean) {
                $name = $boolean ? 'true' : 'false';
                yield 'collection union with native ' . $name . ' ' . $tag => [CollectionDeclarationFixture::object(
                    'array|' . $name,
                    'list<42>|' . $name,
                    $tag,
                    $boolean,
                )];
            }
            yield 'collection field union with literal string ' . $tag => [CollectionDeclarationFixture::object(
                'array|string',
                "list<42>|'foo'",
                $tag,
                'foo',
            )];
            yield 'collection field union with constant ' . $tag => [CollectionDeclarationFixture::object(
                'array|int',
                'list<42>|\\' . ExtendedLiteralFields::class . '::NUMBER',
                $tag,
                42,
            )];
            yield 'collection field union with literal booleans ' . $tag => [CollectionDeclarationFixture::object(
                'array|bool',
                'list<42>|true|false',
                $tag,
                true,
            )];
        }
        yield 'parenthesized literal union' => [CollectionDeclarationFixture::object(
            'array',
            "list<('foo'|42)>",
            'param',
            ['foo', 42],
        )];
    }
}
