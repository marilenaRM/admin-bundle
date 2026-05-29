---
title: Navigation
description: Customise the sidebar with groups, external links, separators, and counter badges.
---

## Overview

By default, all resources are displayed as a flat list in the sidebar, ordered by their `order` attribute. Override `configureNavigation()` in your dashboard to customise the structure.

## Navigation items

Three item types are available:

| Type | Description |
|---|---|
| `NavigationGroup` | Groups resources under a labelled section header |
| `NavigationLink` | External link, opens in a new tab |
| `NavigationSeparator` | Horizontal divider line |

## NavigationGroup

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;

NavigationGroup::make('Catalogue')
    ->setIcon('package')
    ->add(ProductResource::class)
    ->add(CategoryResource::class)
```

Resources not added to any group are automatically rendered at the bottom as an unlabelled group.

## NavigationLink

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;

NavigationLink::make('Documentation', 'https://sensiolabs.github.io/lumine-admin-bundle')
```

Renders an external link in the sidebar, opening in a new tab.

## NavigationSeparator

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

NavigationSeparator::make()
```

Inserts a horizontal divider line between sidebar items.

## Full example

```php
// src/Admin/AppDashboard.php
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

final class AppDashboard extends AbstractDashboard
{
    public function configureNavigation(): array
    {
        return [
            NavigationGroup::make('Catalogue')
                ->setIcon('package')
                ->add(ProductResource::class)
                ->add(CategoryResource::class),
            NavigationGroup::make('Users')
                ->setIcon('users')
                ->add(UserResource::class),
            NavigationSeparator::make(),
            NavigationLink::make('Documentation', 'https://sensiolabs.github.io/lumine-admin-bundle'),
        ];
    }
}
```

---

## Counter badges

Add a live counter badge on any resource link by calling `setBadge()` in the resource constructor:

```php
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class OrderResource extends AbstractResource
{
    public function __construct()
    {
        parent::__construct();
        $this->setBadge(
            fn (EntityManagerInterface $em) => $em->getRepository(Order::class)->count(['status' => 'pending'])
        );
    }
}
```

The badge is:
- Resolved on every page load.
- Hidden when the count is `0`.
- Silently omitted if the callback throws an exception.
- Cached for the duration of the HTTP request (called at most once per request).
