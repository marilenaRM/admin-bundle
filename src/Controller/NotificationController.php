<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Controller;

use Sensiolabs\LumineAdminBundle\Notification\NotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class NotificationController extends AbstractController
{
    public function __construct(
        private readonly NotificationService $notificationService,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $security,
    ) {}

    public function markRead(Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);
        if (!$this->isCsrfTokenValid('lumine_admin_notifications', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        $id = (string) $request->request->get('id', '');
        if ($id === '') {
            $this->notificationService->markAllAsRead();
        } else {
            $this->notificationService->markAsRead($id);
        }
        return new JsonResponse(['unread' => $this->notificationService->countUnread()]);
    }

    public function clear(Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);
        if (!$this->isCsrfTokenValid('lumine_admin_notifications', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        $this->notificationService->clear();
        return new JsonResponse(['unread' => 0]);
    }
}
