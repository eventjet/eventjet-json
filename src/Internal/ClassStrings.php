<?php

declare(strict_types=1);

namespace Eventjet\Json\Internal;

use UnitEnum;

use function class_exists;
use function enum_exists;
use function interface_exists;

/**
 * Turns a name into a class-string if a type of that name exists. A lookup may run the autoloader, so callers branch
 * on the result, not on the call. Callers that need the narrowed name use these methods; callers that need only a yes
 * or no store the result of class_exists() or enum_exists() in a local variable instead.
 *
 * @internal
 */
final class ClassStrings
{
    /** @return class-string|null The name if it names a class or an enum. */
    public static function ofClass(string $name): string|null
    {
        return self::named($name, class_exists(...));
    }

    /** @return class-string|null The name if it names a class, an enum, or an interface. */
    public static function ofClassOrInterface(string $name): string|null
    {
        return self::named($name, self::classOrInterfaceExists(...));
    }

    /** @return class-string<UnitEnum>|null The name if it names an enum. */
    public static function ofEnum(string $name): string|null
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
     * Takes the check as a callable because mago reports the @var below as redundant right after an inline check, and
     * Psalm needs it to narrow the name.
     *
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
