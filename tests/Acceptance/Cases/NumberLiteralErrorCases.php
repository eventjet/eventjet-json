<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;
use RuntimeException;

use function array_map;
use function sprintf;
use function str_repeat;
use function str_replace;

use const PHP_INT_MAX;

/**
 * Number literals that PHP cannot read as written are rejected wherever they appear, as are integer range bounds that
 * are not integers.
 *
 * @internal
 */
final class NumberLiteralErrorCases
{
    /**
     * @return iterable<string, array{string, class-string, string, DecodeErrorKind}>
     * @throws RuntimeException
     */
    public static function errors(): iterable
    {
        foreach (self::declarations() as [$native, $declaration, $literal]) {
            foreach (['param', 'var'] as $tag) {
                yield 'unsupported number literal ' . $declaration . ' in ' . $tag => self::error(
                    $native,
                    $declaration,
                    $tag,
                    $literal,
                );
            }
        }
    }

    /**
     * @return array{string, class-string, string, DecodeErrorKind}
     * @throws RuntimeException
     */
    public static function error(string $native, string $declaration, string $tag, string $literal): array
    {
        $class = CollectionDeclarationFixture::create($native, $declaration, $tag);
        return [
            '{}',
            $class,
            'Could not create '
                . $class
                . ' from the JSON object: Field value uses unsupported number literal '
                . str_replace('_', replace: '', subject: $literal)
                . '. Use an integer that PHP reads as written and that fits its integer range, or a finite float that is not an integer range bound.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
    }

    /** Pairs of a native type and a declaration with `%s` where the literal goes. */
    private const array LITERAL_DECLARATIONS = [
        ['int',       '%s'],
        ['array',     'list<%s>'],
        ['array',     "list<'a'|%s>"],
        ['array',     'non-empty-array<string, list<int|%s>>'],
        ['array',     'array{int, %s}'],
        ['array|int', 'list<int>|%s'],
    ];

    private const array KEY_DECLARATIONS = [['array', 'array{%s: int}']];

    private const array BOUND_DECLARATIONS = [
        ['int',   'int<%s, max>'],
        ['int',   'int<min, %s>'],
        ['?int',  'int<0, %s>|null'],
        ['array', 'list<int<%s, 10>>'],
    ];

    /** @return iterable<array{string, string, string}> */
    private static function declarations(): iterable
    {
        $unsigned = [
            '089',
            '09',
            '0_8',
            '0x8000000000000001',
            '0B1' . str_repeat('0', times: 64),
            '0o1000000000000000000001',
        ];
        $integers = [
            ...$unsigned,
            ...array_map(static fn(string $integer): string => '-' . $integer, $unsigned),
            ...array_map(static fn(string $integer): string => '+' . $integer, $unsigned),
            '01000000000000000000001',
            (string) PHP_INT_MAX . '0',
            '9223372036854775808',
            ...self::integerSpellingsBeyondRange(),
        ];
        $groups = [
            [self::LITERAL_DECLARATIONS, [...$integers, '1e999', '-1E999', '1_0e99_9', '.1e999']],
            [self::KEY_DECLARATIONS, $integers],
            [self::BOUND_DECLARATIONS, ['089', '0x8000000000000000', '1.5', '-1e3', '99999999999999999999', '1e999']],
        ];
        foreach ($groups as [$declarations, $literals]) {
            foreach ($literals as $literal) {
                foreach ($declarations as [$native, $declaration]) {
                    yield [$native, sprintf($declaration, $literal), $literal];
                }
            }
        }
    }

    /** @return list<string> */
    private static function integerSpellingsBeyondRange(): array
    {
        $spellings = [];
        foreach (new IntegerSpellings()->generate(perBase: 10) as [$spelling, $value]) {
            if ($value !== null) {
                continue;
            }
            $spellings[] = $spelling;
        }
        return $spellings;
    }
}
