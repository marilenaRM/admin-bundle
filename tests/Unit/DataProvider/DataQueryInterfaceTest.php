<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

/**
 * Smoke test — ensures DataQueryInterface is autoloaded and its contract is sound.
 */
final class DataQueryInterfaceTest extends TestCase
{
    public function testInterfaceExists(): void
    {
        self::assertTrue(interface_exists(DataQueryInterface::class));
    }

    public function testInterfaceHasExpectedMethods(): void
    {
        $methods = get_class_methods(DataQueryInterface::class);

        self::assertContains('getResourceClass', $methods);
        self::assertContains('addCriteria', $methods);
        self::assertContains('addSort', $methods);
        self::assertContains('setPage', $methods);
        self::assertContains('getPage', $methods);
        self::assertContains('getItemsPerPage', $methods);
    }

    public function testMockImplementsInterface(): void
    {
        $mock = $this->createMock(DataQueryInterface::class);

        self::assertInstanceOf(DataQueryInterface::class, $mock);
    }

    public function testGetResourceClassReturnsString(): void
    {
        $r = new \ReflectionMethod(DataQueryInterface::class, 'getResourceClass');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('string', $returnType->getName());
    }

    public function testAddCriteriaReturnsStatic(): void
    {
        $r = new \ReflectionMethod(DataQueryInterface::class, 'addCriteria');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('static', $returnType->getName());
    }

    public function testAddSortReturnsStatic(): void
    {
        $r = new \ReflectionMethod(DataQueryInterface::class, 'addSort');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('static', $returnType->getName());
    }

    public function testSetPageReturnsStatic(): void
    {
        $r = new \ReflectionMethod(DataQueryInterface::class, 'setPage');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('static', $returnType->getName());
    }

    public function testGetPageReturnsInt(): void
    {
        $r = new \ReflectionMethod(DataQueryInterface::class, 'getPage');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('int', $returnType->getName());
    }

    public function testGetItemsPerPageReturnsInt(): void
    {
        $r = new \ReflectionMethod(DataQueryInterface::class, 'getItemsPerPage');
        $returnType = $r->getReturnType();

        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('int', $returnType->getName());
    }

    public function testAddCriteriaParameters(): void
    {
        $r = new \ReflectionMethod(DataQueryInterface::class, 'addCriteria');
        $params = $r->getParameters();

        self::assertCount(3, $params);
        self::assertSame('field', $params[0]->getName());
        self::assertSame('operator', $params[1]->getName());
        self::assertSame('value', $params[2]->getName());
    }
}
