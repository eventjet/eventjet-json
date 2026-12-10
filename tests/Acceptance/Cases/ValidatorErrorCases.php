<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use ArrayObject;
use Closure;
use Eventjet\Json\DecodeError;
use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\JsonValue;
use Eventjet\Json\Schema\Draft201909;
use Eventjet\Json\Schema\Draft202012;
use Eventjet\Json\Schema\Draft4;
use Eventjet\Json\Schema\Draft6;
use Eventjet\Json\Schema\Draft7;
use Eventjet\Json\Schema\Type;
use Eventjet\Json\Test\Acceptance\Fixtures\FailingSerializer;
use InvalidArgumentException;
use JsonException;
use Throwable;
use UnexpectedValueException;

use function in_array;
use function str_starts_with;

use const INF;
use const NAN;

/**
 * Schemas that do not compile, values that are not JSON, and the failures that validation reports.
 *
 * @internal
 */
final class ValidatorErrorCases
{
    private const array FORMATS = [
        'date-time',
        'date',
        'time',
        'duration',
        'email',
        'idn-email',
        'hostname',
        'idn-hostname',
        'ipv4',
        'ipv6',
        'uri',
        'uri-reference',
        'iri',
        'iri-reference',
        'uri-template',
        'json-pointer',
        'relative-json-pointer',
        'regex',
        'uuid',
    ];

    /**
     * Schemas whose in-place subschemas refer back to the root, for every keyword that applies subschemas in place.
     *
     * @return iterable<string, Draft7|Draft201909|Draft202012>
     */
    private static function loops(): iterable
    {
        yield 'not' => new Draft7(not: new Draft7(ref: '#'));
        yield 'if' => new Draft7(if: new Draft7(ref: '#'));
        yield 'then' => new Draft7(if: true, then: new Draft7(ref: '#'));
        yield 'else' => new Draft7(if: true, else: new Draft7(ref: '#'));
        /** @var ArrayObject<array-key, Draft7|bool|list<string>> $dependencies */
        $dependencies = new ArrayObject(['a' => ['b'], 'b' => new Draft7(), 'c' => new Draft7(ref: '#')]);
        yield 'a later dependency' => new Draft7(dependencies: $dependencies);
        /** @var ArrayObject<array-key, Draft202012|bool> $dependentSchemas */
        $dependentSchemas = new ArrayObject(['a' => new Draft202012(ref: '#')]);
        yield 'dependentSchemas' => new Draft202012(dependentSchemas: $dependentSchemas);
        yield 'a static $dynamicRef' => new Draft202012(dynamicRef: '#');
        yield 'a dynamic $dynamicRef' => new Draft202012(dynamicRef: '#node', dynamicAnchor: 'node');
        yield 'a static $recursiveRef' => new Draft201909(recursiveRef: '#');
        yield 'a dynamic $recursiveRef' => new Draft201909(recursiveRef: '#', recursiveAnchor: true);
    }

