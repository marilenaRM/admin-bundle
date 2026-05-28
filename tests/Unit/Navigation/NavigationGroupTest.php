<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\ProductResource;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\UserResource;

final class NavigationGroupTest extends TestCase
{
    public function testMakeCreatesGroupWithLabel(): void
    {
        $group = NavigationGroup::make('Catalogue');

        self::assertSame('Catalogue', $group->getLabel());
    }

    public function testDefaultIconIsEmpty(): void
    {
        $group = NavigationGroup::make('Catalogue');

        self::assertSame('', $group->getIcon());
    }

    public function testSetIconReturnsFluently(): void
    {
        $group = NavigationGroup::make('Catalogue');
        $result = $group->setIcon('package');

        self::assertSame($group, $result);
        self::assertSame('package', $group->getIcon());
    }

    public function testAddReturnsFluently(): void
    {
        $group = NavigationGroup::make('Catalogue');
        $result = $group->add(ProductResource::class);

        self::assertSame($group, $result);
    }

    public function testGetResourceClassesReturnsAddedClasses(): void
    {
        $group = NavigationGroup::make('Catalogue')
            ->add(ProductResource::class)
            ->add(UserResource::class);

        self::assertSame([ProductResource::class, UserResource::class], $group->getResourceClasses());
    }

    public function testDefaultResourceClassesIsEmpty(): void
    {
        $group = NavigationGroup::make('Catalogue');

        self::assertSame([], $group->getResourceClasses());
    }
}
