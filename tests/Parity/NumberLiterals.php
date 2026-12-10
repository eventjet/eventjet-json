<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Parity;

use Eventjet\Json\Test\Parity\Reference\PhpStanNumber;

use function count;
use function in_array;
use function is_finite;
use function is_float;
use function is_int;
use function preg_match;
use function sprintf;
use function var_export;

/**
 * Checks the number literals of a type. The decoder deliberately rejects the literals that PHP cannot read as written,
 * and range bounds that are not integers, as documented in docs/types.md. Every other literal must have the value that
 * PHPStan gives it.
 *
 * @internal
 */
final class NumberLiterals
{
    /** Returns why the decoder deliberately rejects a literal, or null if it must read it like PHPStan. */
    public static function rejection(PhpStanNumber $number): string|null
    {
        $notOctal = preg_match('/\A[+-]?0[0-9]*[89]/', $number->literal) === 1;
        return match (true) {
            is_int($number->value) && $notOctal => 'an integer with a leading zero and the digit 8 or 9',
            is_int($number->value) && (string) $number->value !== $number->parserSpelling
                => 'an integer beyond PHP\'s range',
            is_float($number->value) && !is_finite($number->value) => 'a float that does not fit',
            $number->bound && is_float($number->value) => 'a range bound that is not an integer',
            default => null,
        };
    }

    /** @param list<PhpStanNumber> $numbers */
    public static function rejectsAny(array $numbers): bool
    {
        foreach ($numbers as $number) {
            $reason = self::rejection($number);
            if ($reason !== null) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns the differences between how the decoder reads the number literals of a type and how PHPStan reads them,
     * apart from the deliberate rejections. The second value counts the deliberate rejections.
     *
     * @param string|null $unsupported The number that makes the decoder reject the type.
     * @param list<PhpStanNumber> $numbers The literals that PHPStan reads in the type.
     * @return array{list<string>, int}
     */
    public static function differences(string|null $unsupported, array $numbers): array
    {
        $differences = [];
        $rejected = [];
        foreach ($numbers as $number) {
            $reason = self::rejection($number);
            $value = DecoderNumber::value($number);
            if ($reason !== null) {
                $rejected[] = $number->literal;
            }
            $expected = $reason === null ? $number->value : null;
            if ($value !== $expected) {
                $differences[] = sprintf(
                    'number %s%s: PHPStan %s, decoder %s, expected %s',
                    $number->literal,
                    $number->bound ? ' as a range bound' : '',
                    var_export($number->value, return: true),
                    var_export($value, return: true),
                    $reason === null ? var_export($expected, return: true) : 'a rejection of ' . $reason,
                );
            }
        }
        $consistent = $unsupported === null ? $rejected === [] : in_array($unsupported, $rejected, strict: true);
        if (!$consistent) {
            $differences[] = sprintf(
                'the decoder finds the unsupported number %s, where the rejected numbers are %s',
                var_export($unsupported, return: true),
                TypeDescription::json($rejected),
            );
        }
        return [$differences, count($rejected)];
    }
}