    /**
     * @api Called by PHPUnit through DataProviderExternal.
     * @return iterable<string, array{Draft4|Draft6|Draft7|Draft201909|Draft202012|bool, (Closure(string): mixed)|null, string, Throwable|null}>
     * @throws InvalidArgumentException
     */
    public static function schemaErrors(): iterable
    {
        yield 'reference without a loader' => [
            new Draft202012(ref: 'https://example.com/missing'),
            null,
            'Could not resolve https://example.com/missing, because there is no loader.',
            null,
        ];
        yield 'reference the loader does not find' => [
            new Draft202012(ref: 'https://example.com/missing#/$defs/a'),
            static fn(): null => null,
            'Could not resolve https://example.com/missing: the loader found no document.',
            null,
        ];
        yield 'reference to a missing subschema' => [
            new Draft202012(ref: '#/$defs/missing'),
            null,
            'The reference #/$defs/missing points to no schema.',
            null,
        ];
        yield 'reference to a missing anchor' => [
            new Draft202012(ref: '#missing'),
            null,
            'The reference #missing points to no schema.',
            null,
        ];
        /** @var ArrayObject<array-key, Draft202012|bool> $defs */
        $defs = new ArrayObject(['a' => new Draft202012(id: '#foo')]);
        yield 'anchor in the fragment of an $id after Draft 7' => [
            new Draft202012(ref: '#foo', defs: $defs),
            null,
            'The reference #foo points to no schema.',
            null,
        ];
        yield 'reference to a value that is not a schema' => [
            new Draft202012(ref: '#/minLength', minLength: 1),
            null,
            'The reference #/minLength points to a value that is not a schema.',
            null,
        ];
        yield 'reference to itself' => [
            new Draft202012(ref: '#'),
            null,
            'The schema at # refers to itself without moving into the value, so it would never finish.',
            null,
        ];
        yield 'loop through allOf' => [
            new Draft7(allOf: [new Draft7(ref: '#')]),
            null,
            'The schema at # refers to itself without moving into the value, so it would never finish.',
            null,
        ];
        foreach (self::loops() as $name => $schema) {
            yield 'loop through ' . $name => [
                $schema,
                null,
                'The schema at # refers to itself without moving into the value, so it would never finish.',
                null,
            ];
        }
        yield 'negative minLength' => [
            new Draft202012(minLength: -1),
            null,
            'The keyword at #/minLength must be a non-negative integer.',
            null,
        ];
        yield 'fractional maxItems' => [
            new Draft6(maxItems: 1.5),
            null,
            'The keyword at #/maxItems must be a non-negative integer.',
            null,
        ];
        yield 'whole float minLength in Draft 4' => [
            new Draft4(minLength: 2.0),
            null,
            'The keyword at #/minLength must be a non-negative integer.',
            null,
        ];
        yield 'multipleOf of zero' => [
            new Draft202012(multipleOf: 0),
            null,
            'The keyword at #/multipleOf must be a number greater than 0.',
            null,
        ];
        yield 'PCRE-only regex' => [
            new Draft202012(pattern: '(?i)a'),
            null,
            'The regex at #/pattern is not valid ECMA-262: (?i)a',
            null,
        ];
        yield 'lookbehind of unbounded length' => [
            new Draft202012(pattern: '(?<=a+)b'),
            null,
            'The regex at #/pattern is valid ECMA-262, but PCRE cannot run it: (?<=a+)b',
            null,
        ];
        yield 'Unicode property that PCRE does not know' => [
            new Draft202012(pattern: '\\p{CWKCF}'),
            null,
            'The regex at #/pattern is valid ECMA-262, but PCRE cannot run it: \\p{CWKCF}',
            null,
        ];
        /** @var ArrayObject<array-key, Draft202012|bool> $patternProperties */
        $patternProperties = new ArrayObject(['[z-a]' => true]);
        yield 'invalid regex in patternProperties' => [
            new Draft202012(patternProperties: $patternProperties),
            null,
            'The regex at #/patternProperties is not valid ECMA-262: [z-a]',
            null,
        ];
        yield '$schema of another draft' => [
            new Draft7(schema: 'https://json-schema.org/draft/2020-12/schema'),
            null,
            'The $schema https://json-schema.org/draft/2020-12/schema names Draft 2020-12, but the schema is a Draft 7 schema.',
            null,
        ];
        /** @var ArrayObject<array-key, Draft202012|bool> $defs */
        $defs = new ArrayObject([
            'a' => new Draft202012(schema: 'https://json-schema.org/draft/2019-09/schema', id: 'https://example.com/a'),
        ]);
        yield '$schema of another draft in an embedded resource' => [
            new Draft202012(defs: $defs),
            null,
            'The $schema https://json-schema.org/draft/2019-09/schema names Draft 2019-09, but the schema is a Draft 2020-12 schema.',
            null,
        ];
        yield 'custom meta-schema without a loader' => [
            new Draft202012(schema: 'https://example.com/meta'),
            null,
            'Could not resolve https://example.com/meta, because there is no loader.',
            null,
        ];
        yield 'custom meta-schema of another draft' => [
            new Draft202012(schema: 'https://example.com/meta'),
            static fn(): Draft201909 => new Draft201909(),
            'The $schema https://example.com/meta names Draft 2019-09, but the schema is a Draft 2020-12 schema.',
            null,
        ];
        /** @var ArrayObject<array-key, bool> $vocabulary */
        $vocabulary = new ArrayObject(['https://example.com/vocab' => true]);
        yield 'custom meta-schema with an unknown required vocabulary' => [
            new Draft202012(schema: 'https://example.com/meta'),
            static fn(): Draft202012 => new Draft202012(vocabulary: $vocabulary),
            'The meta-schema https://example.com/meta requires the unknown vocabulary https://example.com/vocab.',
            null,
        ];
        /** @var ArrayObject<array-key, bool> $numericVocabulary */
        $numericVocabulary = new ArrayObject(['1' => true]);
        yield 'custom meta-schema with a required vocabulary whose URI is a number' => [
            new Draft202012(schema: 'https://example.com/meta'),
            static fn(): Draft202012 => new Draft202012(vocabulary: $numericVocabulary),
            'The meta-schema https://example.com/meta requires the unknown vocabulary 1.',
            null,
        ];
        yield 'custom meta-schema that names itself, with an unknown required vocabulary' => [
            new Draft202012(schema: 'https://example.com/meta'),
            static fn(): Draft202012 => new Draft202012(schema: 'https://example.com/meta', vocabulary: $vocabulary),
            'The meta-schema https://example.com/meta requires the unknown vocabulary https://example.com/vocab.',
            null,
        ];
        yield 'custom meta-schemas that name each other, with an unknown required vocabulary' => [
            new Draft202012(schema: 'https://example.com/a'),
            static fn(string $uri): Draft202012 => $uri === 'https://example.com/a'
                ? new Draft202012(schema: 'https://example.com/b')
                : new Draft202012(schema: 'https://example.com/a', vocabulary: $vocabulary),
            'The meta-schema https://example.com/b requires the unknown vocabulary https://example.com/vocab.',
            null,
        ];
        foreach (self::wrongTypes() as $name => [$schema, $keyword, $expected]) {
            yield $name => [$schema, null, 'The keyword at #/x/' . $keyword . ' must be ' . $expected . '.', null];
        }
        /** @var ArrayObject<array-key, bool> $formatAssertion */
        $formatAssertion = new ArrayObject([
            'https://json-schema.org/draft/2020-12/vocab/core' => true,
            'https://json-schema.org/draft/2020-12/vocab/format-assertion' => true,
        ]);
        yield 'format that is not a string, where formats assert' => [
            new Draft202012(
                schema: 'https://example.com/meta',
                ref: '#/x',
                unknownKeywords: ['x' => new JsonValue((object) ['format' => 1])],
            ),
            static fn(): Draft202012 => new Draft202012(vocabulary: $formatAssertion),
            'The keyword at #/x/format must be a string.',
            null,
        ];
        yield from self::unreadableSchemas();
        $decodeError = new DecodeError(DecodeErrorKind::InvalidJson, 'Invalid JSON: Syntax error');
        yield 'document the loader cannot decode' => [
            new Draft202012(ref: 'https://example.com/broken'),
            static fn(): DecodeError => $decodeError,
            'Could not load https://example.com/broken: Invalid JSON: Syntax error',
            $decodeError,
        ];
    }

