<?php

declare(strict_types=1);

namespace Eventjet\Json\Internal;

use BackedEnum;

use function base_convert;
use function intval;
use function is_finite;
use function is_numeric;
use function ltrim;
use function str_starts_with;
use function strtolower;
use function strtr;
use function substr;

use const INF;

/**
 * A literal value in PHPDoc, such as `'draft'`, `42`, `true`, or a backed enum case. The name spells the literal in
 * union types and error messages.
 *
 * Numbers are no literals if PHP and every PHPStan version read them differently: PHPStan clamps integers beyond PHP's
 * range and reads `1e999` as infinity, and PHP rejects `089`. PHPStan before 2.4.0 reads `0x10` and `052` as 0 and 52,
 * but these are literals anyway; see docs/adr/0008-accept-integer-literals-of-any-base.md.
 *
 * @internal
 */
final readonly class PhpDocLiteral
{
    public function __construct(
        public string|int|float|bool|BackedEnum $value,
        public string $name,
    ) {}

    /** @param 'true'|'false' $name */
    public static function boolean(string $name): self
    {
        return new self($name === 'true', $name);
    }

    /** Reads a quoted string token. */
    public static function quoted(string $quoted): self
    {
        return self::string(PhpDocLiteralString::unescape($quoted), self::quote($quoted));
    }

    /** Reads a quoted string token that has no escapes. */
    public static function quotedWithoutEscapes(string $quoted): self
    {
        return self::string(substr($quoted, offset: 1, length: -1), self::quote($quoted));
    }

    /**
     * Returns a string literal, named with the given quote. Only backslashes and the quote are escaped.
     *
     * @param "'"|'"' $quote
     */
    public static function string(string $value, string $quote = "'"): self
    {
        return new self($value, $quote . strtr($value, ['\\' => '\\\\', $quote => '\\' . $quote]) . $quote);
    }

    /** @return "'"|'"' */
    private static function quote(string $quoted): string
    {
        return str_starts_with($quoted, '"') ? '"' : "'";
    }

    /**
     * Reads an integer token of any base without digit separators, which has digits after its sign and prefix. Returns
     * null if PHP rejects it, such as `089`, or if it is beyond PHP's range.
     */
    public static function integer(string $number): self|null
    {
        $unsigned = ltrim($number, characters: '+-');
        [$base, $digits] = match (strtolower(substr($unsigned, offset: 0, length: 2))) {
            '0x' => [16, substr($unsigned, offset: 2)],
            '0b' => [2, substr($unsigned, offset: 2)],
            '0o' => [8, substr($unsigned, offset: 2)],
            default => [str_starts_with($unsigned, '0') ? 8 : 10, $unsigned],
        };
        $value = intval(str_starts_with($number, '-') ? '-' . $digits : $digits, $base);
        $magnitude = ltrim((string) $value, characters: '-');
        // intval() stops at a digit beyond the base, such as the 8 in `089`, and clamps integers beyond PHP's range.
        // Either way the digits differ when written back. base_convert() writes back exactly the magnitudes intval()
        // returns in bases that are powers of two, but not in base 10.
        $written = $base === 10 ? $magnitude : base_convert($magnitude, from_base: 10, to_base: $base);
        return ltrim($written, characters: '0') === ltrim(strtolower($digits), characters: '0')
            ? new self($value, $number)
            : null;
    }

    /** Reads a float token without digit separators. Returns null unless it is a finite number. */
    public static function float(string $number): self|null
    {
        $value = is_numeric($number) ? (float) $number : INF;
        return is_finite($value) ? new self($value, $number) : null;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
