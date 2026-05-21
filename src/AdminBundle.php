<?php

declare(strict_types=1);

namespace Maruf\AdminBundle;

use Maruf\AdminBundle\Dashboard\AbstractDashboard;
use Maruf\AdminBundle\Resource\AbstractResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class AdminBundle extends AbstractBundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->registerForAutoconfiguration(AbstractResource::class)
            ->addTag('admin.resource');

        $container->registerForAutoconfiguration(AbstractDashboard::class)
            ->addTag('admin.dashboard');
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('title')->defaultValue('Administration')->end()
                ->scalarNode('route_prefix')->defaultValue('/admin')->end()
                ->scalarNode('primary_color')->defaultValue('indigo')->end()
                ->booleanNode('dark_mode')->defaultFalse()->end()
                ->arrayNode('security')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('guard_role')->defaultValue('ROLE_ADMIN')->end()
                        ->scalarNode('login_route')->defaultValue('app_login')->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->extension('framework', [
            'translator' => ['paths' => [\dirname(__DIR__) . '/translations']],
            'asset_mapper' => ['paths' => [\dirname(__DIR__) . '/assets']],
        ]);
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.yaml');

        $builder->setParameter('admin.title', $config['title']);
        $builder->setParameter('admin.route_prefix', $config['route_prefix']);
        $builder->setParameter('admin.primary_color', $config['primary_color']);
        $builder->setParameter('admin.dark_mode', $config['dark_mode']);
        $builder->setParameter('admin.security', $config['security']);
    }
}