    /**
     * Schemas that cannot be written as JSON, so the validator cannot read them.
     *
     * @return iterable<string, array{Draft202012, null, string, Throwable}>
     * @throws InvalidArgumentException
     */
    private static function unreadableSchemas(): iterable
    {
        yield 'keyword that JSON cannot hold' => [
            new Draft202012(minimum: NAN),
            null,
            'Could not read the schema: Inf and NaN cannot be JSON encoded',
            new JsonException('Inf and NaN cannot be JSON encoded'),
        ];
        $message =
            'Cannot encode '
            . Draft202012::class
            . ', because its property unknownKeywords holds a member named'
            . ' "type", which is the JSON name of a declared field.';
        yield 'unknown keyword with the name of a keyword' => [
            new Draft202012(unknownKeywords: ['type' => new JsonValue('string')]),
            null,
            'Could not read the schema: ' . $message,
            new UnexpectedValueException($message),
        ];
    }

    /**
     * Every format that the validator checks, in every draft, with the error that compiling it fails with where the
     * intl extension is missing, or null if it compiles. The internationalized formats always need intl, and from draft
     * 7 on, so do `hostname` and `email`, which check punycode labels with it.
     *
     * @api Called by PHPUnit through DataProviderExternal.
     * @return iterable<string, array{Draft4|Draft6|Draft7|Draft201909|Draft202012, string|null}>
     */
    public static function formatsWithoutIntl(): iterable
    {
        $drafts = [
            'Draft 4' => [static fn(string $format): Draft4 => new Draft4(format: $format), false],
            'Draft 6' => [static fn(string $format): Draft6 => new Draft6(format: $format), false],
            'Draft 7' => [static fn(string $format): Draft7 => new Draft7(format: $format), true],
            'Draft 2019-09' => [static fn(string $format): Draft201909 => new Draft201909(format: $format), true],
            'Draft 2020-12' => [static fn(string $format): Draft202012 => new Draft202012(format: $format), true],
        ];
        foreach (self::FORMATS as $format) {
            foreach ($drafts as $name => [$create, $sinceDraft7]) {
                $needsIntl =
                    str_starts_with($format, 'idn-')
                    || $sinceDraft7 && in_array($format, ['hostname', 'email'], strict: true);
                yield $format . ' in ' . $name => [
                    $create($format),
                    $needsIntl ? 'Checking the format ' . $format . ' at #/format needs the intl extension.' : null,
                ];
            }
        }
    }

