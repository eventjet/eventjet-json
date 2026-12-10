<?php

declare(strict_types=1);

namespace Eventjet\Json\Test\Acceptance;

use Eventjet\Json\DecodeError;
use Eventjet\Json\DecodeErrorKind;
use Eventjet\Json\Discriminator;
use Eventjet\Json\Field;
use Eventjet\Json\Internal\CanonicalScalar;
use Eventjet\Json\Internal\ClassDecoder;
use Eventjet\Json\Internal\ClassDecoders;
use Eventjet\Json\Internal\ClassField;
use Eventjet\Json\Internal\ClassGraphValidator;
use Eventjet\Json\Internal\ClassStrings;
use Eventjet\Json\Internal\CollectionDeclarationError;
use Eventjet\Json\Internal\DiscriminatorCandidates;
use Eventjet\Json\Internal\DiscriminatorInference;
use Eventjet\Json\Internal\DiscriminatorValues;
use Eventjet\Json\Internal\EnumRoots;
use Eventjet\Json\Internal\Error\AmbiguousUnion;
use Eventjet\Json\Internal\Error\ConstructorFailure;
use Eventjet\Json\Internal\Error\DecodeErrors;
use Eventjet\Json\Internal\Error\InvalidDiscriminator;
use Eventjet\Json\Internal\Error\InvalidFieldMapping;
use Eventjet\Json\Internal\Error\InvalidInput;
use Eventjet\Json\Internal\Error\InvalidNumber;
use Eventjet\Json\Internal\Error\InvalidOtherMembers;
use Eventjet\Json\Internal\Error\InvalidValue;
use Eventjet\Json\Internal\Error\UnsupportedClass;
use Eventjet\Json\Internal\Error\UnsupportedClassUnion;
use Eventjet\Json\Internal\Error\UnsupportedCollection;
use Eventjet\Json\Internal\Error\UnsupportedField;
use Eventjet\Json\Internal\Error\UnsupportedFieldClass;
use Eventjet\Json\Internal\Error\UnsupportedJsonValue;
use Eventjet\Json\Internal\Error\UnsupportedTarget;
use Eventjet\Json\Internal\FieldDiscriminator;
use Eventjet\Json\Internal\FieldNameRules;
use Eventjet\Json\Internal\FieldPath;
use Eventjet\Json\Internal\FieldTypeNameResolver;
use Eventjet\Json\Internal\MappedObjectSerializer;
use Eventjet\Json\Internal\NamedTypeCompiler;
use Eventjet\Json\Internal\Node\DiscriminatedNode;
use Eventjet\Json\Internal\Node\EnumNode;
use Eventjet\Json\Internal\Node\JsonValueNode;
use Eventjet\Json\Internal\Node\ListNode;
use Eventjet\Json\Internal\Node\LiteralNode;
use Eventjet\Json\Internal\Node\MapNode;
use Eventjet\Json\Internal\Node\NullableNode;
use Eventjet\Json\Internal\Node\NullOnlyNode;
use Eventjet\Json\Internal\Node\ObjectNode;
use Eventjet\Json\Internal\Node\ScalarItems;
use Eventjet\Json\Internal\Node\ScalarNode;
use Eventjet\Json\Internal\Node\TupleNode;
use Eventjet\Json\Internal\Node\UncheckedNode;
use Eventjet\Json\Internal\Node\UnionNode;
use Eventjet\Json\Internal\NodeCompiler;
use Eventjet\Json\Internal\NullableJsonValues;
use Eventjet\Json\Internal\OtherMemberRules;
use Eventjet\Json\Internal\OtherMembersField;
use Eventjet\Json\Internal\OtherMembersMapping;
use Eventjet\Json\Internal\PhpDocClassNameResolver;
use Eventjet\Json\Internal\PhpDocFieldType;
use Eventjet\Json\Internal\PhpDocImports;
use Eventjet\Json\Internal\PhpDocImportScanner;
use Eventjet\Json\Internal\PhpDocImportStatement;
use Eventjet\Json\Internal\PhpDocNamespaceDeclaration;
use Eventjet\Json\Internal\PhpDocNarrowing;
use Eventjet\Json\Internal\PhpDocTokenStream;
use Eventjet\Json\Internal\PhpDocTupleEntry;
use Eventjet\Json\Internal\PhpDocType;
use Eventjet\Json\Internal\PhpDocTypeParser;
use Eventjet\Json\Internal\PhpDocTypeResolver;
use Eventjet\Json\Internal\PropertyAttributes;
use Eventjet\Json\Internal\RootDescriptor;
use Eventjet\Json\Internal\Schema\SchemaSerializer;
use Eventjet\Json\Internal\TargetClass;
use Eventjet\Json\Internal\TypeCompiler;
use Eventjet\Json\Internal\UnionBuilder;
use Eventjet\Json\Internal\UnionConflicts;
use Eventjet\Json\Json;
use Eventjet\Json\JsonType;
use Eventjet\Json\JsonValue;
use Eventjet\Json\MappedJsonFields;
use Eventjet\Json\OtherMembers;
use Eventjet\Json\Schema\Draft201909;
use Eventjet\Json\Schema\Draft202012;
use Eventjet\Json\Schema\Draft4;
use Eventjet\Json\Schema\Draft6;
use Eventjet\Json\Schema\Draft7;
use Eventjet\Json\Test\Acceptance\Cases\ConstructorDefaultCases;
use Eventjet\Json\Test\Acceptance\Cases\DecodeErrorCases;
use Eventjet\Json\Test\Acceptance\Cases\EmptyShapeRoundTripCases;
use Eventjet\Json\Test\Acceptance\Cases\JsonFormattingRoundTripCases;
use Eventjet\Json\Test\Acceptance\Cases\NumericObjectKeyCases;
use Eventjet\Json\Test\Acceptance\Cases\ObjectRoundTripCases;
use Eventjet\Json\Test\Acceptance\Cases\RootCollectionRoundTripCases;
use Eventjet\Json\Test\Acceptance\Cases\SupportedDocumentRoundTripCases;
use Eventjet\Json\Test\Acceptance\Cases\TypeValidationCases;
use Eventjet\Json\Test\Acceptance\Cases\UnknownFieldCases;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use TypeError;

