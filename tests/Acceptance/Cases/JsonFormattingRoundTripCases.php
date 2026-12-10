<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\Test\Acceptance\Fixtures\Person;

/** @internal */
final class JsonFormattingRoundTripCases
{
    /**
     * @return iterable<string, DecodeSuccess>
     * @throws \ReflectionException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     */
    public static function successes(): iterable
    {
        foreach (self::objects() as $label => [$expected, $json]) {
            yield $label => DecodeSuccess::document($json, $expected);
        }
    }

    /**
     * @return iterable<string, array{object, string}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     */
    private static function objects(): iterable
    {
        yield 'member order: age, middleName, lastName, firstName' => [
            new Person('Ada', 'Lovelace', 'Byron', 36),
            '{"age":36,"middleName":"Byron","lastName":"Lovelace","firstName":"Ada"}',
        ];
        yield 'object root whitespace: all' => [
            new Person('Ada', 'Lovelace'),
            " \t\n" . '{"firstName":"Ada","lastName":"Lovelace","middleName":null,"age":null}' . " \t\n",
        ];
        yield from SchemaCases::documents();
        yield from UnknownKeywordCases::documents();
    }
}
