<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Fixtures\Discriminated;

final class Triangle
{
    /** @var 1 */
    public int $version = 1;

    /**
     * Repeats 'tri' so that a discriminator may declare one value twice in the same class.
     *
     * @param 'triangle'|'tri'|'delta'|'tri' $type
     */
    public function __construct(
        public string $type,
        public int $base,
    ) {}
}
