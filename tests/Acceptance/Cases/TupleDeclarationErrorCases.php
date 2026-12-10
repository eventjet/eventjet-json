<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;

/** @internal */
final class TupleDeclarationErrorCases
{
    /**
     * @return iterable<string, DecodeFailure>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    public static function errors(): iterable
    {
        $class = CollectionDeclarationFixture::create('array', 'array{0?: int, string}', 'var');
        yield 'tuple declaration cannot require an item after an optional item' => DecodeFailure::of(
            '{}',
            $class,
            'Could not create '
            . $class
            . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        );
        $class = CollectionDeclarationFixture::create('array', 'array{int<max, min>}', 'param');
        yield 'tuple integer range rejects reversed bounds' => DecodeFailure::of(
            '{}',
            $class,
            'Could not create '
            . $class
            . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @param, @phpstan-param, @psalm-param, or @phan-param with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        );
        $class = CollectionDeclarationFixture::create('array', 'array{int<min, max, 0>}', 'param');
        yield 'tuple integer range rejects a third bound' => DecodeFailure::of(
            '{}',
            $class,
            'Could not create '
            . $class
            . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @param, @phpstan-param, @psalm-param, or @phan-param with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        );
        $class = CollectionDeclarationFixture::create('array', 'list<array{list<array<string, int>>}>', 'var');
        yield 'tuple declaration rejects an unsupported nested map' => DecodeFailure::of(
            '{}',
            $class,
            'Could not create '
            . $class
            . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        );
        $class = CollectionDeclarationFixture::create('array', 'array{1: int}', 'var');
        yield 'tuple indices must start at zero' => DecodeFailure::of(
            '{}',
            $class,
            'Could not create '
            . $class
            . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        );
        $class = CollectionDeclarationFixture::create('array', 'array{a: int}', 'var');
        yield 'tuple indices must be integers' => DecodeFailure::of(
            '{}',
            $class,
            'Could not create '
            . $class
            . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @var, @phpstan-var, @psalm-var, or @phan-var with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        );
        $class = CollectionDeclarationFixture::create('array', 'list<array{0: int}|null<string>>', 'param');
        yield 'tuple union rejects a generic null declaration' => DecodeFailure::of(
            '{}',
            $class,
            'Could not create '
            . $class
            . ' from the JSON object: Field value has a missing or unrecognized collection declaration. Use @param, @phpstan-param, @psalm-param, or @phan-param with list<T>, non-empty-list<T>, array{T1, T2}, non-empty-array<string, T>, or ArrayObject<string, T>, where T is a supported scalar, backed enum, or final class.',
            DecodeErrorKind::UnsupportedDeclaration,
        );
    }
}
