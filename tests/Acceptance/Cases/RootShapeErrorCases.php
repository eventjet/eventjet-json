<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\JsonType;
use Eventjet\Json\Test\Acceptance\Fixtures\EmptyObject;
use Eventjet\Json\Test\Acceptance\Fixtures\IntBackedStatus;
use Eventjet\Json\Test\Acceptance\Fixtures\Person;

/** @internal */
final class RootShapeErrorCases
{
    /**
     * @return iterable<string, DecodeFailure>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    public static function errors(): iterable
    {
        yield 'root map rejects a null object' => DecodeFailure::of(
            '{"author":null}',
            static fn(): JsonType => JsonType::map(Person::class),
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\Person from the JSON object: Field [author] must be of type Eventjet\Json\Test\Acceptance\Fixtures\Person, null given.',
            DecodeErrorKind::InvalidValue,
        );
        yield 'root enum list rejects null' => DecodeFailure::of(
            '[null]',
            static fn(): JsonType => JsonType::array(IntBackedStatus::class),
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\IntBackedStatus from the JSON object: Field [0] uses backed enum Eventjet\Json\Test\Acceptance\Fixtures\IntBackedStatus, which expects a int backing value; null given.',
            DecodeErrorKind::InvalidValue,
        );
        yield 'nested root list rejects null' => DecodeFailure::of(
            '[null]',
            static fn(): JsonType => JsonType::array(JsonType::array(Person::class)),
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\Person from the JSON object: Field [0] must be of type list<Eventjet\Json\Test\Acceptance\Fixtures\Person>, null given.',
            DecodeErrorKind::InvalidValue,
        );
        yield 'nested root map rejects null' => DecodeFailure::of(
            '[null]',
            static fn(): JsonType => JsonType::array(JsonType::map(Person::class)),
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\Person from the JSON object: Field [0] must be of type JSON object, null given.',
            DecodeErrorKind::InvalidValue,
        );
        yield 'map root rejects an array' => DecodeFailure::of(
            '[]',
            static fn(): JsonType => JsonType::map(EmptyObject::class),
            'Expected the JSON root to be an object, got array.',
            DecodeErrorKind::UnexpectedRootValue,
        );
        yield 'object root rejects an array' => DecodeFailure::of(
            '[]',
            Person::class,
            'Expected the JSON root to be an object, got array.',
            DecodeErrorKind::UnexpectedRootValue,
        );
        yield 'array root rejects an object with numeric member names' => DecodeFailure::of(
            '{"0":{}}',
            static fn(): JsonType => JsonType::array(Person::class),
            'Expected the JSON root to be an array, got stdClass.',
            DecodeErrorKind::UnexpectedRootValue,
        );
        yield 'array root rejects null' => DecodeFailure::of(
            'null',
            static fn(): JsonType => JsonType::array(Person::class),
            'Expected the JSON root to be an array, got null.',
            DecodeErrorKind::UnexpectedRootValue,
        );
        yield 'object root rejects an integer' => DecodeFailure::of(
            '0',
            Person::class,
            'Expected the JSON root to be an object, got int.',
            DecodeErrorKind::UnexpectedRootValue,
        );
    }
}
