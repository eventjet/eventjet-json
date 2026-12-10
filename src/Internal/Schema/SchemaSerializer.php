<?php

declare(strict_types=1);

namespace Eventjet\Json\Internal\Schema;

use Eventjet\Json\Schema\Draft201909;
use Eventjet\Json\Schema\Draft202012;
use Eventjet\Json\Schema\Draft4;
use Eventjet\Json\Schema\Draft6;
use Eventjet\Json\Schema\Draft7;
use UnexpectedValueException;

use function get_object_vars;
use function in_array;
use function sprintf;

/**
 * Writes a schema object as the JSON object of its keywords, from the JSON names that the schema class lists, so that
 * it neither reads nor checks the #[Field] attributes the way decoding does.
 *
 * @internal
 */
final class SchemaSerializer
{
    /**
     * Returns the keywords that are not null under their JSON names, followed by the unknown keywords.
     *
     * @param array<string, string> $names The JSON names of the properties whose names differ from them.
     * @throws UnexpectedValueException If an unknown keyword has the JSON name of a keyword of the class.
     */
    public static function serialize(Draft4|Draft6|Draft7|Draft201909|Draft202012 $schema, array $names): object
    {
        /** @var array<string, array<array-key, mixed>|object|bool|int|float|string|null> $properties */
        $properties = get_object_vars($schema);
        $unknown = $schema->unknownKeywords;
        unset($properties['unknownKeywords']);
        $keywords = [];
        $declared = [];
        foreach ($properties as $property => $value) {
            $name = $names[$property] ?? $property;
            $declared[] = $name;
            if ($value === null) {
                continue;
            }
            $keywords[$name] = $value;
        }
        foreach ($unknown as $keyword => $_) {
            if (in_array($keyword, $declared, strict: true)) {
                throw new UnexpectedValueException(sprintf(
                    'Cannot encode %s, because its property unknownKeywords holds a member named "%s", which is the JSON name of a declared field.',
                    $schema::class,
                    $keyword,
                ));
            }
        }
        return (object) ($keywords + $unknown);
    }
}
