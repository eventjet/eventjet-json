<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Closure;
use Eventjet\Json\DecodeError;
use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\JsonType;
use PHPUnit\Framework\Assert;
use Throwable;

use function is_string;

/**
 * A JSON document, a type it does not decode to, the error that decode() returns, and the message of the error that
 * validateType() returns for the type.
 *
 * @internal
 */
final class DecodeFailure
{
    /** The message of the error that validateType() returns for the type, if any. */
    public private(set) string|null $validation;

    /**
     * validateType() returns the message of a failure caused by the declaration, and nothing for any other failure.
     *
     * @param Closure(): string $json
     * @param Closure(): (class-string|JsonType<list<mixed>|object>) $type
     * @param Closure(mixed, string): void $verify Checks that the decoded value is the expected error.
     */
    private function __construct(
        public readonly Closure $json,
        public readonly Closure $type,
        public readonly Closure $verify,
        public readonly string $message,
        public readonly DecodeErrorKind $kind,
    ) {
        $this->validation = $kind === DecodeErrorKind::UnsupportedDeclaration ? $message : null;
    }

    /**
     * @param class-string|Closure(): (class-string|JsonType<list<mixed>|object>) $type
     * @param Throwable|null $previous The exception that the error must wrap, if any.
     */
    public static function of(
        string $json,
        string|Closure $type,
        string $message,
        DecodeErrorKind $kind,
        Throwable|null $previous = null,
    ): self {
        return new self(
            static fn(): string => $json,
            is_string($type) ? static fn(): string => $type : $type,
            static function (mixed $decoded) use ($message, $kind, $previous): void {
                Assert::assertTrue($decoded instanceof DecodeError);
                Assert::assertSame($message, $decoded->getMessage());
                Assert::assertSame($kind, $decoded->kind);
                Assert::assertSame(0, $decoded->getCode());
                Assert::assertFalse($decoded->getPrevious() instanceof DecodeError);
                if ($previous !== null) {
                    Assert::assertSame($previous, $decoded->getPrevious());
                }
            },
            $message,
            $kind,
        );
    }

    /**
     * The same case, for a type that validateType() judges differently than the kind of this failure suggests.
     */
    public function validatedAs(string|null $validation): self
    {
        $case = clone $this;
        $case->validation = $validation;
        return $case;
    }
}
