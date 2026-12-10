<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

/** @internal */
final class ObjectRoundTripCases
{
    /**
     * @return iterable<string, DecodeSuccess>
     * @throws \ReflectionException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     */
    public static function successes(): iterable
    {
        foreach (self::objects() as $label => [$object]) {
            yield $label => DecodeSuccess::roundTrip($object);
        }
    }

    /**
     * @return iterable<string, array{object}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     */
    private static function objects(): iterable
    {
        yield from LiteralTypeCases::objects();
        yield from PhpDocKeywordCases::objects();
        yield from FieldMappingCases::objects();
        yield from ObjectHydrationRoundTripCases::objects();
        yield from StringValueRoundTripCases::objects();
        yield from NumericBoundaryRoundTripCases::objects();
        yield from ScalarFieldRoundTripCases::objects();
        yield from NestedValuesRoundTripCases::objects();
        yield from CollectionDeclarationRoundTripCases::objects();
        yield from NameResolutionRoundTripCases::objects();
        yield from CollectionsRoundTripCases::objects();
        yield from AnyKeyMapCases::objects();
        yield from UnionsRoundTripCases::objects();
        yield from EnumsRoundTripCases::objects();
        yield from DiscriminatedUnionCases::objects();
        yield from JsonValueCases::objects();
        yield from SchemaCases::objects();
        yield from OtherMembersCases::objects();
    }
}
