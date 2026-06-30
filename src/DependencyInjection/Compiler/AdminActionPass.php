<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DependencyInjection\Compiler;

use Sensiolabs\LumineAdminBundle\Attribute\AdminAction;
use Sensiolabs\LumineAdminBundle\Routing\AdminActionRegistry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Scans all services tagged controller.service_arguments for methods
 * annotated with #[AdminAction] and populates AdminActionRegistry.
 */
final class AdminActionPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $actions = [];

        foreach (array_keys($container->findTaggedServiceIds('controller.service_arguments')) as $id) {
            $definition = $container->getDefinition($id);
            $class = $definition->getClass() ?? $id;

            if (!class_exists($class)) {
                continue;
            }

            $reflection = new \ReflectionClass($class);

            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $attrs = $method->getAttributes(AdminAction::class);
                if ($attrs === []) {
                    continue;
                }

                /** @var AdminAction $adminAction */
                $adminAction = $attrs[0]->newInstance();

                $actions[] = [
                    'controller' => $class . '::' . $method->getName(),
                    'routePath'  => $adminAction->routePath,
                    'routeName'  => $adminAction->routeName,
                    'routeMethod' => $adminAction->routeMethod,
                    'dashboard'  => $adminAction->dashboard,
                ];
            }
        }

        if ($actions === []) {
            return;
        }

        $container->getDefinition(AdminActionRegistry::class)
            ->setArgument('$actions', $actions);
    }
}
