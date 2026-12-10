<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\Test\Acceptance\Fixtures\StringBackedStatus;
use ReflectionClass;

use function defined;

/**
 * Literal types that doc comments import with grouped, aliased, and unusually spelled `use` statements, and how
 * messages print literals and enum cases.
 *
 * @internal
 */
final class ImportedLiteralCases
{
    private const string NAMESPACE = 'ImportingLiterals';

    private static int $copies = 0;

    /**
     * @return iterable<string, DecodeSuccess>
     * @throws \ReflectionException
     * @throws \RuntimeException
     */
    public static function successes(): iterable
    {
        $namespace = self::copy();
        foreach (self::fields() as $label => [$class, , $value]) {
            yield $label => DecodeSuccess::roundTrip(new ReflectionClass(self::className(
                $namespace,
                $class,
            ))->newInstance($value));
        }
    }

    /**
     * @return iterable<string, array{string, class-string, string, DecodeErrorKind}>
     * @throws \RuntimeException
     */
    public static function failures(): iterable
    {
        $namespace = self::copy();
        foreach (self::fields() as $label => [$class, $printed]) {
            $class = self::className($namespace, $class);
            yield $label . ' is printed' => FieldTypeMismatch::of($class, '[]', $printed, 'array');
        }
    }

    /** @return iterable<string, array{string, string, bool|int|string|StringBackedStatus|null}> */
    private static function fields(): iterable
    {
        yield 'a grouped constant import' => ['GroupedConstImport', "'ready'", 'ready'];
        yield 'an aliased grouped constant import' => ['AliasedConstImport', '42', 42];
        yield 'a constant in a mixed group import' => ['MixedGroupConstImport', 'true', true];
        yield 'an aliased constant in a mixed group import' => ['MixedGroupAliasImport', '42', 42];
        yield 'a function import does not import a constant' => ['FunctionImport', '1', 1];
        yield 'a grouped function import does not import a constant' => ['GroupedFunctionImport', '2', 2];
        yield 'a constant import with a leading separator' => ['LeadingSeparatorImport', "'ready'", 'ready'];
        yield 'a group import with a space before the brace' => ['SpacedGroupImport', '42', 42];
        yield 'an uppercase const keyword' => ['UppercaseConstImport', "'ready'", 'ready'];
        yield 'an imported enum case' => [
            'EnumCaseLabel',
            StringBackedStatus::class . '::Ready',
            StringBackedStatus::Ready,
        ];
        yield 'a union of literals' => ['LiteralLabels', "'ready'|42|true|null", null];
    }

    /**
     * Declares a new copy of the fixture classes and returns its namespace. Every call gets classes of its own, so that
     * no case finds a doc comment that an earlier case read.
     *
     * @throws \RuntimeException
     */
    private static function copy(): string
    {
        $namespace = self::NAMESPACE . '\\Copy' . ++self::$copies;
        $status = StringBackedStatus::class;
        $declarations = <<<PHP
                use const ImportedLiteralConstants\\{READY, ANSWER as Answer};
                use ImportedLiteralConstants\\{Unused, const FLAG, const ANSWER as Q};
                use function ImportedLiteralConstants\\SHADOW;
                use function ImportedLiteralConstants\\{GROUPED_SHADOW, other};
                use const \\ImportedLiteralConstants\\READY as LeadingReady;
                use const ImportedLiteralConstants\\ {ANSWER as Spaced};
                use CONST ImportedLiteralConstants\\{READY as Upper};
                use {$status};
                const SHADOW = 1;
                const GROUPED_SHADOW = 2;
                final class GroupedConstImport { /** @param READY \$value */ public function __construct(public string \$value) {} }
                final class AliasedConstImport { /** @param Answer \$value */ public function __construct(public int \$value) {} }
                final class MixedGroupConstImport { /** @param FLAG \$value */ public function __construct(public bool \$value) {} }
                final class MixedGroupAliasImport { /** @param Q \$value */ public function __construct(public int \$value) {} }
                final class FunctionImport { /** @param SHADOW \$value */ public function __construct(public int \$value) {} }
                final class GroupedFunctionImport { /** @param GROUPED_SHADOW \$value */ public function __construct(public int \$value) {} }
                final class LeadingSeparatorImport { /** @param LeadingReady \$value */ public function __construct(public string \$value) {} }
                final class SpacedGroupImport { /** @param Spaced \$value */ public function __construct(public int \$value) {} }
                final class UppercaseConstImport { /** @param Upper \$value */ public function __construct(public string \$value) {} }
                final class EnumCaseLabel { /** @param StringBackedStatus::Ready \$value */ public function __construct(public StringBackedStatus \$value) {} }
                final class LiteralLabels { /** @param 'ready'|42|true|null \$value */ public function __construct(public string|int|bool|null \$value) {} }
            PHP;
        $constants = defined('ImportedLiteralConstants\\READY') ? '' : <<<'PHP'
                namespace ImportedLiteralConstants {
                    const READY = 'ready';
                    const ANSWER = 42;
                    const FLAG = true;
                    const SHADOW = 7;
                    const GROUPED_SHADOW = 8;
                }
                PHP;
        CollectionNameSource::load($namespace . '\\GroupedConstImport', <<<PHP
            {$constants}
            namespace {$namespace} {
            {$declarations}
            }
            PHP);
        return $namespace;
    }

    /** @return class-string */
    private static function className(string $namespace, string $class): string
    {
        /** @var class-string */
        return $namespace . '\\' . $class;
    }
}
