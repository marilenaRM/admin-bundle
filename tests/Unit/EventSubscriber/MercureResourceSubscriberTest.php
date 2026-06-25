<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\EventSubscriber;

use Doctrine\Persistence\Event\LifecycleEventArgs;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\EventSubscriber\MercureResourceSubscriber;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistryInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class MercureResourceSubscriberTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!class_exists(\Symfony\Component\Mercure\HubInterface::class)) {
            self::markTestSkipped('symfony/mercure-bundle not installed');
        }
    }

    public function testPostPersistPublishesOnConfiguredTopics(): void
    {
        $hub = $this->createMock(\Symfony\Component\Mercure\HubInterface::class);
        $hub->expects(self::once())->method('publish');

        $subscriber = new MercureResourceSubscriber($this->buildRegistry(), $hub);
        $args = $this->buildLifecycleArgs(new FakeOrderEntity());

        $subscriber->postPersist($args);
    }

    public function testPostUpdatePublishesOnConfiguredTopics(): void
    {
        $hub = $this->createMock(\Symfony\Component\Mercure\HubInterface::class);
        $hub->expects(self::once())->method('publish');

        $subscriber = new MercureResourceSubscriber($this->buildRegistry(), $hub);
        $args = $this->buildLifecycleArgs(new FakeOrderEntity());

        $subscriber->postUpdate($args);
    }

    public function testPostRemovePublishesOnConfiguredTopics(): void
    {
        $hub = $this->createMock(\Symfony\Component\Mercure\HubInterface::class);
        $hub->expects(self::once())->method('publish');

        $subscriber = new MercureResourceSubscriber($this->buildRegistry(), $hub);
        $args = $this->buildLifecycleArgs(new FakeOrderEntity());

        $subscriber->postRemove($args);
    }

    public function testEntityWithoutMercureResourceEmitsNothing(): void
    {
        $hub = $this->createMock(\Symfony\Component\Mercure\HubInterface::class);
        $hub->expects(self::never())->method('publish');

        $subscriber = new MercureResourceSubscriber($this->buildRegistry(), $hub);
        $args = $this->buildLifecycleArgs(new \stdClass());

        $subscriber->postPersist($args);
    }

    private function buildRegistry(): ResourceRegistryInterface
    {
        $orderResource = new class extends AbstractResource {
            public function getEntityClass(): string { return FakeOrderEntity::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make([]); }
            public function configureActions(): ActionCollection { return ActionCollection::make([]); }
            public function getMercureTopics(): array { return ['order/updates']; }
        };

        $stdClassResource = new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make([]); }
            public function configureActions(): ActionCollection { return ActionCollection::make([]); }
            public function getMercureTopics(): array { return []; }
        };

        return new class($orderResource, $stdClassResource) implements ResourceRegistryInterface {
            /** @var AbstractResource[] */
            private array $resources;

            public function __construct(AbstractResource ...$resources)
            {
                $this->resources = $resources;
            }

            public function all(): array { return $this->resources; }

            public function getBySlug(string $slug): AbstractResource
            {
                throw new \LogicException('Not needed in test.');
            }

            public function has(string $slug): bool { return false; }

            public function getByClass(string $class): ?AbstractResource { return null; }
        };
    }

    private function buildLifecycleArgs(object $entity): LifecycleEventArgs
    {
        $args = $this->createMock(LifecycleEventArgs::class);
        $args->method('getObject')->willReturn($entity);

        return $args;
    }
}

class FakeOrderEntity
{
}
