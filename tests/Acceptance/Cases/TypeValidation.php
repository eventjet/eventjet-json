<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Closure;
use Eventjet\Json\JsonType;

/**
 * A type, the message of the error that validateType() returns for it, and a document to decode after validating.
 *
 * @internal
 */
final readonly class TypeValidation
{
    /**
     * @param Closure(): (class-string|JsonType<list<mixed>|object>) $type
     * @param string|null $message The message of the error that validateType() returns, if any.
     * @param DecodeSuccess|null $decode A case that must decode the same after validating its type.
     */
    private function __construct(
        public Closure $type,
        public string|null $message,
        public DecodeSuccess|null $decode = null,
    ) {}

    public static function ofSuccess(DecodeSuccess $case): self
    {
        return new self($case->type, $case->validation, $case);
    }

    public static function ofFailure(DecodeFailure $case): self
    {
        return new self($case->type, $case->validation);
    }

    /** @param Closure(): (class-string|JsonType<list<mixed>|object>) $type */
    public static function accepting(Closure $type): self
    {
        return new self($type, null);
    }

    /** @param Closure(): (class-string|JsonType<list<mixed>|object>) $type */
    public static function rejecting(Closure $type, string $message): self
    {
        return new self($type, $message);
    }
}
