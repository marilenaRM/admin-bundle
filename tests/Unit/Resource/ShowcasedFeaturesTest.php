<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Resource;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

/**
 * Unit tests for the BKL-241 getShowcasedFeatures() hook on AbstractResource
 * and AbstractDashboard.
 */
final class ShowcasedFeaturesTest extends TestCase
{
    public function testResourceReturnsEmptyListByDefault(): void
    {
        $resource = new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };

        self::assertSame([], $resource->getShowcasedFeatures());
    }

    public function testResourceReturnsOverriddenFeatures(): void
    {
        $resource = new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
            public function getShowcasedFeatures(): array
            {
                return [
                    ['key' => 'text_field', 'label' => 'Text field', 'doc' => 'https://example.test/doc'],
                    ['key' => 'searchable', 'label' => 'Searchable column'],
                ];
            }
        };

        $features = $resource->getShowcasedFeatures();

        self::assertCount(2, $features);
        self::assertSame('text_field', $features[0]['key']);
        self::assertSame('Text field', $features[0]['label']);
        self::assertSame('https://example.test/doc', $features[0]['doc']);
        self::assertArrayNotHasKey('doc', $features[1]);
    }

    public function testDashboardReturnsEmptyListByDefault(): void
    {
        $dashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }
        };

        self::assertSame([], $dashboard->getShowcasedFeatures());
    }

    public function testDashboardReturnsOverriddenFeatures(): void
    {
        $dashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }
            public function getShowcasedFeatures(): array
            {
                return [['key' => 'stats_card', 'label' => 'Stats card']];
            }
        };

        $features = $dashboard->getShowcasedFeatures();

        self::assertCount(1, $features);
        self::assertSame('stats_card', $features[0]['key']);
    }
}
