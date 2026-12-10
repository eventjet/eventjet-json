<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

/** @internal */
final class UnknownClassMessage
{
    /**
     * The message for a class whose field `value` names a class that is not loaded.
     */
    public static function of(string $class, string $unknown): string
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
