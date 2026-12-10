<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\JsonType;
use Eventjet\Json\Test\Acceptance\Fixtures\FailingAutoloader;

/** @internal */
final class AutoloadFailureCases
{
    /** @return iterable<string, DecodeFailure> */
    public static function errors(): iterable
    {
        $class = FailingAutoloader::target();
        $message = 'Could not create ' . $class . ' from the JSON object: Autoloader failed.';
        foreach ([
            'object' => ['{}', static fn(): string => $class],
            'string' => ['"ready"', static fn(): string => $class],
            'root list' => ['[]', static fn(): JsonType => JsonType::array($class)],
        ] as $label => [$json, $type]) {
            yield 'autoloader failure for the target, ' . $label => DecodeFailure::of(
                $json,
                $type,
                $message,
                DecodeErrorKind::UnsupportedDeclaration,
                FailingAutoloader::failure(),
            );
        }
    }
}
