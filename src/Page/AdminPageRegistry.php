<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Page;

final class AdminPageRegistry
{
    /** @var array<string, AbstractAdminPage> */
    private array $pages = [];
    private bool $initialized = false;

    /** @param iterable<AbstractAdminPage> $tagged */
    public function __construct(private readonly iterable $tagged) {}

    /** @return list<AbstractAdminPage> */
    public function all(): array
    {
        $this->initialize();

        return array_values($this->pages);
    }

    public function get(string $routeName): AbstractAdminPage
    {
        $this->initialize();

        return $this->pages[$routeName]
            ?? throw new \InvalidArgumentException(sprintf('Admin page with route name "%s" not found.', $routeName));
    }

    private function initialize(): void
    {
        if ($this->initialized) {
            return;
        }

        foreach ($this->tagged as $page) {
            $routeName = $page->getRouteName();
            if (isset($this->pages[$routeName])) {
                throw new \LogicException(sprintf(
                    'Duplicate admin page route "%s" for "%s" and "%s".',
                    $page->getRoute(),
                    $this->pages[$routeName]::class,
                    $page::class,
                ));
            }

            $this->pages[$routeName] = $page;
        }

        uasort($this->pages, static fn (AbstractAdminPage $a, AbstractAdminPage $b): int => $a->getOrder() <=> $b->getOrder());
        $this->initialized = true;
    }
}
