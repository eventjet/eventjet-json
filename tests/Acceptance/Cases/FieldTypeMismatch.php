<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;

/** @internal */
final class FieldTypeMismatch
{
    /**
     * A JSON object whose member `value` has the wrong type for the field `value` of the class.
     *
     * @param class-string $class
     * @param string $value The JSON value of the member.
     * @param string $printed The type that the decoder prints for the field.
     * @param string $given The type that the decoder prints for the value.
     * @return array{string, class-string, string, DecodeErrorKind}
     */
    public static function of(string $class, string $value, string $printed, string $given): array
    {
        return [
            '{"value":' . $value . '}',
            $class,
            'Could not create '
                . $class
                . ' from the JSON object: Field value must be of type '
                . $printed
                . ', '
                . $given
                . ' given.',
            DecodeErrorKind::InvalidValue,
        ];
    }
}
