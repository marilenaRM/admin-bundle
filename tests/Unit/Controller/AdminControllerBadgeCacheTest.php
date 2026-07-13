<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Controller;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Controller\AdminController;
use Sensiolabs\LumineAdminBundle\Dashboard\DashboardRegistry;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\FormSectionBuilder;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationResolver;
use Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Infolist\InfolistRenderer;
use Sensiolabs\LumineAdminBundle\Service\ExportService;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineOrmDataProvider;
use Sensiolabs\LumineAdminBundle\Service\ImportService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class AdminControllerBadgeCacheTest extends TestCase
{
    public function testBadgeCallbackInvokedOnceForTwoResolveNavigationCalls(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);

        $resource = new class extends AbstractResource {
            public int $calls = 0;

            public function __construct()
            {
                parent::__construct();
                $this->setBadge(function (): int {
                    ++$this->calls;
                    return 5;
                });
            }

            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };

        $registry = new ResourceRegistry([$resource]);
        $dashboardRegistry = new DashboardRegistry([]);
        $pageRegistry = new AdminPageRegistry([]);

        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(true);

        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/admin');

        $navigationResolver = new NavigationResolver($dashboardRegistry, $registry, $em, $pageRegistry, $security, $urlGenerator);

        $controller = new AdminController(
            $registry,
            $dashboardRegistry,
            $em,
            $this->createMock(DataProviderInterface::class),
            new PropertyAccessor(),
            $this->createMock(TranslatorInterface::class),
            $security,
            ['guard_role' => 'ROLE_ADMIN'],
            \dirname(__DIR__, 3) . '/app',
            $this->createMock(EventDispatcherInterface::class),
            ['enabled' => true, 'create' => true, 'update' => true, 'delete' => true],
            $pageRegistry,
            new ExportService(new DoctrineOrmDataProvider($em), new PropertyAccessor(), $this->createMock(TranslatorInterface::class)),
            new ImportService(new DoctrineOrmDataProvider($em)),
            $navigationResolver,
            new FormSectionBuilder($security),
            new InfolistRenderer(new PropertyAccessor()),
            $this->createMock(ContainerInterface::class),
        );

        $resolveNavigation = new \ReflectionMethod($controller, 'resolveNavigation');

        $resolveNavigation->invoke($controller);
        $resolveNavigation->invoke($controller);

        self::assertSame(1, $resource->calls);
    }
}
