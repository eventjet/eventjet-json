<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Unit\Fixtures;

use Random\Engine\Mt19937;
use Random\Randomizer;

use function abs;
use function count;
use function sprintf;
use function strtoupper;
use function substr;

use const PHP_INT_MAX;
use const PHP_INT_MIN;

/**
 * Spells integers in every base, with every prefix, letter case, sign, and number of leading zeros that PHP allows, and
 * pairs each spelling with the integer it means, or with null if it is beyond PHP's range.
 *
 * @internal
 */
final readonly class IntegerSpellings
{
    private const string DIGITS = '0123456789abcdef';
    private const array FORMATS = [2 => '%b', 8 => '%o', 10 => '%u', 16 => '%x'];

    /** How many digits the magnitude of PHP_INT_MIN, 2^63, has in each base. */
    private const array MINIMUM_LENGTHS = [2 => 64, 8 => 22, 10 => 19, 16 => 16];

    /** @var array<2|8|10|16, non-empty-list<string>> */
    private const array PREFIXES = [2 => ['0b', '0B'], 8 => ['0o', '0O', '0'], 10 => [''], 16 => ['0x', '0X']];

    private Randomizer $random;

    public function __construct()
    {
        $this->random = new Randomizer(new Mt19937(20_261_209));
    }

    /** @return list<array{string, int|null}> */
    public function generate(int $perBase): array
    {
        $spellings = [];
        foreach (self::PREFIXES as $base => $prefixes) {
            $spell = fn(string $sign, string $digits): string => $sign . $this->spell($prefixes, $base, $digits);
            $minimum = self::magnitude(PHP_INT_MIN, $base);
            $spellings[] = [$spell('', self::magnitude(PHP_INT_MAX, $base)), PHP_INT_MAX];
            $spellings[] = [$spell('-', $minimum), PHP_INT_MIN];
            $spellings[] = [$spell($this->pick(['', '+']), $minimum), null];
            $spellings[] = [$spell('-', self::increment($minimum)), null];
            for ($i = 0; $i < $perBase; $i++) {
                $value = $this->value();
                $spellings[] = [$spell($this->sign($value), self::magnitude($value, $base)), $value];
                $spellings[] = [$spell($this->pick(['', '+', '-']), $this->beyondRange($base)), null];
            }
        }
        return $spellings;
    }

    /**
     * Writes the magnitude of an integer in a base, in lowercase. Read as unsigned, PHP_INT_MIN is its own magnitude.
     *
     * @param 2|8|10|16 $base
     */
    private static function magnitude(int $value, int $base): string
    {
        return sprintf(self::FORMATS[$base], $value === PHP_INT_MIN ? $value : abs($value));
    }

    /** Adds 1 to the magnitude of 2^63, whose last digit is 0 in bases 2, 8, and 16, and 8 in base 10. */
    private static function increment(string $minimum): string
    {
        return substr($minimum, offset: 0, length: -1) . (string) ((int) substr($minimum, offset: -1) + 1);
    }

    private function value(): int
    {
        $range = $this->random->getInt(min: 0, max: 3);
        return match ($range) {
            0 => $this->random->getInt(min: -1_000, max: 1_000),
            1 => $this->random->getInt(PHP_INT_MAX - 1_000, PHP_INT_MAX),
            2 => $this->random->getInt(PHP_INT_MIN, PHP_INT_MIN + 1_000),
            default => $this->random->getInt(PHP_INT_MIN, PHP_INT_MAX),
        };
    }

    private function sign(int $value): string
    {
        return match (true) {
            $value < 0 => '-',
            $value === 0 => $this->pick(['', '+', '-']),
            default => $this->pick(['', '+']),
        };
    }

    /**
     * Returns digits whose magnitude is beyond PHP's integer range.
     *
     * @param 2|8|10|16 $base
     */
    private function beyondRange(int $base): string
    {
        $digits = substr(self::DIGITS, offset: 0, length: $base);
        $first = substr($digits, offset: $this->random->getInt(min: 1, max: $base - 1), length: 1);
        return $first . $this->random->getBytesFromString($digits, self::MINIMUM_LENGTHS[$base]);
    }

    /**
     * Writes digits after a prefix and leading zeros, in either case. Decimal integers have no leading zeros.
     *
     * @param non-empty-list<string> $prefixes
     */
    private function spell(array $prefixes, int $base, string $digits): string
    {
        $zeros = $base === 10 ? '' : $this->pick(['', '0', '00', '000']);
        return $this->pick($prefixes) . $zeros . $this->pick([$digits, strtoupper($digits)]);
    }

    /**
     * @template T
     * @param non-empty-list<T> $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[$this->random->getInt(min: 0, max: count($items) - 1)] ?? $items[0];
    }
}
