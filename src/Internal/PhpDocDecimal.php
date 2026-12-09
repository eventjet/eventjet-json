<?php

declare(strict_types=1);

namespace Eventjet\Json\Internal;

use function array_reverse;
use function implode;
use function intval;
use function ltrim;
use function preg_match;
use function str_split;
use function str_starts_with;
use function strtolower;
use function substr;

/**
 * Names integers in decimal like phpdoc-parser 2.4.2 and later, which converts integer literals of any base and size.
 *
 * @internal
 */
final class PhpDocDecimal
{
    /**
     * Writes an integer token without digit separators as a decimal number of any size, like phpdoc-parser names it:
     * `0x1F`, `0b11111`, `0o37`, and `037` are `31`, and `+31` and `-0` are `31` and `0`.
     */
    public static function integer(string $integer): string
    {
        $sign = str_starts_with($integer, '-') ? '-' : '';
        $unsigned = ltrim($integer, characters: '+-');
        $prefix = strtolower(substr($unsigned, offset: 0, length: 2));
        $octal = preg_match('/\A0[0-7]*+\z/', $unsigned) === 1;
        $base = match (true) {
            $prefix === '0x' => 16,
            $prefix === '0b' => 2,
            $prefix === '0o', $octal => 8,
            default => 10,
        };
        $decimal = self::fromBase($unsigned, $base);
        return $decimal === '' ? '0' : $sign . $decimal;
    }

    /**
     * Converts the digits of a number in a base to decimal digits without leading zeros, and without the limits of
     * PHP's integers. A prefix such as `0x` reads as zeros, because its letter is no digit of the base.
     */
    private static function fromBase(string $digits, int $base): string
    {
        /** @var list<int> $decimal Least significant digit first. */
        $decimal = [];
        foreach (str_split($digits) as $digit) {
            $carry = intval($digit, $base);
            foreach ($decimal as $index => $value) {
                $product = ($value * $base) + $carry;
                $decimal[$index] = $product % 10;
                $carry = self::tens($product);
            }
            while ($carry > 0) {
                $decimal[] = $carry % 10;
                $carry = self::tens($carry);
            }
        }
        return implode('', array_reverse($decimal));
    }

    /** Returns how many whole tens a natural number has. */
    private static function tens(int $number): int
    {
        /** @var int The difference is a multiple of 10, so PHP divides it without a remainder. */
        return ($number - ($number % 10)) / 10;
    }
}
