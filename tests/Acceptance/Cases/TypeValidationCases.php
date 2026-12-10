<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\JsonType;
use Eventjet\Json\Test\Acceptance\Fixtures\Coordinates;
use InvalidArgumentException;
use ReflectionException;
use RuntimeException;

/** @internal */
final class TypeValidationCases
{
    /**
     * Declarations that decode no case but validate.
     *
     * @return iterable<string, TypeValidation>
     * @throws RuntimeException
     */
    public static function valid(): iterable
    {
        $constructor = CollectionNameSource::load(
            'ValidationThrowingConstructor',
            'final class ValidationThrowingConstructor { public function __construct(public int $value) { throw new RuntimeException("must not run"); } }',
        );
        yield 'constructors are never called' => TypeValidation::accepting(static fn(): string => $constructor);
        $cycle = CollectionNameSource::load(
            'ValidationCycleA',
            'final class ValidationCycleA { public ValidationCycleB $child; } final class ValidationCycleB { public ValidationCycleA $parent; }',
        );
        yield 'mutually recursive declarations' => TypeValidation::accepting(static fn(): string => $cycle);
    }

    /**
     * Declarations that validation rejects, with the message it returns.
     *
     * @return iterable<string, TypeValidation>
     * @throws ReflectionException
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public static function invalid(): iterable
    {
        foreach ([
            FieldDeclarationErrorCases::errors(),
            ConstructionErrorCases::declarations(),
            TupleDeclarationErrorCases::errors(),
            UnsupportedTargetErrorCases::errors(),
            UnsupportedUnionErrorCases::errors(),
            AmbiguousUnionErrorCases::errors(),
            JsonValueErrorCases::declarations(),
            OtherMembersErrorCases::declarations(),
        ] as $cases) {
            foreach ($cases as $label => $case) {
                yield $label => TypeValidation::rejecting($case->type, $case->message);
            }
        }
        foreach (DiscriminatedDeclarationErrorCases::errors() as $label => [$class, $message]) {
            yield $label => TypeValidation::rejecting(static fn(): string => $class, $message);
        }
        $unknown = CollectionNameSource::load(
            'ValidationUnknownChild',
            'final class ValidationUnknownChild { public function __construct(public ?ValidationMissingChild $child = null) {} }',
        );
        yield 'unknown nested class' => TypeValidation::rejecting(
            static fn(): string => $unknown,
            'Could not create '
            . $unknown
            . ' from the JSON object: Field child uses unknown class ValidationMissingChild, which cannot be instantiated directly. JSON does not identify a concrete class to instantiate.',
        );
        yield from self::nested();
    }

    /**
     * @return iterable<string, TypeValidation>
     * @throws RuntimeException
     */
    private static function nested(): iterable
    {
        $invalid = CollectionNameSource::load(
            'ValidationInvalidChild',
            'final class ValidationInvalidChild { public function __construct(public mixed $value) {} }',
        );
        $message =
            'Could not create '
            . $invalid
            . ' from the JSON object: Field value uses unsupported type mixed. The declaration does not provide enough type information to preserve PHP value types and JSON shapes during a round trip.';
        foreach ([
            ['ValidationNullableChild', 'public function __construct(public ?ValidationInvalidChild $child = null) {}'],
            ['ValidationUnionChild', 'public ValidationInvalidChild|string $child;'],
            ['ValidationEmptyList', '/** @var list<ValidationInvalidChild> */ public array $children = [];'],
            [
                'ValidationNestedTuple',
                '/** @var array{list<ArrayObject<string, ValidationInvalidChild>>} */ public array $children;',
            ],
            ['ValidationCollectionUnion', '/** @var list<ValidationInvalidChild|string> */ public array $children;'],
            [
                'ValidationNestedCollectionUnion',
                '/** @var list<list<ValidationInvalidChild>|string> */ public array $children;',
            ],
            [
                'ValidationLaterTupleClass',
                '/** @var array{list<int>, ValidationInvalidChild} */ public array $children;',
            ],
            [
                'ValidationLaterUnionTupleClass',
                '/** @var array{int|string, ValidationInvalidChild} */ public array $children;',
            ],
            ['ValidationCycleError', 'public ?self $next = null; public ValidationInvalidChild $child;'],
            [
                'ValidationFirstConstructorClass',
                'public function __construct(public ?ValidationInvalidChild $first = null, public ?\\'
                    . Coordinates::class
                    . ' $second = null) {}',
            ],
            [
                'ValidationConstructorAndPropertyClass',
                'public function __construct(public ?ValidationInvalidChild $first = null) {} public ?\\'
                    . Coordinates::class
                    . ' $second = null;',
            ],
            [
                'ValidationSecondConstructorClass',
                'public function __construct(public ?\\'
                    . Coordinates::class
                    . ' $first = null, public ?ValidationInvalidChild $second = null) {}',
            ],
            ['ValidationEarlierTupleClass', '/** @var array{ValidationInvalidChild, int} */ public array $children;'],
            [
                'ValidationSecondTupleClass',
                '/** @var array{\\' . Coordinates::class . ', ValidationInvalidChild} */ public array $children;',
            ],
            [
                'ValidationSecondUnionClass',
                '/** @var list<\\' . Coordinates::class . '|list<ValidationInvalidChild>> */ public array $children;',
            ],
            [
                'ValidationNullableNestedList',
                '/** @var list<list<ValidationInvalidChild>|null> */ public array $children;',
            ],
        ] as [$name, $body]) {
            $class = CollectionNameSource::load($name, 'final class ' . $name . ' { ' . $body . ' }');
            yield $name => TypeValidation::rejecting(static fn(): string => $class, $message);
        }
        yield 'invalid root list item' => TypeValidation::rejecting(static fn(): JsonType => JsonType::array(
            $invalid,
        ), $message);
        yield 'invalid root map item' => TypeValidation::rejecting(
            static fn(): JsonType => JsonType::map(JsonType::array($invalid)),
            $message,
        );
    }
}
