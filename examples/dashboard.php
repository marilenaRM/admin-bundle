<?php

/**
 * Dashboard with charts — extend AbstractDashboard and return widgets.
 *
 * If no AbstractDashboard is registered, the admin falls back to a
 * stats-cards grid (one card per resource, with entity count).
 *
 * Register via autoconfiguration (services.yaml):
 *
 *   App\Admin\:
 *       resource: '../src/Admin/'
 *       autoconfigure: true
 *       autowire: true
 */

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Order;
use App\Entity\User;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\BarChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\LineChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;

final class AppDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [
            // Stats cards with dynamic values — callable receives EntityManagerInterface
            StatsCard::make('Users')
                ->withValue(fn($em) => $em->getRepository(User::class)->count([]))
                ->withTrend(+5.2)
                ->withIcon('users')
                ->withDescription('Total registered'),
            StatsCard::make('Orders this month')
                ->withValue(fn($em) => $em->getRepository(Order::class)->countThisMonth())
                ->withIcon('shopping-cart'),

            // Pie chart — dynamic distribution
            PieChart::make('User status')
                ->withData(fn($em) => [
                    'Active'   => $em->getRepository(User::class)->count(['isActive' => true]),
                    'Inactive' => $em->getRepository(User::class)->count(['isActive' => false]),
                ])
                ->withColors(['#6366f1', '#e5e7eb']),

            // Line chart — dynamic trend over time
            LineChart::make('Monthly revenue')
                ->withData(fn($em) => $em->getRepository(Order::class)->revenueByMonth())
                ->withColors(['#6366f1']),

            // Bar chart — static data (no callable needed)
            BarChart::make('Orders by status')
                ->withData([
                    'Pending'   => 12,
                    'Shipped'   => 38,
                    'Delivered' => 91,
                    'Cancelled' => 4,
                ])
                ->withColors(['#f59e0b', '#6366f1', '#10b981', '#ef4444']),
        ];
    }
}
