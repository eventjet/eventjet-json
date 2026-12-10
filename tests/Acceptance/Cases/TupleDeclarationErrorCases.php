<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;

/** @internal */
final class TupleDeclarationErrorCases
{
    /**
     * @return iterable<string, array{0: string, 1: class-string|\Closure(): \Eventjet\Json\JsonType<list<mixed>|object>, 2: string, 3: DecodeErrorKind, 4?: \Throwable}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    public static function errors(): iterable
    {
        yield 'tuple declaration cannot require an item after an optional item' => [
            '{}',
            CollectionDeclarationFixture::create('array', 'array{0?: int, string}', 'var'),
            'Could not create '
                . CollectionDeclarationFixture::create('array', 'array{0?: int, string}', 'var')
                . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'tuple integer range rejects reversed bounds' => [
            '{}',
            CollectionDeclarationFixture::create('array', 'array{int<max, min>}', 'param'),
            'Could not create '
                . CollectionDeclarationFixture::create('array', 'array{int<max, min>}', 'param')
                . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @param, @phpstan-param, @psalm-param, or @phan-param with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'tuple integer range rejects a third bound' => [
            '{}',
            CollectionDeclarationFixture::create('array', 'array{int<min, max, 0>}', 'param'),
            'Could not create '
                . CollectionDeclarationFixture::create('array', 'array{int<min, max, 0>}', 'param')
                . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @param, @phpstan-param, @psalm-param, or @phan-param with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'tuple declaration rejects an unsupported nested map' => [
            '{}',
            CollectionDeclarationFixture::create('array', 'list<array{list<array<string, int>>}>', 'var'),
            'Could not create '
                . CollectionDeclarationFixture::create('array', 'list<array{list<array<string, int>>}>', 'var')
                . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'tuple indices must start at zero' => [
            '{}',
            CollectionDeclarationFixture::create('array', 'array{1: int}', 'var'),
            'Could not create '
                . CollectionDeclarationFixture::create('array', 'array{1: int}', 'var')
                . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'tuple indices must be integers' => [
            '{}',
            CollectionDeclarationFixture::create('array', 'array{a: int}', 'var'),
            'Could not create '
                . CollectionDeclarationFixture::create('array', 'array{a: int}', 'var')
                . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
        yield 'tuple union rejects a generic null declaration' => [
            '{}',
            CollectionDeclarationFixture::create('array', 'list<array{0: int}|null<string>>', 'param'),
            'Could not create '
                . CollectionDeclarationFixture::create('array', 'list<array{0: int}|null<string>>', 'param')
                . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @param, @phpstan-param, @psalm-param, or @phan-param with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        ];
    }
}
