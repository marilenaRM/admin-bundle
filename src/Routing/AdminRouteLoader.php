<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Routing;

use Sensiolabs\LumineAdminBundle\Controller\NotificationController;
use Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

final class AdminRouteLoader
{
    public function __construct(
        #[Autowire(param: 'lumine_admin.route_prefix')]
        private readonly string $routePrefix,
        private readonly ?AdminPageRegistry $pageRegistry = null,
        private readonly ?AdminActionRegistry $actionRegistry = null,
    ) {}

    public function __invoke(): RouteCollection
    {
        $routes = new RouteCollection();
        $prefix = rtrim($this->routePrefix, '/');
        $ctrl = 'Sensiolabs\LumineAdminBundle\Controller\AdminController';

        $routes->add('admin_dashboard', new Route(
            $prefix ?: '/',
            ['_controller' => $ctrl . '::dashboard'],
        ));
        $routes->add('admin_dashboard_slug', new Route(
            $prefix . '/dashboard/{slug}',
            ['_controller' => $ctrl . '::dashboard'],
            requirements: ['slug' => '[a-z0-9-]+'],
            methods: ['GET'],
        ));
        $routes->add('admin_locale_switch', new Route(
            $prefix . '/_locale',
            ['_controller' => 'Sensiolabs\LumineAdminBundle\Controller\LocaleController::switch'],
            methods: ['POST'],
        ));
        $routes->add('admin_notifications_mark_read', new Route(
            $prefix . '/_notifications/mark-read',
            ['_controller' => NotificationController::class . '::markRead'],
            methods: ['POST'],
        ));
        $routes->add('admin_notifications_clear', new Route(
            $prefix . '/_notifications/clear',
            ['_controller' => NotificationController::class . '::clear'],
            methods: ['POST'],
        ));
        foreach ($this->pageRegistry?->all() ?? [] as $page) {
            $routes->add($page->getRouteName(), new Route(
                $prefix . $page->getRoute(),
                ['_controller' => $ctrl . '::page', 'pageRouteName' => $page->getRouteName()],
                methods: ['GET'],
            ));
        }
        $routes->add('admin_autocomplete', new Route(
            $prefix . '/autocomplete/{resourceSlug}/{field}',
            ['_controller' => 'Sensiolabs\LumineAdminBundle\Controller\AutocompleteController::autocomplete'],
            methods: ['GET'],
        ));
        $routes->add('admin_inline_create_form', new Route(
            $prefix . '/inline-create/{resourceSlug}',
            ['_controller' => 'Sensiolabs\LumineAdminBundle\Controller\InlineCreateController::inlineCreateForm'],
            methods: ['GET'],
        ));
        $routes->add('admin_inline_create_submit', new Route(
            $prefix . '/inline-create/{resourceSlug}',
            ['_controller' => 'Sensiolabs\LumineAdminBundle\Controller\InlineCreateController::inlineCreateSubmit'],
            methods: ['POST'],
        ));
        $routes->add('admin_reactive_compute', new Route(
            $prefix . '/reactive/compute',
            ['_controller' => 'Sensiolabs\LumineAdminBundle\Controller\ReactiveFormController::compute'],
            methods: ['POST'],
        ));
        $routes->add('admin_resource_reorder', new Route(
            $prefix . '/{resourceSlug}/reorder',
            ['_controller' => $ctrl . '::reorder'],
            methods: ['POST'],
        ));
        $routes->add('admin_resource_list', new Route(
            $prefix . '/{resourceSlug}',
            ['_controller' => $ctrl . '::list'],
        ));
        $routes->add('admin_resource_new', new Route(
            $prefix . '/{resourceSlug}/new',
            ['_controller' => $ctrl . '::new'],
        ));
        $routes->add('admin_resource_export', new Route(
            $prefix . '/{resourceSlug}/export',
            ['_controller' => $ctrl . '::export'],
            methods: ['GET'],
        ));
        $routes->add('admin_resource_import', new Route(
            $prefix . '/{resourceSlug}/import',
            ['_controller' => $ctrl . '::import'],
            methods: ['GET', 'POST'],
        ));
        $routes->add('admin_relation_list', new Route(
            $prefix . '/{resourceSlug}/{id}/relation/{relationship}',
            ['_controller' => $ctrl . '::relationList'],
            requirements: ['id' => '[^/]+'],
            methods: ['GET'],
        ));
        $routes->add('admin_relation_new', new Route(
            $prefix . '/{resourceSlug}/{id}/relation/{relationship}/new',
            ['_controller' => $ctrl . '::relationNew'],
            requirements: ['id' => '[^/]+'],
            methods: ['GET', 'POST'],
        ));
        $routes->add('admin_relation_edit', new Route(
            $prefix . '/{resourceSlug}/{id}/relation/{relationship}/{relId}/edit',
            ['_controller' => $ctrl . '::relationEdit'],
            requirements: ['id' => '[^/]+', 'relId' => '[^/]+'],
            methods: ['GET', 'POST'],
        ));
        $routes->add('admin_relation_delete', new Route(
            $prefix . '/{resourceSlug}/{id}/relation/{relationship}/{relId}/delete',
            ['_controller' => $ctrl . '::relationDelete'],
            requirements: ['id' => '[^/]+', 'relId' => '[^/]+'],
            methods: ['POST'],
        ));
        $routes->add('admin_resource_show', new Route(
            $prefix . '/{resourceSlug}/{id}',
            ['_controller' => $ctrl . '::show'],
            requirements: ['id' => '[^/]+'],
        ));
        $routes->add('admin_resource_edit', new Route(
            $prefix . '/{resourceSlug}/{id}/edit',
            ['_controller' => $ctrl . '::edit'],
            requirements: ['id' => '[^/]+'],
        ));
        $routes->add('admin_resource_delete', new Route(
            $prefix . '/{resourceSlug}/{id}/delete',
            ['_controller' => $ctrl . '::delete'],
            requirements: ['id' => '[^/]+'],
            methods: ['POST'],
        ));
        $routes->add('admin_resource_restore', new Route(
            $prefix . '/{resourceSlug}/{id}/restore',
            ['_controller' => $ctrl . '::restore'],
            requirements: ['id' => '[^/]+'],
            methods: ['POST'],
        ));
        $routes->add('admin_resource_force_delete', new Route(
            $prefix . '/{resourceSlug}/{id}/force-delete',
            ['_controller' => $ctrl . '::forceDelete'],
            requirements: ['id' => '[^/]+'],
            methods: ['POST'],
        ));
        $routes->add('admin_resource_replicate', new Route(
            $prefix . '/{resourceSlug}/{id}/replicate',
            ['_controller' => $ctrl . '::replicate'],
            requirements: ['id' => '[^/]+'],
            methods: ['POST'],
        ));
        $routes->add('admin_resource_bulk', new Route(
            $prefix . '/{resourceSlug}/bulk/{action}',
            ['_controller' => $ctrl . '::bulkAction'],
            methods: ['POST'],
        ));
        $routes->add('admin_modal_action_form', new Route(
            $prefix . '/{resourceSlug}/{id}/modal/{action}',
            ['_controller' => $ctrl . '::modalActionForm'],
            requirements: ['id' => '[^/]+'],
            methods: ['GET'],
        ));
        $routes->add('admin_modal_action_submit', new Route(
            $prefix . '/{resourceSlug}/{id}/modal/{action}',
            ['_controller' => $ctrl . '::modalActionSubmit'],
            requirements: ['id' => '[^/]+'],
            methods: ['POST'],
        ));
        $routes->add('admin_resource_modal_form', new Route(
            $prefix . '/{resourceSlug}/inline-modal/{action}/{id}',
            ['_controller' => $ctrl . '::modalCrudForm', 'id' => null],
            requirements: ['id' => '[^/]+'],
            methods: ['GET'],
        ));
        $routes->add('admin_resource_modal_submit', new Route(
            $prefix . '/{resourceSlug}/inline-modal/{action}/{id}',
            ['_controller' => $ctrl . '::modalCrudSubmit', 'id' => null],
            requirements: ['id' => '[^/]+'],
            methods: ['POST'],
        ));

        foreach ($this->actionRegistry?->all() ?? [] as $action) {
            $routes->add($action['routeName'], new Route(
                $prefix . '/' . ltrim($action['routePath'], '/'),
                ['_controller' => $action['controller'], '_lumine_admin_action' => true],
                methods: [$action['routeMethod']],
            ));
        }

        return $routes;
    }
}
