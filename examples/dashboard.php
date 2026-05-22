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

use App\Repository\OrderRepository;
use App\Repository\UserRepository;
use Maruf\AdminBundle\Dashboard\AbstractDashboard;
use Maruf\AdminBundle\Dashboard\Widget\BarChart;
use Maruf\AdminBundle\Dashboard\Widget\LineChart;
use Maruf\AdminBundle\Dashboard\Widget\PieChart;
use Maruf\AdminBundle\Dashboard\Widget\StatsCard;

final class AppDashboard extends AbstractDashboard
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly OrderRepository $orders,
    ) {}

    public function configureWidgets(): array
    {
        return [
            // Stats cards — top row
            StatsCard::new('Users', $this->users->count([]))
                ->withDescription('Total registered'),
            StatsCard::new('Orders this month', $this->orders->countThisMonth())
                ->withDescription('Since 1st of month'),

            // Pie chart — distribution
            PieChart::new('User status')
                ->withData([
                    'Active'   => $this->users->countActive(),
                    'Inactive' => $this->users->countInactive(),
                ])
                ->withColors(['#6366f1', '#e5e7eb']),

            // Line chart — trend over time
            LineChart::new('Monthly revenue')
                ->withData($this->orders->revenueByMonth())  // ['Jan' => 4200, ...]
                ->withColors(['#6366f1']),

            // Bar chart — comparison
            BarChart::new('Orders by status')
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
