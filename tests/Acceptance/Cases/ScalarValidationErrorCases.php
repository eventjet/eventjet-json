<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\JsonType;
use Eventjet\Json\Test\Acceptance\Fixtures\ConstructorlessPublicProperties;
use Eventjet\Json\Test\Acceptance\Fixtures\LiteralBooleanFields;
use Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields;

/** @internal */
final class ScalarValidationErrorCases
{
    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    public static function errors(): iterable
    {
        yield from self::scalarTypes();
        yield from self::integerBoundaries();
        yield from self::literalBooleans();
        yield from self::cachedProperties();
        yield from self::constructorPlans();
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    private static function scalarTypes(): iterable
    {
        yield 'string field rejects an integer' => [
            '{"string":42,"integer":42,"float":3.25,"boolean":true}',
            ScalarFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields from the JSON object: Field string must be of type string, int given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'integer field rejects a numeric string' => [
            '{"string":"value","integer":"42","float":3.25,"boolean":true}',
            ScalarFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields from the JSON object: Field integer must be of type int, string given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'float field rejects a numeric string' => [
            '{"string":"value","integer":42,"float":"3.25","boolean":true}',
            ScalarFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields from the JSON object: Field float must be of type float, string given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'boolean field rejects an integer' => [
            '{"string":"value","integer":42,"float":3.25,"boolean":1}',
            ScalarFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields from the JSON object: Field boolean must be of type bool, int given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'constructor boolean rejects a false string' => [
            '{"string":"value","integer":42,"float":3.25,"boolean":"false"}',
            ScalarFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields from the JSON object: Field boolean must be of type bool, string given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'constructor boolean rejects an arbitrary string' => [
            '{"string":"value","integer":42,"float":3.25,"boolean":"not a boolean"}',
            ScalarFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields from the JSON object: Field boolean must be of type bool, string given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'constructor integer rejects a fractional number' => [
            '{"string":"value","integer":50.9,"float":3.25,"boolean":true}',
            ScalarFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields from the JSON object: Field integer must be of type int, float given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'public property boolean rejects a false string' => [
            '{"string":"value","integer":42,"float":3.25,"boolean":"false"}',
            ConstructorlessPublicProperties::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ConstructorlessPublicProperties from the JSON object: Field boolean must be of type bool, string given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'public property boolean rejects an arbitrary string' => [
            '{"string":"value","integer":42,"float":3.25,"boolean":"not a boolean"}',
            ConstructorlessPublicProperties::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ConstructorlessPublicProperties from the JSON object: Field boolean must be of type bool, string given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'public property integer rejects a fractional number' => [
            '{"string":"value","integer":50.9,"float":3.25,"boolean":true}',
            ConstructorlessPublicProperties::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ConstructorlessPublicProperties from the JSON object: Field integer must be of type int, float given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'public property float rejects a numeric string' => [
            '{"string":"value","integer":42,"float":"3.25","boolean":true}',
            ConstructorlessPublicProperties::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ConstructorlessPublicProperties from the JSON object: Field float must be of type float, string given.',
            DecodeErrorKind::InvalidValue,
        ];
        foreach (['true' => 'false', 'false' => 'true', 'null' => '1'] as $type => $json) {
            $class = CollectionDeclarationFixture::create($type, '', 'var');
            yield 'public ' . $type . ' property rejects ' . $json => [
                '{"value":' . $json . '}',
                $class,
                'Could not create '
                    . $class
                    . ' from the JSON object: Field value must be of type '
                    . $type
                    . ', '
                    . ($type === 'null' ? 'int' : 'bool')
                    . ' given.',
                DecodeErrorKind::InvalidValue,
            ];
        }
        yield 'nullable string property rejects an integer' => [
            '{"string":"value","integer":42,"float":3.25,"boolean":true,"nullable":42}',
            ConstructorlessPublicProperties::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ConstructorlessPublicProperties from the JSON object: Field nullable must be of type string|null, int given.',
            DecodeErrorKind::InvalidValue,
        ];
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    private static function integerBoundaries(): iterable
    {
        yield 'integer above platform maximum' => [
            '{"string":"value","integer":9223372036854775808,"float":3.25,"boolean":true}',
            ScalarFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields from the JSON object: Field integer must be of type int, float given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'integer below platform minimum' => [
            '{"string":"value","integer":-9223372036854775809,"float":3.25,"boolean":true}',
            ScalarFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields from the JSON object: Field integer must be of type int, float given.',
            DecodeErrorKind::InvalidValue,
        ];
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    private static function literalBooleans(): iterable
    {
        yield 'false literal rejects a string' => [
            '{"true":true,"false":""}',
            LiteralBooleanFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\LiteralBooleanFields from the JSON object: Field false must be of type false, string given.',
            DecodeErrorKind::InvalidValue,
        ];
        yield 'true literal rejects a string' => [
            '{"true":"1","false":false}',
            LiteralBooleanFields::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\LiteralBooleanFields from the JSON object: Field true must be of type true, string given.',
            DecodeErrorKind::InvalidValue,
        ];
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    private static function cachedProperties(): iterable
    {
        yield 'cached public properties still reject invalid values' => [
            '[{}, {"integer":"wrong"}]',
            static fn(): JsonType => JsonType::array(ConstructorlessPublicProperties::class),
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ConstructorlessPublicProperties from the JSON object: Field [1].integer must be of type int, string given.',
            DecodeErrorKind::InvalidValue,
        ];
    }

    /**
     * @return iterable<string, array{string, class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, string, DecodeErrorKind}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    private static function constructorPlans(): iterable
    {
        foreach (['array', 'false', 'float', 'true'] as $type) {
            $declaration = $type === 'array' ? 'list<int>' : $type;
            $class = CollectionDeclarationFixture::create(
                $type,
                '/** @param ' . $declaration . ' $value Uncached constructor validation. */',
                'param',
            );
            yield 'first decode rejects a string for constructor ' . $type => [
                '{"value":"wrong"}',
                $class,
                'Could not create '
                    . $class
                    . ' from the JSON object: Field value must be of type '
                    . $declaration
                    . ', string given.',
                DecodeErrorKind::InvalidValue,
            ];
        }
        foreach ([
            ['array',  'list<int>', '[1]',     '"wrong"', 'string'],
            ['bool',   'bool',      'false',   '"wrong"', 'string'],
            ['false',  'false',     'false',   '"wrong"', 'string'],
            ['float',  'float',     '1.5',     '"wrong"', 'string'],
            ['int',    'int',       '42',      '"wrong"', 'string'],
            ['string', 'string',    '"valid"', '42',      'int'],
            ['true',   'true',      'true',    '"wrong"', 'string'],
        ] as [$type, $declaration, $valid, $invalid, $actual]) {
            $class = CollectionDeclarationFixture::create(
                $type,
                '/** @param ' . $declaration . ' $value Cached constructor validation. */',
                'param',
            );
            yield 'cached constructor validates ' . $type . ' after a valid value' => [
                '[{"value":' . $valid . '},{"value":' . $invalid . '}]',
                static fn(): JsonType => JsonType::array($class),
                'Could not create '
                    . $class
                    . ' from the JSON object: Field [1].value must be of type '
                    . $declaration
                    . ', '
                    . $actual
                    . ' given.',
                DecodeErrorKind::InvalidValue,
            ];
        }
        $class = CollectionDeclarationFixture::create('null', '', 'param');
        yield 'cached null-only constructor rejects a non-null value' => [
            '[{"value":null},{"value":1}]',
            static fn(): JsonType => JsonType::array($class),
            'Could not create ' . $class . ' from the JSON object: Field [1].value must be of type null, int given.',
            DecodeErrorKind::InvalidValue,
        ];
    }
}
