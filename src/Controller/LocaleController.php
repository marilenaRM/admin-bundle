<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class LocaleController extends AbstractController
{
    public const SESSION_KEY = '_lumine_admin_locale';

    /**
     * @param list<string> $locales
     * @param array{guard_role: string, login_route: string} $security
     */
    public function __construct(
        #[Autowire(param: 'lumine_admin.locales')]
        private readonly array $locales,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $security,
    ) {}

    public function switch(Request $request): RedirectResponse
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        if (!$this->isCsrfTokenValid('lumine_admin_locale_switch', (string) $request->request->get('_locale_token'))) {
            throw $this->createAccessDeniedException('Invalid locale switch CSRF token.');
        }

        $locale = (string) $request->request->get('locale');
        if (!\in_array($locale, $this->locales, true)) {
            throw new BadRequestHttpException(\sprintf('Unsupported admin locale "%s".', $locale));
        }

        if ($request->hasSession()) {
            $request->getSession()->set(self::SESSION_KEY, $locale);
        }

        return new RedirectResponse($this->resolveRedirectTarget($request));
    }

    private function resolveRedirectTarget(Request $request): string
    {
        $target = (string) $request->request->get('target', '');
        if ($this->isSafeLocalRedirectTarget($target)) {
            return $target;
        }

        $referer = (string) $request->headers->get('referer', '');
        if ($this->isSafeLocalRedirectTarget($referer)) {
            return $referer;
        }

        return $this->generateUrl('admin_dashboard');
    }

    private function isSafeLocalRedirectTarget(string $target): bool
    {
        return str_starts_with($target, '/') && !str_starts_with($target, '//');
    }
}
