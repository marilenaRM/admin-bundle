<?php

declare(strict_types=1);

namespace App\Admin;

use App\Admin\Showcase\ShowcaseFeature;
use Sensiolabs\LumineAdminBundle\Attribute\AsDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationDashboard;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

#[AsDashboard(slug: 'weather', label: 'Weather', requiredRole: 'ROLE_ADMIN')]
final class WeatherDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [
            StatsCard::new('Cities monitored')
                ->withIcon('squares-2x2')
                ->withValue(7),
        ];
    }

    public function getShowcasedFeatures(): array
    {
        return ShowcaseFeature::descriptors(
            ShowcaseFeature::StatsCards,
            ShowcaseFeature::RequireRole,
        );
    }

    public function configureNavigation(): array
    {
        return [
            NavigationGroup::make('Forecasts')
                ->setIcon('squares-2x2')
                ->add(WeatherResource::class),
            NavigationSeparator::make(),
            NavigationDashboard::make(AppDashboard::class, label: 'nav.link.ecommerce_dashboard'),
        ];
    }
}
