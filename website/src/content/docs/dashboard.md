---
title: Dashboard & Widgets
description: Configure the admin dashboard with StatsCard, PieChart, LineChart, and BarChart widgets.
---

## Overview

The dashboard is the default page at `GET /admin`. If no `AbstractDashboard` is registered, it falls back to a stats-cards grid with one card per resource (entity count).

To customize it, extend `AbstractDashboard` and autowire it via `services.yaml`.

## Creating a dashboard

```php
// src/Admin/AppDashboard.php
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\BarChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\LineChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;

final class AppDashboard extends AbstractDashboard
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly OrderRepository $orders,
    ) {}

    public function configureWidgets(): array
    {
        return [
            StatsCard::make('Users', $this->users->count([]))
                ->withDescription('Total registered'),
            StatsCard::make('Orders this month', $this->orders->countThisMonth())
                ->withDescription('Since 1st of month'),

            PieChart::make('User status')
                ->withData([
                    'Active'   => $this->users->countActive(),
                    'Inactive' => $this->users->countInactive(),
                ])
                ->withColors(['#6366f1', '#e5e7eb']),

            LineChart::make('Monthly revenue')
                ->withData($this->orders->revenueByMonth())
                ->withColors(['#6366f1']),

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

---

## Widgets

### StatsCard

Displays a large number with an optional description.

```php
StatsCard::make('Orders', 38)
    ->withDescription('This month')
```

### PieChart

Pie / donut chart via Chart.js.

```php
PieChart::make('Distribution')
    ->withData(['Active' => 120, 'Inactive' => 22])
    ->withColors(['#6366f1', '#e5e7eb'])
```

### LineChart

Line chart — pass an associative array of `label => value`.

```php
LineChart::make('Revenue')
    ->withData(['Jan' => 4200, 'Feb' => 5800, 'Mar' => 7100])
    ->withColors(['#6366f1'])
```

### BarChart

Bar chart for comparisons.

```php
BarChart::make('Sales by category')
    ->withData(['Books' => 45, 'Electronics' => 82, 'Clothing' => 67])
    ->withColors(['#6366f1', '#10b981', '#f59e0b'])
```
