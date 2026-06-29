<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

/**
 * Smoke test — ensures DataProviderInterface is autoloaded and its contract is sound.
 */
final class DataProviderInterfaceTest extends TestCase
{
    public function testInterfaceExists(): void
    {
        self::assertTrue(interface_exists(DataProviderInterface::class));
    }

    public function testInterfaceHasExpectedMethods(): void
    {
        $methods = get_class_methods(DataProviderInterface::class);

        self::assertContains('findCollection', $methods);
        self::assertContains('countCollection', $methods);
        self::assertContains('findOne', $methods);
        self::assertContains('persist', $methods);
        self::assertContains('remove', $methods);
        self::assertContains('flush', $methods);
    }

    public function testMockImplementsInterface(): void
    {
        $mock = $this->createMock(DataProviderInterface::class);

        self::assertInstanceOf(DataProviderInterface::class, $mock);
    }

    public function testFindCollectionReturnTypeIsIterable(): void
    {
        $r = new \ReflectionMethod(DataProviderInterface::class, 'findCollection');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('iterable', $returnType->getName());
    }

    public function testCountCollectionReturnTypeIsInt(): void
    {
        $r = new \ReflectionMethod(DataProviderInterface::class, 'countCollection');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('int', $returnType->getName());
    }

    public function testFindOneAcceptsResourceClassAndId(): void
    {
        $r = new \ReflectionMethod(DataProviderInterface::class, 'findOne');
        $params = $r->getParameters();

        self::assertCount(2, $params);
        self::assertSame('resourceClass', $params[0]->getName());
        self::assertSame('id', $params[1]->getName());

        $returnType = $r->getReturnType();
        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('object', $returnType->getName());
        self::assertTrue($returnType->allowsNull());
    }

    public function testFindCollectionQueryParameter(): void
    {
        $r = new \ReflectionMethod(DataProviderInterface::class, 'findCollection');
        $params = $r->getParameters();

        self::assertCount(1, $params);
        self::assertSame('query', $params[0]->getName());
        /** @var \ReflectionNamedType $type */
        $type = $params[0]->getType();
        self::assertSame(DataQueryInterface::class, $type->getName());
    }
}
