<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\Test\Acceptance\Fixtures\AbstractRootTarget;
use Eventjet\Json\Test\Acceptance\Fixtures\ArrayScalarUnionPublicProperty;
use Eventjet\Json\Test\Acceptance\Fixtures\JsonSerializableNonBackedStatus;
use Eventjet\Json\Test\Acceptance\Fixtures\NonBackedOutcome;
use Eventjet\Json\Test\Acceptance\Fixtures\NonBackedStatus;
use Eventjet\Json\Test\Acceptance\Fixtures\NullableIntersectionPublicProperty;
use Eventjet\Json\Test\Acceptance\Fixtures\NullableIntersectionTypeField;
use Eventjet\Json\Test\Acceptance\Fixtures\RootTargetInterface;
use Eventjet\Json\Test\Acceptance\Fixtures\StringBackedStatus;

/** @internal */
final class UnsupportedUnionErrorCases
{
    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    public static function errors(): iterable
    {
        yield from self::nonEncodableMembers();
        yield from self::nonConcreteMembers();
        yield from self::intersectionMembers();
        yield from self::collectionDeclarations();
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    private static function nonEncodableMembers(): iterable
    {
        yield 'resource union has no JSON representation' => [
            '{}',
            CollectionDeclarationFixture::create('array', 'list<resource|open-resource>', 'var'),
            'Could not create '
                . CollectionDeclarationFixture::create('array', 'list<resource|open-resource>', 'var')
                . ' from the JSON object: Field value uses non-JSON-encodable type resource, which has no JSON representation.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'native union of non-backed enums has no JSON representation' => [
            '{}',
            CollectionDeclarationFixture::create(
                '\Eventjet\Json\Test\Acceptance\Fixtures\NonBackedStatus|' . NonBackedOutcome::class,
                '',
                'var',
            ),
            'Could not create '
                . CollectionDeclarationFixture::create(
                    '\Eventjet\Json\Test\Acceptance\Fixtures\NonBackedStatus|' . NonBackedOutcome::class,
                    '',
                    'var',
                )
                . ' from the JSON object: Field value uses non-backed enum Eventjet\Json\Test\Acceptance\Fixtures\NonBackedStatus, which cannot be decoded because it has no backing value.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'map union of non-backed enums has no JSON representation' => [
            '{}',
            CollectionDeclarationFixture::create(
                'array',
                PhpType::nonEmptyArray(PhpType::union(NonBackedStatus::class, NonBackedOutcome::class)),
                'param',
            ),
            'Could not create '
                . CollectionDeclarationFixture::create(
                    'array',
                    PhpType::nonEmptyArray(PhpType::union(NonBackedStatus::class, NonBackedOutcome::class)),
                    'param',
                )
                . ' from the JSON object: Field value uses non-backed enum Eventjet\Json\Test\Acceptance\Fixtures\NonBackedStatus, which cannot be decoded because it has no backing value.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        $resources = CollectionDeclarationFixture::create('array|int', 'list<resource>|int', 'var');
        yield 'union member whose items have no JSON representation is rejected' => [
            '{}',
            $resources,
            'Could not create '
                . $resources
                . ' from the JSON object: Field value uses non-JSON-encodable type resource, which has no JSON representation.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield from self::serializedNonBackedEnumMembers();
    }

    /**
     * A non-backed enum with custom serialization has a JSON representation, so a union cannot skip it.
     *
     * @return iterable<string, array{string, class-string, string, DecodeErrorKind}>
     * @throws \RuntimeException
     */
    private static function serializedNonBackedEnumMembers(): iterable
    {
        $enum = JsonSerializableNonBackedStatus::class;
        foreach ([
            'native union member' => ['\\' . $enum . '|int', ''],
            'nullable field' => ['?\\' . $enum, ''],
            'PHPDoc union member' => ['array', PhpType::list(PhpType::union($enum, PhpType::Int))],
        ] as $position => [$native, $declaration]) {
            $class = CollectionDeclarationFixture::create($native, $declaration, 'param');
            yield 'non-backed enum with custom serialization is rejected as ' . $position => [
                '{}',
                $class,
                'Could not create '
                    . $class
                    . ' from the JSON object: Field value uses non-backed enum '
                    . $enum
                    . ', which cannot be decoded because it has no backing value.',
                DecodeErrorKind::UnsupportedDeclaration,
            ];
        }
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    private static function nonConcreteMembers(): iterable
    {
        yield 'nested union cannot contain an interface item type' => [
            '{}',
            CollectionDeclarationFixture::create(
                'array',
                PhpType::list(PhpType::union(PhpType::Int, PhpType::list(RootTargetInterface::class))),
                'var',
            ),
            'Could not create '
                . CollectionDeclarationFixture::create(
                    'array',
                    PhpType::list(PhpType::union(PhpType::Int, PhpType::list(RootTargetInterface::class))),
                    'var',
                )
                . ' from the JSON object: Field value uses interface Eventjet\Json\Test\Acceptance\Fixtures\RootTargetInterface, which cannot be instantiated directly. JSON does not identify a concrete class to instantiate.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'collection union cannot contain an abstract class' => [
            '{}',
            CollectionDeclarationFixture::create(
                'array|\Eventjet\Json\Test\Acceptance\Fixtures\AbstractRootTarget',
                PhpType::union(PhpType::list(PhpType::Int), AbstractRootTarget::class),
                'var',
            ),
            'Could not create '
                . CollectionDeclarationFixture::create(
                    'array|\Eventjet\Json\Test\Acceptance\Fixtures\AbstractRootTarget',
                    PhpType::union(PhpType::list(PhpType::Int), AbstractRootTarget::class),
                    'var',
                )
                . ' from the JSON object: Field value uses abstract class Eventjet\Json\Test\Acceptance\Fixtures\AbstractRootTarget, which cannot be instantiated directly. JSON does not identify a concrete class to instantiate.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'interface union member is rejected before non-backed enum members' => [
            '{}',
            CollectionDeclarationFixture::create(
                'array',
                PhpType::list(PhpType::union(NonBackedStatus::class, RootTargetInterface::class, PhpType::Int)),
                'var',
            ),
            'Could not create '
                . CollectionDeclarationFixture::create(
                    'array',
                    PhpType::list(PhpType::union(NonBackedStatus::class, RootTargetInterface::class, PhpType::Int)),
                    'var',
                )
                . ' from the JSON object: Field value uses interface Eventjet\Json\Test\Acceptance\Fixtures\RootTargetInterface, which cannot be instantiated directly. JSON does not identify a concrete class to instantiate.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    private static function intersectionMembers(): iterable
    {
        yield 'nullable intersection member is unsupported even when absent' => [
            '{}',
            new NullableIntersectionTypeField(null)::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\NullableIntersectionTypeField from the JSON object: Field value uses unsupported intersection type Countable&Iterator. JSON does not identify a concrete class to instantiate.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'nullable intersection public property is unsupported' => [
            '{"value":null}',
            NullableIntersectionPublicProperty::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\NullableIntersectionPublicProperty from the JSON object: Field value uses unsupported intersection type Countable&Iterator. JSON does not identify a concrete class to instantiate.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'collection union cannot contain an intersection member' => [
            '{}',
            CollectionDeclarationFixture::create(
                'array|(\Eventjet\Json\Test\Acceptance\Fixtures\RootTargetInterface&\Countable)',
                PhpType::union(PhpType::list(PhpType::Int), RootTargetInterface::class),
                'param',
            ),
            'Could not create '
                . CollectionDeclarationFixture::create(
                    'array|(\Eventjet\Json\Test\Acceptance\Fixtures\RootTargetInterface&\Countable)',
                    PhpType::union(PhpType::list(PhpType::Int), RootTargetInterface::class),
                    'param',
                )
                . ' from the JSON object: Field value uses unsupported intersection type Eventjet\Json\Test\Acceptance\Fixtures\RootTargetInterface&Countable. JSON does not identify a concrete class to instantiate.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    private static function collectionDeclarations(): iterable
    {
        yield 'union map member requires an item declaration' => [
            '{}',
            CollectionDeclarationFixture::create('array|\ArrayObject', 'list<int>|ArrayObject', 'var'),
            'Could not create '
                . CollectionDeclarationFixture::create('array|\ArrayObject', 'list<int>|ArrayObject', 'var')
                . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'collection union declaration must match its native members' => [
            '{}',
            CollectionDeclarationFixture::create(
                'array|\Eventjet\Json\Test\Acceptance\Fixtures\StringBackedStatus|string',
                PhpType::union(PhpType::list(PhpType::Int), StringBackedStatus::class, PhpType::String, PhpType::Bool),
                'param',
            ),
            'Could not create '
                . CollectionDeclarationFixture::create(
                    'array|\Eventjet\Json\Test\Acceptance\Fixtures\StringBackedStatus|string',
                    PhpType::union(
                        PhpType::list(PhpType::Int),
                        StringBackedStatus::class,
                        PhpType::String,
                        PhpType::Bool,
                    ),
                    'param',
                )
                . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @param, @phpstan-param, @psalm-param, or @phan-param with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'array union property requires a collection declaration' => [
            '{}',
            ArrayScalarUnionPublicProperty::class,
            'Could not create Eventjet\Json\Test\Acceptance\Fixtures\ArrayScalarUnionPublicProperty from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
    }
}