use function is_string;
use function json_encode;
use function spl_autoload_register;
use function spl_autoload_unregister;
use function uniqid;

use const JSON_THROW_ON_ERROR;

#[CoversClass(ClassGraphValidator::class)]
#[CoversClass(Json::class)]
#[CoversClass(JsonType::class)]
#[CoversClass(RootDescriptor::class)]
#[CoversClass(DecodeError::class)]
#[CoversClass(DecodeErrors::class)]
#[CoversClass(InvalidInput::class)]
#[CoversClass(PhpDocTupleEntry::class)]
#[CoversClass(FieldPath::class)]
#[CoversClass(FieldTypeNameResolver::class)]
#[CoversClass(PhpDocImportScanner::class)]
#[CoversClass(PhpDocImportStatement::class)]
#[CoversClass(\Eventjet\Json\Internal\PhpDocConstantImportStatement::class)]
#[CoversClass(PhpDocClassNameResolver::class)]
#[CoversClass(PhpDocImports::class)]
#[CoversClass(PhpDocFieldType::class)]
#[CoversClass(CollectionDeclarationError::class)]
#[CoversClass(PhpDocType::class)]
#[CoversClass(\Eventjet\Json\Internal\PhpDocLiteral::class)]
#[CoversClass(\Eventjet\Json\Internal\PhpDocIntegerRange::class)]
#[CoversClass(\Eventjet\Json\Internal\PhpDocConstantResolver::class)]
#[CoversClass(\Eventjet\Json\Internal\PhpDocConstantValues::class)]
#[CoversClass(\Eventjet\Json\Internal\PhpDocLiteralNativeType::class)]
#[UsesClass(PhpDocTypeParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocLexer::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocTokens::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocSyntaxError::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocCallableParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocTokenState::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocTypeTree::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocNestedTypeParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocAtomicTypeParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocNamedTypeParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocHtmlDetector::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocGenericParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocConstantParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocConstantNameParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocCallableReturnParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocArrayShapeParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocShapeItemParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocTagValues::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocFieldTagValue::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocOtherTagValue::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocMethodTagValue::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocMethodParameterTagValue::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocTextParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocDescriptionParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocDoctrineArgumentParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocDoctrineArrayParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocTagParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocChildKind::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocSimpleTags::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocSimpleTag::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocSimpleType::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocDoctrineParser::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocLiteralString::class)]
#[UsesClass(\Eventjet\Json\Internal\PhpDocTag::class)]
#[CoversClass(PhpDocTokenStream::class)]
#[CoversClass(PhpDocNamespaceDeclaration::class)]
#[CoversClass(TypeCompiler::class)]
#[CoversClass(NamedTypeCompiler::class)]
#[CoversClass(NodeCompiler::class)]
#[CoversClass(PhpDocNarrowing::class)]
#[CoversClass(PhpDocTypeResolver::class)]
#[CoversClass(EnumNode::class)]
#[CoversClass(ListNode::class)]
#[CoversClass(MapNode::class)]
#[CoversClass(NullableNode::class)]
#[CoversClass(NullOnlyNode::class)]
#[CoversClass(ObjectNode::class)]
#[CoversClass(ScalarNode::class)]
#[CoversClass(ScalarItems::class)]
#[CoversClass(TupleNode::class)]
#[CoversClass(UncheckedNode::class)]
#[CoversClass(UnionNode::class)]
#[CoversClass(Field::class)]
#[CoversMethod(MappedJsonFields::class, 'jsonSerialize')]
#[CoversClass(MappedObjectSerializer::class)]
#[CoversClass(TargetClass::class)]
#[CoversClass(PropertyAttributes::class)]
#[CoversClass(FieldNameRules::class)]
#[CoversClass(DecodeErrorKind::class)]
#[CoversClass(AmbiguousUnion::class)]
#[CoversClass(ConstructorFailure::class)]
#[CoversClass(InvalidFieldMapping::class)]
#[CoversClass(InvalidNumber::class)]
#[CoversClass(InvalidValue::class)]
#[CoversClass(UnsupportedCollection::class)]
#[CoversClass(UnsupportedField::class)]
#[CoversClass(UnsupportedFieldClass::class)]
#[CoversClass(UnsupportedTarget::class)]
#[CoversClass(UnsupportedClass::class)]
#[CoversClass(UnionBuilder::class)]
#[CoversClass(UnionConflicts::class)]
#[CoversClass(DiscriminatorInference::class)]
#[CoversClass(DiscriminatorCandidates::class)]
#[CoversClass(DiscriminatorValues::class)]
#[CoversClass(FieldDiscriminator::class)]
#[CoversClass(Discriminator::class)]
#[CoversClass(DiscriminatedNode::class)]
#[CoversClass(InvalidDiscriminator::class)]
#[CoversClass(UnsupportedClassUnion::class)]
#[CoversClass(LiteralNode::class)]
#[CoversClass(ClassDecoder::class)]
#[CoversClass(ClassField::class)]
#[CoversClass(ClassDecoders::class)]
#[CoversClass(ClassStrings::class)]
#[CoversClass(EnumRoots::class)]
#[CoversClass(JsonValue::class)]
#[CoversClass(CanonicalScalar::class)]
#[CoversClass(JsonValueNode::class)]
#[CoversClass(NullableJsonValues::class)]
#[CoversClass(UnsupportedJsonValue::class)]
#[CoversClass(Draft4::class)]
#[CoversClass(Draft6::class)]
#[CoversClass(Draft7::class)]
#[CoversClass(Draft201909::class)]
#[CoversClass(Draft202012::class)]
#[CoversClass(SchemaSerializer::class)]
#[CoversClass(OtherMembers::class)]
#[CoversClass(OtherMemberRules::class)]
#[CoversClass(OtherMembersField::class)]
#[CoversClass(OtherMembersMapping::class)]
#[CoversClass(InvalidOtherMembers::class)]
final class AcceptanceTest extends TestCase
{
    /** @param class-string|JsonType<mixed> $type */
    #[DataProviderExternal(TypeValidationCases::class, 'declarations')]
    public function testTypeDeclarationsCanBeValidatedWithoutValues(
        string|JsonType $type,
        string|null $expectedError = null,
    ): void {
        $error = Json::validateType($type);
        static::assertSame($expectedError, $error?->getMessage());
    }

