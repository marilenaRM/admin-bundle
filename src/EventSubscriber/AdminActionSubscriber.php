<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\EventSubscriber;

use Sensiolabs\LumineAdminBundle\Navigation\NavigationResolver;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

/**
 * Injects admin context (navigation groups, security) for routes generated
 * from #[AdminAction] annotated controller methods.
 */
final class AdminActionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $securityConfig,
        private readonly NavigationResolver $navigationResolver,
        private readonly Environment $twig,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 6],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (true !== $request->attributes->get('_lumine_admin_action')) {
            return;
        }

        if (!$this->security->isGranted($this->securityConfig['guard_role'])) {
            throw new AccessDeniedException(sprintf(
                'Access denied. Role "%s" is required to access this admin action.',
                $this->securityConfig['guard_role'],
            ));
        }

        $this->twig->addGlobal('navigationGroups', $this->navigationResolver->resolve());
    }
}
