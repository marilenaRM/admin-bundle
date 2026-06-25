<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use Doctrine\ORM\ClassMetadata;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\AbstractTableWidget;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

final class AbstractTableWidgetTest extends TestCase
{
    public function testGetTypeReturnsTableWidget(): void
    {
        $widget = new SimpleTableWidget();

        self::assertSame('table_widget', $widget->getType());
    }

    public function testGetLabelStripsWidgetSuffix(): void
    {
        $widget = new SimpleTableWidget();

        // Class name "SimpleTableWidget" → label "SimpleTable"
        self::assertSame('SimpleTable', $widget->getLabel());
    }

    public function testGetLabelWithoutWidgetSuffix(): void
    {
        $widget = new NoSuffixWidget();

        // Class name "NoSuffixWidget" does not end with "Widget" after stripping "Widget" at end
        // preg_replace('/Widget$/', '', 'NoSuffixWidget') = 'NoSuffix'
        self::assertSame('NoSuffix', $widget->getLabel());
    }

    public function testGetRowsReturnsEmptyBeforeResolve(): void
    {
        $widget = new SimpleTableWidget();

        self::assertSame([], $widget->getRows());
    }

    public function testGetResourceSlugReturnsEmptyStringBeforeResolve(): void
    {
        $widget = new SimpleTableWidget();

        self::assertSame('', $widget->getResourceSlug());
    }

    public function testResolveRowsThrowsWhenResourceNotRegistered(): void
    {
        $registry = new ResourceRegistry([]);
        $em = $this->createMock(EntityManagerInterface::class);
        $accessor = $this->createMock(PropertyAccessorInterface::class);

        $widget = new SimpleTableWidget();

        try {
            $widget->resolveRows($em, $registry, $accessor);
            self::fail('Expected RuntimeException was not thrown');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('SimpleTableWidget', $e->getMessage());
            self::assertStringContainsString(\stdClass::class, $e->getMessage());
        }
    }

    public function testGetDashboardFiltersReturnsNullBeforeResolve(): void
    {
        $widget = new DashboardFiltersAwareTableWidget();

        self::assertNull($widget->exposedDashboardFilters());
    }

    public function testConfigureLimitIsRespected(): void
    {
        $widget = new LimitedTableWidget();

        self::assertSame(3, $widget->exposedLimit());
    }

    public function testConfigureColumnsReturnsExpectedFields(): void
    {
        $mockField = $this->createMock(FieldInterface::class);
        $widget = new ColumnsTableWidget([$mockField]);

        self::assertCount(1, $widget->configureColumns());
        self::assertSame($mockField, $widget->configureColumns()[0]);
    }
}

/**
 * Minimal concrete implementation for basic AbstractTableWidget tests.
 */
final class SimpleTableWidget extends AbstractTableWidget
{
    protected function configureResource(): string
    {
        return \stdClass::class;
    }

    protected function configureLimit(): int
    {
        return 10;
    }

    /** @return FieldInterface[] */
    public function configureColumns(): array
    {
        return [];
    }
}

/**
 * Concrete widget whose class name does not end with "Widget" after stripping "Widget".
 */
final class NoSuffixWidget extends AbstractTableWidget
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

/**
 * Widget that exposes the protected dashboardFilters property for assertions.
 */
final class DashboardFiltersAwareTableWidget extends AbstractTableWidget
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

    public function exposedDashboardFilters(): ?DashboardFilters
    {
        return $this->getDashboardFilters();
    }
}

/**
 * Widget used to verify configureLimit() is taken into account.
 */
final class LimitedTableWidget extends AbstractTableWidget
{
    protected function configureResource(): string
    {
        return \stdClass::class;
    }

    protected function configureLimit(): int
    {
        return 3;
    }

    /** @return FieldInterface[] */
    public function configureColumns(): array
    {
        return [];
    }

    public function exposedLimit(): int
    {
        return $this->configureLimit();
    }
}

/**
 * Widget with configurable columns for assertion purposes.
 */
final class ColumnsTableWidget extends AbstractTableWidget
{
    /** @param FieldInterface[] $columns */
    public function __construct(private readonly array $columns) {}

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
        return $this->columns;
    }
}
