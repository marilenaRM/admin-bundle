<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\EventSubscriber;

use Doctrine\Persistence\Event\LifecycleEventArgs;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistryInterface;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

final class MercureResourceSubscriber
{
    public function __construct(
        private readonly ResourceRegistryInterface $registry,
        private readonly HubInterface $hub,
    ) {
    }

    public function postPersist(LifecycleEventArgs $args): void
    {
        $this->publish($args->getObject());
    }

    public function postUpdate(LifecycleEventArgs $args): void
    {
        $this->publish($args->getObject());
    }

    public function postRemove(LifecycleEventArgs $args): void
    {
        $this->publish($args->getObject());
    }

    private function publish(object $entity): void
    {
        foreach ($this->registry->all() as $resource) {
            if ($resource->getEntityClass() !== $entity::class) {
                continue;
            }

            $topics = $resource->getMercureTopics();
            if ([] === $topics) {
                continue;
            }

            $data = json_encode(['resource' => $resource->getSlug()], \JSON_THROW_ON_ERROR);

            foreach ($topics as $topic) {
                $this->hub->publish(new Update($topic, $data));
            }

            return;
        }
    }
}
