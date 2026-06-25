<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Registry;

use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class ResourceRegistry implements ResourceRegistryInterface
{
    public const RESERVED_SLUGS = ['new', 'bulk', 'import', 'export'];

    /** @var AbstractResource[] */
    private array $resources = [];
    private bool $initialized = false;

    /**
     * @param iterable<AbstractResource> $tagged
     */
    public function __construct(private readonly iterable $tagged) {}

    private function initialize(): void
    {
        if ($this->initialized) {
            return;
        }

        foreach ($this->tagged as $resource) {
            $slug = $resource->getSlug();

            if (\in_array($slug, self::RESERVED_SLUGS, true)) {
                throw new \InvalidArgumentException(sprintf(
                    'Slug "%s" is reserved and cannot be used as resource slug.',
                    $slug,
                ));
            }

            if (isset($this->resources[$slug])) {
                throw new \LogicException(sprintf(
                    'Duplicate admin resource slug "%s" for "%s" and "%s". Configure a unique slug with the AsAdminResource attribute.',
                    $slug,
                    $this->resources[$slug]::class,
                    $resource::class,
                ));
            }

            $this->resources[$slug] = $resource;
        }

        uasort($this->resources, fn (AbstractResource $a, AbstractResource $b) => $a->getOrder() <=> $b->getOrder());

        $this->initialized = true;
    }

    /** @return AbstractResource[] */
    public function all(): array
    {
        $this->initialize();
        return $this->resources;
    }

    public function getBySlug(string $slug): AbstractResource
    {
        $this->initialize();

        return $this->resources[$slug]
            ?? throw new \InvalidArgumentException(sprintf('Resource with slug "%s" not found.', $slug));
    }

    public function has(string $slug): bool
    {
        $this->initialize();
        return isset($this->resources[$slug]);
    }

    /** @param class-string $class */
    public function getByClass(string $class): ?AbstractResource
    {
        $this->initialize();
        foreach ($this->resources as $resource) {
            if ($resource instanceof $class) {
                return $resource;
            }
        }

        return null;
    }
}
