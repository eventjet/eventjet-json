<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

/**
 * Messages for types that validateType() judges differently than decode() suggests, see
 * {@see DecodeFailure::validatedAs()} and {@see DecodeSuccess::rejectedByValidation()}.
 *
 * @internal
 */
final class ValidationOverrides
{
    public static function unknownClassMessage(string $class, string $unknown): string
    {
        return (
            'Could not create '
            . $class
            . ' from the JSON object: Field value uses unknown class '
            . $unknown
            . ', which cannot be instantiated directly. JSON does not identify a concrete class to instantiate.'
        );
    }
}
