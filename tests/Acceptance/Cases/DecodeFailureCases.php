<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

/** @internal */
final class DecodeFailureCases
{
    /**
     * @api Called by PHPUnit through DataProviderExternal.
     * @return iterable<string, array{DecodeFailure}>
     * @throws \ReflectionException
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     */
    public static function cases(): iterable
    {
        foreach (self::failures() as $label => $case) {
            yield $label => [$case];
        }
    }

    /**
     * What validateType() returns for the type of every decode failure, of every decodable case that validation
     * rejects, and of declarations that only validation reaches.
     *
     * @api Called by PHPUnit through DataProviderExternal.
     * @return iterable<string, array{TypeValidation}>
     * @throws \ReflectionException
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     */
    public static function validations(): iterable
    {
        foreach (self::failures() as $label => $case) {
            yield 'decode failure: ' . $label => [TypeValidation::ofFailure($case)];
        }
        foreach (DecodeSuccessCases::successes() as $label => $case) {
            if ($case->validation === null) {
                continue;
            }
            yield 'decodable: ' . $label => [TypeValidation::ofSuccess($case)];
        }
        foreach (TypeValidationCases::invalid() as $label => $case) {
            yield 'declaration: ' . $label => [$case];
        }
    }

    /**
     * @return iterable<string, DecodeFailure>
     * @throws \ReflectionException
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     */
    private static function failures(): iterable
    {
        yield from DecodeErrorCases::errors();
        yield from PhpDocReadingCases::errors();
        yield from PhpDocTagCases::errors();
        yield from PhpDocDocumentCases::errors();
        yield from NumericObjectKeyCases::mismatches();
        yield from AutoloadFailureCases::errors();
        yield from ParserSyntaxDecodeCases::failures();
        yield from EscapeDecodeCases::failures();
        yield from ConstantWildcardCases::failures();
        yield from DecodableGrammarCases::failures();
        yield from ImportedLiteralCases::failures();
        yield from MappedVisibilityCases::failures();
    }
}
