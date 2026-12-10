<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Parity;

use Eventjet\Json\Internal\PhpDocLexer;
use Eventjet\Json\Internal\PhpDocSyntaxError;
use Eventjet\Json\Internal\PhpDocTokens;
use Eventjet\Json\Internal\PhpDocType;
use Eventjet\Json\Internal\PhpDocTypeParser;
use Eventjet\Json\Internal\PhpDocTypeTree;

/** @internal */
final class StandaloneType
{
    /** Parses a standalone type such as `list<int>` with the decoder's parser. */
    public static function parse(string $source): PhpDocType|null
    {
        $tokens = PhpDocTokens::of($source);
        try {
            $type = PhpDocTypeParser::type($tokens);
        } catch (PhpDocSyntaxError) {
            return null;
        }
        $complete = $tokens->is(PhpDocLexer::END);
        return $complete ? PhpDocTypeTree::limit($type) : null;
    }
}
