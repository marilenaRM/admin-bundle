<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface;

/**
 * Smoke test — ensures ResourceMetadataInterface is autoloaded and its contract is sound.
 */
final class ResourceMetadataInterfaceTest extends TestCase
{
    public function testInterfaceExists(): void
    {
        self::assertTrue(interface_exists(ResourceMetadataInterface::class));
    }

    public function testInterfaceHasExpectedMethods(): void
    {
        $methods = get_class_methods(ResourceMetadataInterface::class);

        self::assertContains('getFieldNames', $methods);
        self::assertContains('getIdentifierFieldNames', $methods);
        self::assertContains('getAssociationTargetClass', $methods);
        self::assertContains('isAssociation', $methods);
        self::assertContains('isNullable', $methods);
        self::assertContains('isTextSearchable', $methods);
    }

    public function testMockImplementsInterface(): void
    {
        $mock = $this->createMock(ResourceMetadataInterface::class);

        self::assertInstanceOf(ResourceMetadataInterface::class, $mock);
    }

    public function testGetFieldNamesReturnsArray(): void
    {
        $r = new \ReflectionMethod(ResourceMetadataInterface::class, 'getFieldNames');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('array', $returnType->getName());
    }

    public function testGetIdentifierFieldNamesReturnsArray(): void
    {
        $r = new \ReflectionMethod(ResourceMetadataInterface::class, 'getIdentifierFieldNames');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('array', $returnType->getName());
    }

    public function testGetAssociationTargetClassReturnsString(): void
    {
        $r = new \ReflectionMethod(ResourceMetadataInterface::class, 'getAssociationTargetClass');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('string', $returnType->getName());
    }

    public function testIsAssociationReturnsBool(): void
    {
        $r = new \ReflectionMethod(ResourceMetadataInterface::class, 'isAssociation');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('bool', $returnType->getName());
    }

    public function testIsNullableReturnsBool(): void
    {
        $r = new \ReflectionMethod(ResourceMetadataInterface::class, 'isNullable');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('bool', $returnType->getName());
    }

    public function testIsTextSearchableReturnsBool(): void
    {
        $r = new \ReflectionMethod(ResourceMetadataInterface::class, 'isTextSearchable');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('bool', $returnType->getName());
    }
}
