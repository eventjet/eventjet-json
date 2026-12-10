<?php

declare(strict_types=1);

namespace Eventjet\Json\Internal\Schema\Keyword;

use Eventjet\Json\Internal\Schema\Annotations;
use Eventjet\Json\Internal\Schema\Keyword;
use Eventjet\Json\Internal\Schema\Node;
use Eventjet\Json\Internal\Schema\Run;
use Override;

use function array_slice;
use function count;
use function is_array;
use function max;

/** `prefixItems`, and `items` with an array of schemas. @internal */
final readonly class PrefixItemsKeyword implements Keyword
{
    /** @param list<Node> $schemas */
    public function __construct(
        private string $name,
        private array $schemas,
    ) {}

    #[Override]
    public function check(
        mixed $value,
        Run $run,
        string $instanceLocation,
        string $keywordLocation,
        Annotations|null $annotations,
    ): bool {
        if (!is_array($value)) {
            return true;
        }
        $valid = true;
        $schemas = array_slice($this->schemas, offset: 0, length: count($value));
        foreach ($schemas as $index => $schema) {
            $ip = $run->path($instanceLocation, $index);
            $kp = $run->path($keywordLocation, $this->name, $index);
            // Arrays arrive as lists, so the item exists. The fallback only tells Mago so.
            $matches = $schema->evaluate($value[$index] ?? null, $run, $ip, $kp, null);
            if ($matches) {
                continue;
            }
            $valid = false;
        }
        if ($annotations !== null) {
            $annotations->items = max($annotations->items, count($schemas));
        }
        return $valid;
    }

    #[Override]
    public function inPlace(): array
    {
        return [];
    }
}