    /**
     * Keyword values of the wrong JSON type, with the keyword and the type it needs. Only a reference into an unknown
     * keyword can reach them, because the draft classes type the keywords they know.
     *
     * @return iterable<string, array{Draft4|Draft7|Draft201909|Draft202012, string, string}>
     * @throws InvalidArgumentException
     */
    private static function wrongTypes(): iterable
    {
        $object = (object) [];
        yield 'required that is a string' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('required', 'a')),
            'required',
            'an array of strings',
        ];
        yield 'required that is an object' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('required', $object)),
            'required',
            'an array of strings',
        ];
        yield 'dependentRequired that is a string' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('dependentRequired', 'a')),
            'dependentRequired',
            'an object',
        ];
        yield 'enum that is an object' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('enum', $object)),
            'enum',
            'an array',
        ];
        yield 'pattern that is a number' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('pattern', 1)),
            'pattern',
            'a string',
        ];
        yield 'uniqueItems that is a string' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('uniqueItems', 'a')),
            'uniqueItems',
            'a Boolean',
        ];
        yield 'properties that is an array' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('properties', [])),
            'properties',
            'an object',
        ];
        yield 'patternProperties that is a string' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('patternProperties', 'a')),
            'patternProperties',
            'an object',
        ];
        yield 'dependentSchemas that is a string' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('dependentSchemas', 'a')),
            'dependentSchemas',
            'an object',
        ];
        yield '$ref that is a number' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('$ref', 1)),
            '$ref',
            'a string',
        ];
        yield '$dynamicRef that is a number' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('$dynamicRef', 1)),
            '$dynamicRef',
            'a string',
        ];
        yield '$recursiveRef that is a number' => [
            new Draft201909(ref: '#/x', unknownKeywords: self::x('$recursiveRef', 1)),
            '$recursiveRef',
            'a string',
        ];
        yield 'multipleOf that is null' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('multipleOf', null)),
            'multipleOf',
            'a number greater than 0',
        ];
        yield 'maximum that is null' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('maximum', null)),
            'maximum',
            'a number',
        ];
        yield 'exclusiveMaximum that is a Boolean after Draft 4' => [
            new Draft202012(ref: '#/x', unknownKeywords: self::x('exclusiveMaximum', true)),
            'exclusiveMaximum',
            'a number',
        ];
        yield 'dependencies that is a string' => [
            new Draft7(ref: '#/x', unknownKeywords: self::x('dependencies', 'a')),
            'dependencies',
            'an object',
        ];
        yield 'contentEncoding that is a number' => [
            new Draft7(ref: '#/x', unknownKeywords: self::x('contentEncoding', 1)),
            'contentEncoding',
            'a string',
        ];
        yield 'contentMediaType that is a number' => [
            new Draft7(ref: '#/x', unknownKeywords: self::x('contentMediaType', 1)),
            'contentMediaType',
            'a string',
        ];
        yield '$ref that is a number before Draft 2019-09' => [
            new Draft7(ref: '#/x', unknownKeywords: self::x('$ref', 1)),
            '$ref',
            'a string',
        ];
        yield 'exclusiveMinimum that is a string in Draft 4' => [
            new Draft4(ref: '#/x', unknownKeywords: self::x('exclusiveMinimum', 'a')),
            'exclusiveMinimum',
            'a Boolean',
        ];
        yield 'minimum that is a Boolean in Draft 4' => [
            new Draft4(ref: '#/x', unknownKeywords: self::x('minimum', true)),
            'minimum',
            'a number',
        ];
    }

    /**
     * Returns the unknown keyword `x`, which holds a subschema with one keyword.
     *
     * @return array<string, JsonValue>
     * @throws InvalidArgumentException
     */
    private static function x(string $keyword, mixed $value): array
    {
        return ['x' => new JsonValue((object) [$keyword => $value])];
    }

    /**
     * @api Called by PHPUnit through DataProviderExternal.
     * @return iterable<string, array{mixed}>
     */
    public static function unsupportedValues(): iterable
    {
        yield 'infinity' => [INF];
        yield 'NaN' => [NAN];
        yield 'nested infinity' => [['a' => [1, -INF]]];
        yield 'invalid UTF-8' => ["\xFF"];
        yield 'invalid UTF-8 member name' => [["\xFF" => 1]];
        yield 'member name starting with a null byte' => [["\0a" => 1]];
        $nested = [];
        for ($level = 0; $level < 512; $level++) {
            $nested = [$nested];
        }
        yield 'nested more than 512 levels' => [$nested];
        yield 'jsonSerialize() that throws' => [new FailingSerializer()];
    }

    /**
     * @api Called by PHPUnit through DataProviderExternal.
     * @return iterable<string, array{Draft4|Draft6|Draft7|Draft201909|Draft202012|bool, mixed, list<array{string, string, string, string}>}>
     */
    public static function failures(): iterable
    {
        yield 'false schema' => [false, 1, [['', '', '#', 'No value is allowed here.']]];
        yield 'type at the root' => [
            new Draft202012(type: Type::String),
            1,
            [['', '/type', '#/type', 'The value must be of type string.']],
        ];
        /** @var ArrayObject<array-key, Draft202012|bool> $properties */
        $properties = new ArrayObject([
            'name' => new Draft202012(minLength: 2),
            'tags' => new Draft202012(items: new Draft202012(type: [Type::String, Type::Null])),
        ]);
        yield 'every failure of an object' => [
            new Draft202012(required: ['id'], properties: $properties),
            ['name' => 'a', 'tags' => ['ok', 3]],
            [
                ['', '/required', '#/required', 'The member "id" is required.'],
                [
                    '/name',
                    '/properties/name/minLength',
                    '#/properties/name/minLength',
                    'The value must have at least 2 characters, but it has 1.',
                ],
                [
                    '/tags/1',
                    '/properties/tags/items/type',
                    '#/properties/tags/items/type',
                    'The value must be of type string or null.',
                ],
            ],
        ];
        /** @var ArrayObject<array-key, Draft202012|bool> $defs */
        $defs = new ArrayObject(['positive' => new Draft202012(exclusiveMinimum: 0)]);
        yield 'through a reference' => [
            new Draft202012(
                id: 'https://example.com/root',
                defs: $defs,
                items: new Draft202012(ref: '#/$defs/positive'),
            ),
            [1, 0],
            [[
                '/1',
                '/items/$ref/exclusiveMinimum',
                'https://example.com/root#/$defs/positive/exclusiveMinimum',
                'The value must be greater than 0.',
            ]],
        ];
        yield 'anyOf without a match' => [
            new Draft202012(anyOf: [new Draft202012(type: Type::String), new Draft202012(minimum: 10)]),
            5,
            [
                ['', '/anyOf/0/type',    '#/anyOf/0/type',    'The value must be of type string.'],
                ['', '/anyOf/1/minimum', '#/anyOf/1/minimum', 'The value must be at least 10.'],
                ['', '/anyOf',           '#/anyOf',           'The value must match at least one of the "anyOf" schemas.'],
            ],
        ];
        /** @var ArrayObject<array-key, Draft202012|bool> $properties */
        $properties = new ArrayObject(['a/b~c' => false]);
        yield 'member name that needs escaping' => [
            new Draft202012(properties: $properties),
            ['a/b~c' => 1],
            [['/a~1b~0c', '/properties/a~1b~0c', '#/properties/a~1b~0c', 'No value is allowed here.']],
        ];
    }
}