    /** @throws JsonException */
    #[DataProviderExternal(ObjectRoundTripCases::class, 'objects')]
    public function testDecodeIsTheExactInverseOfJsonEncode(object $original): void
    {
        $json = json_encode($original, JSON_THROW_ON_ERROR);

        $decoded = Json::decode($json, $original::class);

        static::assertEquals($original, $decoded);
        static::assertJsonStringEqualsJsonString($json, json_encode($decoded, JSON_THROW_ON_ERROR));
    }

    /** @throws JsonException */
    #[DataProviderExternal(ObjectRoundTripCases::class, 'objects')]
    public function testValidatingATypeDoesNotChangeHowItDecodes(object $original): void
    {
        static::assertNull(Json::validateType($original::class));
        $json = json_encode($original, JSON_THROW_ON_ERROR);

        $decoded = Json::decode($json, $original::class);

        static::assertEquals($original, $decoded);
        static::assertJsonStringEqualsJsonString($json, json_encode($decoded, JSON_THROW_ON_ERROR));
    }

    /**
     * @param list<mixed>|object $original
     * @param callable(): JsonType<list<mixed>|object> $createType
     * @throws JsonException
     */
    #[DataProviderExternal(RootCollectionRoundTripCases::class, 'objects')]
    public function testRootCollectionRoundTrips(array|object $original, callable $createType): void
    {
        $json = json_encode($original, JSON_THROW_ON_ERROR);

        $decoded = Json::decode($json, $createType());

        static::assertEquals($original, $decoded);
        static::assertJsonStringEqualsJsonString($json, json_encode($decoded, JSON_THROW_ON_ERROR));
    }

