<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\AbstractTableWidget;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

final class TableWidgetTest extends TestCase
{
    public function testResolveRowsThrowsWhenResourceNotRegistered(): void
    {
        $registry = new ResourceRegistry([]);
        $em = $this->createMock(EntityManagerInterface::class);
        $accessor = $this->createMock(PropertyAccessorInterface::class);

        $widget = new ConcreteTableWidget();

        try {
            $widget->resolveRows($em, $registry, $accessor);
            $this->fail('Expected RuntimeException was not thrown');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('ConcreteTableWidget', $e->getMessage());
            $this->assertStringContainsString('stdClass', $e->getMessage());
        }
    }
}

final class ConcreteTableWidget extends AbstractTableWidget
{
    protected function configureResource(): string
    {
        return \stdClass::class;
    }

    protected function configureLimit(): int
    {
        return 5;
    }

    /** @return FieldInterface[] */
    public function configureColumns(): array
    {
        return [];
    }
}
