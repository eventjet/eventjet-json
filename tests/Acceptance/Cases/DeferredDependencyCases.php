<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Closure;
use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\JsonType;
use Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields;
use Eventjet\Json\Test\Acceptance\Fixtures\StringBackedStatus;
use RuntimeException;

use function class_alias;

/**
 * A declaration that names a class that does not exist yet decodes once the class exists. Each case defines a class
 * alias, so it runs in a process of its own.
 *
 * @internal
 */
final class DeferredDependencyCases
{
    private const string SCALARS = '{"string":"a","integer":1,"float":1.5,"boolean":true}';

    /** @return array<string, Closure(): list<LoadingStep>> */
    public static function loading(): array
    {
        $cases = [];
        $unknown = ', which cannot be instantiated directly. JSON does not identify a concrete class to instantiate.';
        foreach ([
            'a constructor parameter' => [
                'DeferredParameterClass',
                'DeferredParameterClass',
                'param',
                'uses unknown class DeferredParameterClass' . $unknown,
                DecodeErrorKind::UnsupportedDeclaration,
            ],
            'a property' => [
                'DeferredPropertyClass',
                'DeferredPropertyClass',
                'var',
                'uses unknown class DeferredPropertyClass' . $unknown,
                DecodeErrorKind::UnsupportedDeclaration,
            ],
            'a union member' => [
                'DeferredUnionClass|int',
                'DeferredUnionClass',
                'var',
                'must be of type DeferredUnionClass|int, stdClass given.',
                DecodeErrorKind::InvalidValue,
            ],
        ] as $label => [$native, $dependency, $tag, $error, $kind]) {
            $cases['a class defined after a failed decode, in ' . $label] =
                /** @return list<LoadingStep> */
                static function () use ($native, $dependency, $tag, $error, $kind): array {
                    $class = CollectionDeclarationFixture::create($native, '', $tag);
                    $scalars = new ScalarFields('a', 1, 1.5, true);
                    return self::steps(
                        DecodeFailure::of(
                            '{"value":' . self::SCALARS . '}',
                            static fn(): string => $class,
                            'Could not create ' . $class . ' from the JSON object: Field value ' . $error,
                            $kind,
                        ),
                        /** @throws \ReflectionException */
                        static fn(): object => CollectionDeclarationFixture::instance($class, $tag, $scalars),
                        self::alias(ScalarFields::class, $dependency),
                    );
                };
        }
        $cases['an enum defined after a failed decode, in a union member'] =
            /** @return list<LoadingStep> */
            static function (): array {
                $class = CollectionDeclarationFixture::create('DeferredUnionEnum|int', '', 'var');
                return self::steps(
                    DecodeFailure::of(
                        '{"value":"ready"}',
                        static fn(): string => $class,
                        'Could not create '
                        . $class
                        . ' from the JSON object: Field value must be of type DeferredUnionEnum|int, string given.',
                        DecodeErrorKind::InvalidValue,
                    ),
                    /** @throws \ReflectionException */
                    static fn(): object => CollectionDeclarationFixture::instance(
                        $class,
                        'var',
                        StringBackedStatus::Ready,
                    ),
                    self::alias(StringBackedStatus::class, 'DeferredUnionEnum'),
                );
            };
        $cases['a root list item class defined after a failed decode'] =
            /** @return list<LoadingStep> */
            static function (): array {
                $scalars = new ScalarFields('a', 1, 1.5, true);
                return self::steps(
                    DecodeFailure::of(
                        '[' . self::SCALARS . ']',
                        /** @return JsonType<list<object>> */
                        static fn(): JsonType => JsonType::array(self::className('DeferredRootItem')),
                        'Could not create DeferredRootItem from the JSON object: Class "DeferredRootItem" does not exist',
                        DecodeErrorKind::UnsupportedDeclaration,
                    ),
                    /** @return list<ScalarFields> */
                    static fn(): array => [$scalars],
                    self::alias(ScalarFields::class, 'DeferredRootItem'),
                );
            };
        return $cases;
    }

    /**
     * @param DecodeFailure $failure How the document fails to decode before the dependency exists.
     * @param Closure(): mixed $expected
     * @param Closure(): void $define
     * @return list<LoadingStep>
     */
    private static function steps(DecodeFailure $failure, Closure $expected, Closure $define): array
    {
        return [
            new LoadingStep([$failure]),
            new LoadingStep([DecodeSuccess::expecting(($failure->json)(), $failure->type, $expected)], before: $define),
        ];
    }

    /** @return class-string */
    private static function className(string $name): string
    {
        /** @var class-string */
        return $name;
    }

    /**
     * @param class-string $class
     * @param non-empty-string $alias
     * @return Closure(): void
     */
    private static function alias(string $class, string $alias): Closure
    {
        return (
            /** @throws RuntimeException */
            static function () use ($class, $alias): void {
                $defined = class_alias($class, $alias);
                if (!$defined) {
                    throw new RuntimeException('Could not define ' . $alias . '.');
                }
            }
        );
    }
}
