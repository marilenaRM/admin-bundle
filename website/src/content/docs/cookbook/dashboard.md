---
title: Dashboard with charts
description: Extend AbstractDashboard with StatsCard, PieChart, LineChart, and BarChart.
---

```php
// src/Admin/AppDashboard.php
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\{BarChart, LineChart, PieChart, StatsCard};

final class AppDashboard extends AbstractDashboard
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly OrderRepository $orders,
    ) {}

    public function configureWidgets(): array
    {
        return [
            // Top row — summary stats
            StatsCard::make('Users', $this->users->count([]))
                ->withDescription('Total registered'),
            StatsCard::make('Orders this month', $this->orders->countThisMonth())
                ->withDescription('Since 1st of month'),

            // Pie chart — user status distribution
            PieChart::make('User status')
                ->withData([
                    'Active'   => $this->users->countActive(),
                    'Inactive' => $this->users->countInactive(),
                ])
                ->withColors(['#6366f1', '#e5e7eb']),

            // Line chart — revenue trend
            LineChart::make('Monthly revenue')
                ->withData($this->orders->revenueByMonth())  // ['Jan' => 4200, ...]
                ->withColors(['#6366f1']),

            // Bar chart — status breakdown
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
```

Register via `services.yaml`:

```yaml
App\Admin\:
    resource: '../src/Admin/'
    autoconfigure: true
    autowire: true
```

If no `AbstractDashboard` is registered, the admin falls back to a stats-cards grid showing the entity count for each resource.
