<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Parity\Reference;

use PHPStan\PhpDocParser\Ast\Attribute;
use PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprFloatNode;
use PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprIntegerNode;
use PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprNode;
use PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprStringNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;

use function floatval;
use function str_replace;
use function strtr;

/**
 * Names the constant expressions of a type like the decoder does, and collects its number literals with the values
 * that PHPStan's ConstExprNodeResolver and TypeNodeResolver give them: `(int)` or `(float)` of the literal as
 * phpdoc-parser writes it.
 *
 * @internal
 */
final class PhpStanConstants
{
    /** @var list<PhpStanNumber> */
    private array $numbers = [];

    /** @param list<array{string, int, int}> $tokens The tokens that the constant expressions were parsed from. */
    public function __construct(
        private readonly array $tokens,
    ) {}

    /**
     * Returns the name of a constant expression. Integers are in decimal, floats and constants keep their source
     * spelling without digit separators, and strings are quoted with only the quote and backslashes escaped.
     */
    public function name(ConstExprNode $node): string
    {
        return $this->read($node, bound: false);
    }

    /** Returns the name of a bound of an integer range such as `int<0, max>`. */
    public function bound(ConstExprNode $node): string
    {
        return $this->read($node, bound: true);
    }

    /** Returns the name of an array shape key. */
    public function key(ConstExprNode|IdentifierTypeNode|null $key): string|null
    {
        return match (true) {
            $key === null => null,
            $key instanceof IdentifierTypeNode => $key->name,
            default => $this->name($key),
        };
    }

    /** @return list<PhpStanNumber> */
    public function numbers(): array
    {
        return $this->numbers;
    }

    private function read(ConstExprNode $node, bool $bound): string
    {
        if ($node instanceof ConstExprStringNode) {
            $quote = $node->quoteType === ConstExprStringNode::SINGLE_QUOTED ? "'" : '"';
            return $quote . strtr($node->value, ['\\' => '\\\\', $quote => '\\' . $quote]) . $quote;
        }
        if ($node instanceof ConstExprIntegerNode) {
            $this->numbers[] = new PhpStanNumber($this->source($node), (int) $node->value, $bound);
        }
        if ($node instanceof ConstExprFloatNode) {
            $this->numbers[] = new PhpStanNumber($node->value, floatval($node->value), $bound);
        }
        return (string) $node;
    }

    /** Returns the source spelling of an integer without digit separators, which phpdoc-parser writes in decimal. */
    private function source(ConstExprIntegerNode $node): string
    {
        /** @var int $start phpdoc-parser records it, because the reader asks for token indexes. */
        $start = $node->getAttribute(Attribute::START_INDEX);
        return str_replace('_', replace: '', subject: $this->tokens[$start][Lexer::VALUE_OFFSET] ?? $node->value);
    }
}
