<?php

declare(strict_types=1);

namespace Eventjet\Json\Internal;

use UnitEnum;

use function class_exists;
use function enum_exists;
use function interface_exists;

/**
 * Looks up declared types by name. A lookup may run the autoloader, so callers branch on the result, not on the call.
 *
 * @internal
 */
final class DeclaredTypes
{
    /** @return class-string|null The name if it names a class or an enum. */
    public static function classNamed(string $name): string|null
    {
        return self::named($name, class_exists(...));
    }

    /** @return class-string|null The name if it names a class, an enum, or an interface. */
    public static function classOrInterfaceNamed(string $name): string|null
    {
        return self::named($name, self::classOrInterfaceExists(...));
    }

    /** @return class-string<UnitEnum>|null The name if it names an enum. */
    public static function enumNamed(string $name): string|null
    {
        $exists = enum_exists($name);
        if (!$exists) {
            return null;
        }
        /** @var class-string<UnitEnum> $name */
        return $name;
    }

    private static function classOrInterfaceExists(string $name): bool
    {
        $class = class_exists($name);
        return $class || interface_exists($name);
    }

    /**
     * @param callable(string): bool $exists
     * @return class-string|null
     */
    private static function named(string $name, callable $exists): string|null
    {
        $found = $exists($name);
        if (!$found) {
            return null;
        }
        /** @var class-string $name */
        return $name;
    }
}
