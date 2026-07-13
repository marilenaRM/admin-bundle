<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider;

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineResourceMetadata;
use Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity\Product;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity\ProductTag;

/**
 * Verifies that DoctrineResourceMetadata delegates correctly to ClassMetadata.
 *
 * Uses a real EntityManager backed by an in-memory SQLite connection
 * so that attribute-mapped fixture entities are fully resolved.
 */
final class DoctrineResourceMetadataTest extends TestCase
{
    private static EntityManager $em;

    public static function setUpBeforeClass(): void
    {
        $config = ORMSetup::createAttributeMetadataConfiguration(
            paths: [dirname(__DIR__, 2) . '/Fixtures/Entity'],
            isDevMode: true,
        );

        $connection = \Doctrine\DBAL\DriverManager::getConnection(
            ['driver' => 'pdo_sqlite', 'memory' => true],
            $config,
        );

        self::$em = new EntityManager($connection, $config);
    }

    // --- Product entity (no associations, nullable field) ---

    private function productMetadata(): DoctrineResourceMetadata
    {
        $classMetadata = self::$em->getClassMetadata(Product::class);

        return new DoctrineResourceMetadata($classMetadata);
    }

    private function productTagMetadata(): DoctrineResourceMetadata
    {
        $classMetadata = self::$em->getClassMetadata(ProductTag::class);

        return new DoctrineResourceMetadata($classMetadata);
    }

    public function testImplementsInterface(): void
    {
        self::assertInstanceOf(ResourceMetadataInterface::class, $this->productMetadata());
    }

    // --- getFieldNames() ---

    public function testGetFieldNamesMatchesClassMetadata(): void
    {
        $classMetadata = self::$em->getClassMetadata(Product::class);
        $metadata = new DoctrineResourceMetadata($classMetadata);

        self::assertSame($classMetadata->getFieldNames(), $metadata->getFieldNames());
    }

    public function testGetFieldNamesContainsScalarFields(): void
    {
        $names = $this->productMetadata()->getFieldNames();

        self::assertContains('id', $names);
        self::assertContains('name', $names);
        self::assertContains('price', $names);
        self::assertContains('description', $names);
    }

    public function testGetFieldNamesDoesNotContainAssociations(): void
    {
        $names = $this->productTagMetadata()->getFieldNames();

        // 'product' is a ManyToOne association — must not appear in field names
        self::assertNotContains('product', $names);
    }

    // --- getIdentifierFieldNames() ---

    public function testGetIdentifierFieldNamesMatchesClassMetadata(): void
    {
        $classMetadata = self::$em->getClassMetadata(Product::class);
        $metadata = new DoctrineResourceMetadata($classMetadata);

        self::assertSame($classMetadata->getIdentifierFieldNames(), $metadata->getIdentifierFieldNames());
    }

    public function testGetIdentifierFieldNamesReturnsId(): void
    {
        $ids = $this->productMetadata()->getIdentifierFieldNames();

        self::assertSame(['id'], $ids);
    }

    // --- isAssociation() ---

    public function testIsAssociationReturnsTrueForManyToOne(): void
    {
        self::assertTrue($this->productTagMetadata()->isAssociation('product'));
    }

    public function testIsAssociationReturnsFalseForScalarField(): void
    {
        self::assertFalse($this->productTagMetadata()->isAssociation('name'));
    }

    public function testIsAssociationMatchesClassMetadata(): void
    {
        $classMetadata = self::$em->getClassMetadata(ProductTag::class);
        $metadata = new DoctrineResourceMetadata($classMetadata);

        self::assertSame($classMetadata->hasAssociation('product'), $metadata->isAssociation('product'));
        self::assertSame($classMetadata->hasAssociation('name'), $metadata->isAssociation('name'));
    }

    // --- getAssociationTargetClass() ---

    public function testGetAssociationTargetClassMatchesClassMetadata(): void
    {
        $classMetadata = self::$em->getClassMetadata(ProductTag::class);
        $metadata = new DoctrineResourceMetadata($classMetadata);

        self::assertSame(
            $classMetadata->getAssociationTargetClass('product'),
            $metadata->getAssociationTargetClass('product'),
        );
    }

    public function testGetAssociationTargetClassReturnsProductFqcn(): void
    {
        self::assertSame(Product::class, $this->productTagMetadata()->getAssociationTargetClass('product'));
    }

    // --- isNullable() ---

    public function testIsNullableMatchesClassMetadataForNullableField(): void
    {
        $classMetadata = self::$em->getClassMetadata(Product::class);
        $metadata = new DoctrineResourceMetadata($classMetadata);

        // 'description' is nullable: true in the fixture
        self::assertSame($classMetadata->isNullable('description'), $metadata->isNullable('description'));
    }

    public function testIsNullableMatchesClassMetadataForNonNullableField(): void
    {
        $classMetadata = self::$em->getClassMetadata(Product::class);
        $metadata = new DoctrineResourceMetadata($classMetadata);

        self::assertSame($classMetadata->isNullable('name'), $metadata->isNullable('name'));
    }

    public function testIsNullableTrueForNullableField(): void
    {
        // Product::description is declared with nullable: true
        self::assertTrue($this->productMetadata()->isNullable('description'));
    }

    public function testIsNullableFalseForNonNullableField(): void
    {
        self::assertFalse($this->productMetadata()->isNullable('name'));
    }

    // --- isTextSearchable() ---

    public function testIsTextSearchableTrueForStringField(): void
    {
        // Product::name is a Doctrine 'string' column.
        self::assertTrue($this->productMetadata()->isTextSearchable('name'));
    }

    public function testIsTextSearchableTrueForTextField(): void
    {
        // Product::description is a Doctrine 'text' column (and nullable —
        // nullability must not affect the result, same as Doctrine's own
        // getTypeOfField()).
        self::assertTrue($this->productMetadata()->isTextSearchable('description'));
    }

    public function testIsTextSearchableFalseForIntegerField(): void
    {
        self::assertFalse($this->productMetadata()->isTextSearchable('id'));
    }

    public function testIsTextSearchableFalseForDecimalField(): void
    {
        self::assertFalse($this->productMetadata()->isTextSearchable('price'));
    }

    public function testIsTextSearchableFalseForBooleanField(): void
    {
        self::assertFalse($this->productMetadata()->isTextSearchable('inStock'));
    }

    public function testIsTextSearchableFalseForDatetimeField(): void
    {
        self::assertFalse($this->productMetadata()->isTextSearchable('createdAt'));
    }

    public function testIsTextSearchableFalseForAssociation(): void
    {
        self::assertFalse($this->productTagMetadata()->isTextSearchable('product'));
    }

    public function testIsTextSearchableFalseForUnknownField(): void
    {
        self::assertFalse($this->productMetadata()->isTextSearchable('doesNotExist'));
    }

    public function testIsTextSearchableMatchesAutocompleteControllerDoctrineCriterion(): void
    {
        $classMetadata = self::$em->getClassMetadata(Product::class);
        $metadata = new DoctrineResourceMetadata($classMetadata);

        foreach ($classMetadata->getFieldNames() as $field) {
            self::assertSame(
                in_array($classMetadata->getTypeOfField($field), ['string', 'text'], strict: true),
                $metadata->isTextSearchable($field),
                sprintf('isTextSearchable("%s") must match AutocompleteController\'s Doctrine-path criterion.', $field),
            );
        }
    }
}
