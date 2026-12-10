<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Closure;
use Eventjet\Json\JsonType;
use Eventjet\Json\Test\Acceptance\Fixtures\ScalarFields;
use Eventjet\Json\Test\Acceptance\Fixtures\StringBackedStatus;
use RuntimeException;

use function class_alias;

/**
 * A declaration that names a class that does not exist yet decodes once the class exists.
 *
 * @internal
 */
final class DeferredDependencyCases
{
    private const string SCALARS = '{"string":"a","integer":1,"float":1.5,"boolean":true}';

    /** @return iterable<string, DecodeSuccess> */
    public static function successes(): iterable
    {
        $scalars = new ScalarFields('a', 1, 1.5, true);
        foreach ([
            'a constructor parameter' => ['DeferredParameterClass', 'DeferredParameterClass', 'param'],
            'a property' => ['DeferredPropertyClass', 'DeferredPropertyClass', 'var'],
            'a union member' => ['DeferredUnionClass|int', 'DeferredUnionClass', 'var'],
        ] as $label => [$native, $dependency, $tag]) {
            $class = CollectionDeclarationFixture::create($native, '', $tag);
            yield 'a class defined after a failed decode, in ' . $label => DecodeSuccess::afterDefining(
                '{"value":' . self::SCALARS . '}',
                static fn(): string => $class,
                /** @throws \ReflectionException */
                static fn(): object => CollectionDeclarationFixture::instance($class, $tag, $scalars),
                self::alias(ScalarFields::class, $dependency),
            );
        }
        $enumUnion = CollectionDeclarationFixture::create('DeferredUnionEnum|int', '', 'var');
        yield 'an enum defined after a failed decode, in a union member' => DecodeSuccess::afterDefining(
            '{"value":"ready"}',
            static fn(): string => $enumUnion,
            /** @throws \ReflectionException */
            static fn(): object => CollectionDeclarationFixture::instance($enumUnion, 'var', StringBackedStatus::Ready),
            self::alias(StringBackedStatus::class, 'DeferredUnionEnum'),
        );
        yield 'a root list item class defined after a failed decode' => DecodeSuccess::afterDefining(
            '[' . self::SCALARS . ']',
            /** @return JsonType<list<object>> */
            static fn(): JsonType => JsonType::array(self::className('DeferredRootItem')),
            /** @return list<ScalarFields> */
            static fn(): array => [$scalars],
            self::alias(ScalarFields::class, 'DeferredRootItem'),
        );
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
