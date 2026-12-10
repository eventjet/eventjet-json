<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\JsonType;
use Eventjet\Json\Test\Acceptance\Fixtures\MappedBracketHolder;
use Eventjet\Json\Test\Acceptance\Fixtures\MappedBracketReference;
use Eventjet\Json\Test\Acceptance\Fixtures\MappedCollision;
use Eventjet\Json\Test\Acceptance\Fixtures\MappedDocument;
use Eventjet\Json\Test\Acceptance\Fixtures\MappedProperties;
use Eventjet\Json\Test\Acceptance\Fixtures\MappedReference;
use Eventjet\Json\Test\Acceptance\Fixtures\MappedSpecialNames;
use Exception;
use RuntimeException;

use function json_encode;
use function sha1;
use function sprintf;

use const JSON_THROW_ON_ERROR;

/** @internal */
final class FieldMappingErrorCases
{
    /**
     * @return iterable<string, DecodeFailure>
     * @throws RuntimeException
     */
    public static function errors(): iterable
    {
        foreach ([
            'missing interface' => [
                'public function __construct(#[Field(\'$ref\')] public string $ref = "") {}',
                '',
                '#[Field] requires the target class to implement JsonSerializable.',
            ],
            'same-name attribute requires interface' => [
                'public function __construct(#[Field("ref")] public string $ref = "") {}',
                '',
                '#[Field] requires the target class to implement JsonSerializable.',
            ],
            'mapping error precedes a private constructor' => [
                '#[Field("wire")] public string $ref = ""; private function __construct() {}',
                '',
                '#[Field] requires the target class to implement JsonSerializable.',
            ],
            'invalid attribute argument' => [
                '#[Field(missing: "wire")] public string $ref = "";',
                ' implements JsonSerializable',
                'Unknown named parameter $missing',
            ],
            'null-prefixed name' => [
                '#[Field("\\0hidden")] public string $ref = "";',
                ' implements JsonSerializable',
                'JSON field names must not start with a null byte because PHP treats them as non-public object properties.',
            ],
            'private field' => [
                '#[Field(\'$ref\')] private string $ref = "";',
                ' implements JsonSerializable',
                '#[Field] requires a public instance property; ref is not one.',
            ],
            'static field' => [
                '#[Field(\'$ref\')] public static string $ref = "";',
                ' implements JsonSerializable',
                '#[Field] requires a public instance property; ref is not one.',
            ],
            'duplicate annotation' => [
                '#[Field("a"), Field("b")] public string $ref = "";',
                ' implements JsonSerializable',
                'Property ref must not repeat #[Field].',
            ],
            'collision with ordinary field' => [
                '#[Field("name")] public string $ref = ""; public string $name = "";',
                ' implements JsonSerializable',
                'Properties ref and name use the same JSON field name "name".',
            ],
            'collision with mapped field' => [
                '#[Field("wire")] public string $ref = ""; #[Field("wire")] public string $name = "";',
                ' implements JsonSerializable',
                'Properties ref and name use the same JSON field name "wire".',
            ],
        ] as $label => [$body, $interface, $reason]) {
            $shortName = 'FieldMapping_' . sha1($body);
            $class = CollectionNameSource::load(
                $shortName,
                'use Eventjet\\Json\\Field; final class '
                . $shortName
                . $interface
                . ' {'
                . $body
                . ' public function jsonSerialize(): object { return (object) []; }}',
            );
            $message = sprintf('Could not create %s from the JSON object: %s', $class, $reason);
            yield $label => DecodeFailure::of('{}', $class, $message, DecodeErrorKind::UnsupportedDeclaration);
            yield $label . ' empty root collection' => DecodeFailure::of(
                '[]',
                static fn(): JsonType => JsonType::array($class),
                $message,
                DecodeErrorKind::UnsupportedDeclaration,
            );
            foreach (['param', 'var'] as $tag) {
                yield $label . ' omitted nested ' . $tag => DecodeFailure::of(
                    '{}',
                    CollectionDeclarationFixture::create('?' . $class, '', $tag),
                    $message,
                    DecodeErrorKind::UnsupportedDeclaration,
                );
                yield $label . ' empty list ' . $tag => DecodeFailure::of(
                    '{"value":[]}',
                    CollectionDeclarationFixture::create('array', 'list<' . $class . '>', $tag),
                    $message,
                    DecodeErrorKind::UnsupportedDeclaration,
                );
            }
        }
        yield 'mapped constructor type mismatch' => DecodeFailure::of(
            '{"$ref":42}',
            MappedReference::class,
            'Could not create '
            . MappedReference::class
            . ' from the JSON object: Field $ref must be of type string, int given.',
            DecodeErrorKind::InvalidValue,
        );
        yield 'mapped nested path' => DecodeFailure::of(
            '{"$id":"id","links":[{"$ref":42}]}',
            MappedDocument::class,
            'Could not create '
            . MappedReference::class
            . ' from the JSON object: Field links[0].$ref must be of type string, int given.',
            DecodeErrorKind::InvalidValue,
        );
        yield 'mapped member name that looks like a list index' => DecodeFailure::of(
            '{"reference":{"[0]":42}}',
            MappedBracketHolder::class,
            'Could not create '
            . MappedBracketReference::class
            . ' from the JSON object: Field reference.[0] must be of type string, int given.',
            DecodeErrorKind::InvalidValue,
        );
        yield 'mapped public property mismatch' => DecodeFailure::of(
            '{"$anchor":false}',
            MappedProperties::class,
            'Could not create '
            . MappedProperties::class
            . ' from the JSON object: Field $anchor must be of type string, bool given.',
            DecodeErrorKind::InvalidValue,
        );
        yield 'mapped public collection mismatch' => DecodeFailure::of(
            '{"links":[{"$ref":42}]}',
            MappedProperties::class,
            'Could not create '
            . MappedReference::class
            . ' from the JSON object: Field links[0].$ref must be of type string, int given.',
            DecodeErrorKind::InvalidValue,
        );
        yield 'numeric mapped constructor mismatch' => DecodeFailure::of(
            '{"0":42}',
            MappedSpecialNames::class,
            'Could not create '
            . MappedSpecialNames::class
            . ' from the JSON object: Field 0 must be of type string, int given.',
            DecodeErrorKind::InvalidValue,
        );
    }

    /**
     * Encoding an object whose class maps two properties to the same JSON name throws the error that decoding the
     * class returns.
     *
     * @return iterable<string, array{string, class-string, callable(object): bool}>
     */
    public static function documents(): iterable
    {
        $object = new MappedCollision('a', 'b');
        $expected = sprintf(
            'Could not create %s from the JSON object: Properties ref and name use the same JSON field name "wire".',
            MappedCollision::class,
        );
        yield 'encoding rejects a class whose properties use the same JSON field name' => [
            '{"$ref":"a"}',
            MappedReference::class,
            static function (object $_) use ($object, $expected): bool {
                try {
                    $encoded = json_encode($object, JSON_THROW_ON_ERROR);
                } catch (Exception $error) {
                    $encoded = $error->getMessage();
                }
                return $encoded === $expected;
            },
        ];
    }
}
