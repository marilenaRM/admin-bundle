<?php

declare(strict_types=1);

namespace App\Admin;

use Psr\Log\LoggerInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\WidgetInterface;

/**
 * Demo widget that receives a service dependency via Symfony DI.
 *
 * Registered as a class-string in AppDashboard::configureWidgets() to demonstrate
 * that widgets can be resolved from the container with full autowiring support (BKL-222).
 */
final class ServiceAwareWidget implements WidgetInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
        $this->logger->debug('ServiceAwareWidget instantiated via DI container.');
    }

    public function getType(): string
    {
        return 'service_aware';
    }

    public function getLabel(): string
    {
        return 'dashboard.widget.service_aware';
    }

    public function getTemplate(): string
    {
        return 'admin/widgets/service_aware.html.twig';
    }

    public function getStatus(): string
    {
        return 'service-injected';
    }
}
