<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance\Cases;

use ReflectionClass;
use RuntimeException;

use function class_exists;
use function file_put_contents;
use function is_file;
use function sha1;
use function str_starts_with;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

/** @internal */
final class CollectionDeclarationFixture
{
    /** @var array<string, string> The field of each fixture class, by class name. */
    private static array $fields = [];

    /**
     * @throws \RuntimeException
     * @throws \ReflectionException
     */
    public static function object(
        string $nativeType,
        string|PhpTypeExpression $declaration,
        string $tag,
        mixed $value,
    ): object {
        $class = new ReflectionClass(self::create($nativeType, $declaration, $tag));
        $object = $tag === 'param' ? $class->newInstance($value) : $class->newInstance();
        if ($tag === 'var') {
            $class->getProperty('value')->setValue($object, $value);
        }
        return $object;
    }

    /**
     * Returns the name of a class with the field. The class is declared when it is first used, so that data providers
     * stay cheap: mutation testing builds every data set of a test class for each mutant. See {@see self::autoload()}.
     *
     * Calls with the same field share a class, and with it what the decoder caches for that class. A case that checks
     * something the decoder computes only once per class passes its own name as $case, so that it computes it itself:
     * mutation testing runs only the cases that cover a mutated line.
     *
     * @return class-string
     */
    public static function create(
        string $nativeType,
        string|PhpTypeExpression $declaration,
        string $tag,
        string $case = '',
    ): string {
        $declaration = (string) $declaration;
        $doc = match (true) {
            $declaration === '' => '',
            str_starts_with($declaration, '/**') => $declaration,
            default => '/** @' . $tag . ' ' . $declaration . ($tag === 'param' ? ' $value' : '') . ' */',
        };
        $field = $tag === 'param'
            ? $doc . "\n" . 'public function __construct(public ' . $nativeType . ' $value) {}'
            : $doc . "\n" . 'public ' . $nativeType . ' $value;';
        $class = 'InvalidCollection_' . sha1($case . $field);
        self::$fields[$class] = $field;
        /** @var class-string */
        return $class;
    }

    /**
     * Declares a fixture class. The PHPUnit bootstrap registers this as an autoloader.
     *
     * @throws RuntimeException
     */
    public static function autoload(string $class): void
    {
        $field = self::$fields[$class] ?? null;
        if ($field === null) {
            return;
        }
        // Invalid PHPDoc is input data for the decoder, not a declaration in the test implementation.
        $path = tempnam(sys_get_temp_dir(), prefix: 'json-collection-');
        if ($path === false) {
            throw new RuntimeException('Could not create a collection fixture file.');
        }
        try {
            $written = file_put_contents($path, '<?php final class ' . $class . ' {' . $field . '}');
            if ($written === false) {
                throw new RuntimeException('Could not write the collection fixture.');
            }
            $exists = is_file($path);
            if (!$exists) {
                throw new RuntimeException('The collection fixture file is missing.');
            }
            require $path;
        } finally {
            unlink($path);
        }
        $declared = class_exists($class, autoload: false);
        if (!$declared) {
            throw new RuntimeException('The collection fixture did not declare its class.');
        }
    }
}
