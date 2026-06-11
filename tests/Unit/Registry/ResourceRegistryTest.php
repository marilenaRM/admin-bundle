<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Registry;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class ResourceRegistryTest extends TestCase
{
    public function testAllKeepsResourcesIndexedBySlugAndSortedByOrder(): void
    {
        $products = new OrderedResource('products', 20);
        $users = new OrderedResource('users', 10);

        $registry = new ResourceRegistry([$products, $users]);

        self::assertSame(['users' => $users, 'products' => $products], $registry->all());
    }

    public function testDuplicateSlugsFailExplicitly(): void
    {
        $registry = new ResourceRegistry([
            new FirstDuplicateSlugResource(),
            new SecondDuplicateSlugResource(),
        ]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Duplicate admin resource slug "duplicate"');
        $this->expectExceptionMessage(FirstDuplicateSlugResource::class);
        $this->expectExceptionMessage(SecondDuplicateSlugResource::class);

        $registry->all();
    }
}

final class OrderedResource extends AbstractResource
{
    public function __construct(
        private readonly string $slug,
        private readonly int $order,
    ) {}

    public function getEntityClass(): string
    {
        return \stdClass::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make();
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make();
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getOrder(): int
    {
        return $this->order;
    }
}

final class FirstDuplicateSlugResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return \stdClass::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make();
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make();
    }

    public function getSlug(): string
    {
        return 'duplicate';
    }
}

final class SecondDuplicateSlugResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return \stdClass::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make();
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make();
    }

    public function getSlug(): string
    {
        return 'duplicate';
    }
}