    /** @throws JsonException */
    #[DataProviderExternal(JsonFormattingRoundTripCases::class, 'objects')]
    #[DataProviderExternal(EmptyShapeRoundTripCases::class, 'objects')]
    public function testJsonDocumentDecodesWithoutChangingItsMeaning(object $expected, string $json): void
    {
        $decoded = Json::decode($json, $expected::class);

        static::assertEquals($expected, $decoded);
        static::assertJsonStringEqualsJsonString($json, json_encode($decoded, JSON_THROW_ON_ERROR));
    }

    /**
     * @param class-string $class
     * @param callable(object): bool $isFullyHydrated
     * @throws JsonException
     */
    #[DataProviderExternal(SupportedDocumentRoundTripCases::class, 'objects')]
    public function testSupportedDocumentIsFullyHydratedAndRoundTrips(
        string $json,
        string $class,
        callable $isFullyHydrated,
    ): void {
        $decoded = Json::decode($json, $class);

        static::assertFalse($decoded instanceof DecodeError);
        static::assertTrue($isFullyHydrated($decoded));
        static::assertJsonStringEqualsJsonString($json, json_encode($decoded, JSON_THROW_ON_ERROR));
    }

    #[DataProviderExternal(ConstructorDefaultCases::class, 'objects')]
    #[DataProviderExternal(UnknownFieldCases::class, 'objects')]
    public function testDecodeReturnsExpectedObject(string $json, object $expected): void
    {
        $decoded = Json::decode($json, $expected::class);
        static::assertEquals($expected, $decoded);
    }

    /** @param class-string|JsonType<list<mixed>|object> $class */
    #[DataProviderExternal(DecodeErrorCases::class, 'errors')]
    public function testDecodeReturnsErrorsAsValues(
        string $json,
        string|JsonType $class,
        string $message,
        DecodeErrorKind $kind,
        Throwable|null $previous = null,
    ): void {
        // Separate calls preserve each target's generic type during static analysis.
        $decoded = is_string($class) ? Json::decode($json, $class) : Json::decode($json, $class);
        static::assertTrue($decoded instanceof DecodeError);
        static::assertSame($message, $decoded->getMessage());
        static::assertSame($kind, $decoded->kind);
        if ($previous !== null) {
            static::assertSame($previous, $decoded->getPrevious());
        }
    }

    /** @throws TypeError */
    public function testAutoloaderFailureForTheTargetIsReturnedAsAnError(): void
    {
        /** @var class-string $class */
        $class = uniqid('FailingAutoloadTarget_');
        $failure = new RuntimeException('Autoloader failed.');
        $autoload =
            /** @throws RuntimeException */
            static function (string $requested) use ($class, $failure): void {
                if ($requested === $class) {
                    throw $failure;
                }
            };
        spl_autoload_register($autoload, prepend: true);

        try {
            $errors = [
                Json::decode('{}', $class),
                Json::decode('"ready"', $class),
                Json::decode('[]', JsonType::array($class)),
                Json::validateType($class),
                Json::validateType(JsonType::array($class)),
            ];
        } finally {
            spl_autoload_unregister($autoload);
        }

        foreach ($errors as $error) {
            static::assertTrue($error instanceof DecodeError);
            static::assertSame(
                'Could not create ' . $class . ' from the JSON object: Autoloader failed.',
                $error->getMessage(),
            );
            static::assertSame(DecodeErrorKind::UnsupportedDeclaration, $error->kind);
            static::assertSame($failure, $error->getPrevious());
        }
    }

    /** @param class-string $class */
    #[DataProviderExternal(NumericObjectKeyCases::class, 'mismatches')]
    public function testNumericObjectKeysCannotBypassScalarValidation(string $json, string $class): void
    {
        $decoded = Json::decode($json, $class);
        static::assertTrue($decoded instanceof DecodeError);
        static::assertSame(DecodeErrorKind::InvalidValue, $decoded->kind);
    }
}
