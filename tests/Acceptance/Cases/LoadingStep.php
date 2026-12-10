<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Closure;
use PHPUnit\Framework\Assert;

use function class_exists;
use function in_array;
use function str_starts_with;

/**
 * Decodes documents, then checks which classes the decodes loaded and which names they asked autoloaders for.
 *
 * @internal
 */
final readonly class LoadingStep
{
    /**
     * @param list<DecodeSuccess|DecodeFailure> $decodes
     * @param list<string> $unloaded Classes that the decodes must neither load nor ask autoloaders for.
     * @param list<string> $loaded Classes that must be loaded after the decodes.
     * @param bool $libraryOnly Whether the decodes may ask autoloaders for the library's own classes only.
     * @param (Closure(): void)|null $before Runs before the decodes, for example to define a class that an earlier
     *     step decoded without.
     */
    public function __construct(
        public array $decodes,
        public array $unloaded = [],
        public array $loaded = [],
        public bool $libraryOnly = false,
        public Closure|null $before = null,
    ) {}

    /** @param list<string> $requested The names that the decodes asked autoloaders for. */
    public function assertLoading(array $requested): void
    {
        foreach ($this->unloaded as $class) {
            Assert::assertFalse(class_exists($class, autoload: false), $class);
            Assert::assertFalse(in_array($class, $requested, strict: true), $class);
        }
        foreach ($this->loaded as $class) {
            Assert::assertTrue(class_exists($class, autoload: false), $class);
        }
        if (!$this->libraryOnly) {
            return;
        }
        foreach ($requested as $class) {
            Assert::assertTrue(
                str_starts_with($class, 'Eventjet\\Json\\') && !str_starts_with($class, 'Eventjet\\Json\\Test\\'),
                $class,
            );
        }
    }
}
