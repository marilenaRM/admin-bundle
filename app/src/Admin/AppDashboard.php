<?php

declare(strict_types=1);

namespace App\Admin;

use App\Admin\RecentOrdersWidget;
use App\Entity\Article;
use App\Entity\ArticleStatus;
use App\Entity\Media;
use App\Entity\Product;
use App\Entity\User;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\LineChart;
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
            StatsCard::new('Utilisateurs')
                ->withValue(fn($em) => $em->getRepository(User::class)->count([]))
                ->withIcon('users'),
            StatsCard::new('Articles publiés')
                ->withValue(fn($em) => $em->getRepository(Article::class)->count(['status' => ArticleStatus::Published]))
                ->withIcon('document-text'),
            StatsCard::new('Produits')
                ->withValue(fn($em) => $em->getRepository(Product::class)->count([]))
                ->withIcon('shopping-bag'),
            StatsCard::new('Médias')
                ->withValue(fn($em) => $em->getRepository(Media::class)->count([]))
                ->withIcon('photo'),
            LineChart::new('Articles publiés par mois')
                ->withData(fn($em) => $em->getRepository(Article::class)->countByMonth(12))
                ->withColors(['#6366f1']),
            PieChart::new('Articles par statut')
                ->withData(fn($em) => $em->getRepository(Article::class)->countByStatus())
                ->withColors(['#6b7280', '#10b981', '#ef4444']),
            PieChart::new('Produits en stock')
                ->withData(fn($em) => [
                    'En stock' => $em->getRepository(Product::class)->count(['inStock' => true]),
                    'Hors stock' => $em->getRepository(Product::class)->count(['inStock' => false]),
                ])
                ->withColors(['#10b981', '#ef4444']),
            PieChart::new('User Roles')
                ->withData(['Admin' => 3, 'Editor' => 12, 'Viewer' => 27]),
            new RecentOrdersWidget(),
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
            NavigationGroup::make('Commandes')
                ->setIcon('shopping-cart')
                ->add(OrderResource::class),
            NavigationGroup::make('Contenu')
                ->setIcon('document-text')
                ->add(ArticleResource::class),
            NavigationGroup::make('Utilisateurs')
                ->setIcon('users')
                ->add(UserResource::class),
            NavigationGroup::make('Commerce')
                ->setIcon('shopping-cart')
                ->add(OrderResource::class),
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
