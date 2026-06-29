<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DependencyInjection\Compiler;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Ensures that at least one DataProviderInterface implementation is registered.
 *
 * If Doctrine ORM is not available and no custom implementation was provided,
 * this pass throws a clear error at compile time.
 */
final class DataProviderPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if ($container->hasAlias(DataProviderInterface::class) || $container->hasDefinition(DataProviderInterface::class)) {
            return;
        }

        throw new \LogicException(
            'No DataProviderInterface implementation found. '
            . 'Install doctrine/orm and doctrine/doctrine-bundle, '
            . 'or register a custom service implementing '
            . DataProviderInterface::class . '.'
        );
    }
}
