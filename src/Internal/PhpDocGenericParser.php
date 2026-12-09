<?php

declare(strict_types=1);

namespace Eventjet\Json\Internal;

/**
 * Parses generic arguments such as `<string, int>` and template declarations with phpstan/phpdoc-parser 2.x's grammar.
 *
 * @internal
 */
final class PhpDocGenericParser
{
    /**
     * Parses the generic arguments of the given type name, starting at `<`. The type is null if an argument has a
     * variance, declares a template, or is the `*` wildcard.
     *
     * @throws PhpDocSyntaxError
     */
    public static function generic(PhpDocTokens $tokens, string $name): PhpDocType|null
    {
        $state = $tokens->state;
        $tokens->consume(PhpDocLexer::OPEN_ANGLE_BRACKET);
        $state->skipLineEnds();
        $arguments = [];
        $more = true;
        while ($more) {
            $arguments[] = self::argument($tokens);
            $state->skipLineEnds();
            $more = $tokens->tryConsume(PhpDocLexer::COMMA);
            $state->skipLineEnds();
            $more = $more && !$tokens->is(PhpDocLexer::CLOSE_ANGLE_BRACKET);
        }
        $state->flushComments();
        $tokens->consume(PhpDocLexer::CLOSE_ANGLE_BRACKET);
        return PhpDocTypeTree::named($name, $arguments);
    }

    /**
     * Parses a template such as `T of Foo = Bar`, without a description.
     *
     * @throws PhpDocSyntaxError
     */
    public static function template(PhpDocTokens $tokens): void
    {
        $tokens->consume(PhpDocLexer::IDENTIFIER);
        foreach ([['of', 'as'], ['super'], ['=']] as $keywords) {
            $bound = self::keyword($tokens, $keywords);
            if ($bound) {
                PhpDocTypeParser::type($tokens);
            }
        }
    }

    /**
     * Parses templates in angle brackets, such as the `<T, U of Foo>` of a callable type or a type alias, starting at
     * `<`.
     *
     * @throws PhpDocSyntaxError
     */
    public static function templates(PhpDocTokens $tokens): void
    {
        $state = $tokens->state;
        $tokens->next();
        $more = true;
        while ($more) {
            $state->skipLineEnds();
            self::template($tokens);
            // phpdoc-parser attaches the comments read so far to the template.
            $state->flushComments();
            $state->skipLineEnds();
            $more = $tokens->tryConsume(PhpDocLexer::COMMA);
            $state->skipLineEnds();
            $more = $more && !$tokens->is(PhpDocLexer::CLOSE_ANGLE_BRACKET);
        }
        $tokens->consume(PhpDocLexer::CLOSE_ANGLE_BRACKET);
    }

    /**
     * Parses a template declared in a generic argument, such as `T of Foo`, if one follows. Otherwise, the tokens stay
     * where they are.
     *
     * @throws PhpDocSyntaxError
     */
    public static function tryTemplateDeclaration(PhpDocTokens $tokens): bool
    {
        if (!$tokens->is(PhpDocLexer::IDENTIFIER)) {
            return false;
        }
        $state = $tokens->state;
        $state->push();
        $tokens->next();
        $declared = self::keyword($tokens, ['of', 'as']);
        $state->rollback();
        if (!$declared) {
            return false;
        }
        $tokens->next();
        self::keyword($tokens, ['of', 'as']);
        // phpdoc-parser attaches the comments read so far to the template, not to its bound.
        $state->flushComments();
        PhpDocTypeParser::type($tokens);
        return true;
    }

    /** @throws PhpDocSyntaxError */
    private static function argument(PhpDocTokens $tokens): PhpDocType|null
    {
        if ($tokens->is(PhpDocLexer::WILDCARD)) {
            $tokens->next();
            // phpdoc-parser attaches the comments read so far to the wildcard, like to any other type.
            $tokens->state->flushComments();
            return null;
        }
        $variance = self::keyword($tokens, ['contravariant', 'covariant']);
        if ($variance) {
            PhpDocTypeParser::type($tokens);
            return null;
        }
        $declared = self::tryTemplateDeclaration($tokens);
        return $declared ? null : PhpDocTypeParser::type($tokens);
    }

    /**
     * Consumes the first of the given keywords that follows.
     *
     * @param non-empty-list<string> $keywords
     */
    private static function keyword(PhpDocTokens $tokens, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (!$tokens->isValue($keyword)) {
                continue;
            }
            $tokens->next();
            return true;
        }
        return false;
    }
}
