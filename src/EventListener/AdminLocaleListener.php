<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\EventListener;

use Sensiolabs\LumineAdminBundle\Controller\LocaleController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;

final class AdminLocaleListener implements EventSubscriberInterface
{
    /**
     * @param list<string> $locales
     */
    public function __construct(
        #[Autowire(param: 'lumine_admin.locales')]
        private readonly array $locales,
        private readonly LocaleSwitcher $localeSwitcher,
    ) {}

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->hasSession()) {
            return;
        }

        $locale = $request->getSession()->get(LocaleController::SESSION_KEY);
        if (!\is_string($locale) || !\in_array($locale, $this->locales, true)) {
            return;
        }

        $request->setLocale($locale);
        $this->localeSwitcher->setLocale($locale);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 14],
        ];
    }
}
