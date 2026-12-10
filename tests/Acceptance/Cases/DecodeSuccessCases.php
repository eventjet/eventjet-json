<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

/** @internal */
final class DecodeSuccessCases
{
    /**
     * @api Called by PHPUnit through DataProviderExternal.
     * @return iterable<string, array{DecodeSuccess}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     * @throws \JsonException
     */
    public static function cases(): iterable
    {
        foreach (self::successes() as $label => $case) {
            yield $label => [$case];
        }
    }

    /**
     * The type of every case that validation accepts, with the case to decode after validating, and declarations that
     * only validation reaches.
     *
     * @api Called by PHPUnit through DataProviderExternal.
     * @return iterable<string, array{TypeValidation}>
     * @throws \ReflectionException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     * @throws \JsonException
     */
    public static function types(): iterable
    {
        foreach (self::successes() as $label => $case) {
            if ($case->validation !== null) {
                continue;
            }
            yield $label => [TypeValidation::ofSuccess($case)];
        }
        foreach (TypeValidationCases::valid() as $label => $case) {
            yield $label => [$case];
        }
    }

    /**
     * @return iterable<string, DecodeSuccess>
     * @throws \ReflectionException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     * @throws \JsonException
     */
    public static function successes(): iterable
    {
        yield from ObjectRoundTripCases::successes();
        yield from PhpDocReadingCases::successes();
        yield from RootCollectionRoundTripCases::successes();
        yield from JsonFormattingRoundTripCases::successes();
        yield from EmptyShapeRoundTripCases::successes();
        yield from SupportedDocumentRoundTripCases::successes();
        yield from ConstructorDefaultCases::successes();
        yield from UnknownFieldCases::successes();
        yield from ParserSyntaxDecodeCases::successes();
        yield from EscapeDecodeCases::successes();
        yield from ConstantWildcardCases::successes();
        yield from DecodableGrammarCases::successes();
        yield from ImportedLiteralCases::successes();
        yield from MappedVisibilityCases::successes();
    }
}
