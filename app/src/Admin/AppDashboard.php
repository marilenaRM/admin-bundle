<?php

declare(strict_types=1);

namespace App\Admin;

use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

final class AppDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [
            StatsCard::new('Total Products', 150)
                ->withDescription('All products in catalogue'),
            StatsCard::new('Active Users', 42),
            PieChart::new('Product Status')
                ->withData(['In stock' => 98, 'Out of stock' => 52])
                ->withColors(['#10b981', '#ef4444']),
            PieChart::new('User Roles')
                ->withData(['Admin' => 3, 'Editor' => 12, 'Viewer' => 27]),
        ];
    }

    public function configureNavigation(): array
    {
        return [
            NavigationGroup::make('Catalogue')
                ->setIcon('package')
                ->add(ProductResource::class)
                ->add(CategoryResource::class)
                ->add(TagResource::class),
            NavigationGroup::make('Contenu')
                ->setIcon('document-text')
                ->add(ArticleResource::class),
            NavigationGroup::make('Utilisateurs')
                ->setIcon('users')
                ->add(UserResource::class),
            NavigationGroup::make('Médias')
                ->setIcon('photo')
                ->add(MediaResource::class),
            NavigationGroup::make('Configuration')
                ->setIcon('cog')
                ->add(SettingsResource::class),
            NavigationSeparator::make(),
            NavigationLink::make('Documentation', 'https://symfony.com/doc/current/index.html'),
        ];
    }
}
