<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle;

use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\WidgetInterface;
use Sensiolabs\LumineAdminBundle\DataCollector\AdminDataCollector;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DependencyInjection\Compiler\AdminActionPass;
use Sensiolabs\LumineAdminBundle\DependencyInjection\Compiler\DataProviderPass;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\HttpKernel\DataCollector\DataCollectorInterface;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

class LumineAdminBundle extends AbstractBundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->registerForAutoconfiguration(AbstractResource::class)
            ->addTag('lumine_admin.resource');

        $container->registerForAutoconfiguration(AbstractDashboard::class)
            ->addTag('lumine_admin.dashboard');

        $container->registerForAutoconfiguration(AbstractAdminPage::class)
            ->addTag('lumine_admin.page');

        $container->registerForAutoconfiguration(WidgetInterface::class)
            ->addTag('lumine_admin.widget');

        $container->addCompilerPass(new DataProviderPass());
        $container->addCompilerPass(new AdminActionPass());
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('title')->defaultValue('Administration')->end()
                ->scalarNode('route_prefix')->defaultValue('/admin')->end()
                ->scalarNode('primary_color')
                    ->defaultValue('indigo')
                    ->validate()
                        ->ifTrue(static fn (mixed $value): bool => !\is_string($value) || 1 !== preg_match('/^[a-z][a-z0-9-]*$/', $value) || 'primary' === $value)
                        ->thenInvalid('The "lumine_admin.primary_color" option must be a Tailwind color name, for example "indigo", "emerald", or "rose".')
                    ->end()
                ->end()
                ->booleanNode('dark_mode')->defaultFalse()->end()
                ->booleanNode('showcase_features')
                    ->defaultFalse()
                    ->info('Render the "Demonstrated features" callout on top of each page. Intended for demo/dev environments; disabled by default so it never leaks into real applications.')
                ->end()
                ->arrayNode('locales')
                    ->scalarPrototype()->end()
                    ->defaultValue(['en', 'fr'])
                ->end()
                ->arrayNode('rtl_locales')
                    ->scalarPrototype()->end()
                    ->defaultValue(['ar', 'he', 'fa', 'ur'])
                    ->info('Locale codes rendered right-to-left. When the current admin locale is in this list, the base layout sets dir="rtl" on <html>.')
                ->end()
                ->arrayNode('security')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('guard_role')->defaultValue('ROLE_ADMIN')->end()
                        ->scalarNode('logout_route')->defaultValue('app_logout')->end()
                    ->end()
                ->end()
                ->arrayNode('events')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultTrue()->end()
                        ->booleanNode('create')->defaultTrue()->end()
                        ->booleanNode('update')->defaultTrue()->end()
                        ->booleanNode('delete')->defaultTrue()->end()
                        ->booleanNode('replicate')->defaultTrue()->end()
                    ->end()
                ->end()
                ->arrayNode('impersonation')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                    ->end()
                ->end()
                ->arrayNode('audit_log')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                        ->scalarNode('entity_class')->defaultNull()->end()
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

        $container->extension('twig', [
            'form_themes' => ['@LumineAdmin/form/lumine_form_theme.html.twig'],
        ]);

        if ($builder->hasExtension('stimulus')) {
            $container->extension('stimulus', [
                'controller_paths' => $this->stimulusControllerPaths($builder),
            ]);
        }
    }

    /**
     * StimulusBundle declares `controller_paths` with a default value of
     * `%kernel.project_dir%/assets/controllers`, and a node default only applies when
     * *no* configuration source provides a value. Prepending our own path is therefore
     * enough to make that default disappear: the host application silently loses every
     * one of its own Stimulus controllers — pages still render, tests stay green.
     *
     * The default is not visible in `getExtensionConfig()` either (defaults are applied
     * later, at processConfiguration time), so it cannot simply be merged: it has to be
     * re-stated here. We only do so when the application configures no path of its own,
     * which reproduces exactly what would have happened without this bundle — an
     * application that declares `controller_paths` replaces the default on purpose, and
     * would get a duplicate entry (prototyped array nodes concatenate across sources).
     *
     * Our own path comes first so that a controller of the same name in the application
     * wins: the controllers map is built by iterating the paths in order, last one wins.
     *
     * @return list<string>
     */
    private function stimulusControllerPaths(ContainerBuilder $builder): array
    {
        $paths = [\dirname(__DIR__) . '/assets/controllers'];

        foreach ($builder->getExtensionConfig('stimulus') as $config) {
            if ([] !== ($config['controller_paths'] ?? [])) {
                return $paths;
            }
        }

        // Guard against re-introducing a path that does not exist: StimulusBundle globs
        // the configured directories eagerly and fails on a missing one.
        $applicationPath = '%kernel.project_dir%/assets/controllers';
        if (!$builder->fileExists((string) $builder->getParameterBag()->resolveValue($applicationPath), false)) {
            return $paths;
        }

        $paths[] = $applicationPath;

        return $paths;
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.yaml');

        $container->services()
            ->set(\Sensiolabs\LumineAdminBundle\EventSubscriber\AdminActionSubscriber::class)
            ->autowire()
            ->autoconfigure();

        // BKL-266: export/import are ORM-agnostic (depend only on
        // DataProviderInterface, always aliased) so they are registered
        // unconditionally. They stay excluded from the autowire glob
        // (config/services.yaml) to avoid double-registration.
        $container->services()
            ->set(\Sensiolabs\LumineAdminBundle\Service\ExportService::class)
            ->autowire()
            ->autoconfigure();

        $container->services()
            ->set(\Sensiolabs\LumineAdminBundle\Service\ImportService::class)
            ->autowire()
            ->autoconfigure();

        // BKL-266: global search and relation autocomplete are now ORM-agnostic
        // (DataProviderInterface + ResourceMetadataInterface fallback when no
        // EntityManager is available), so they are registered unconditionally.
        // '$em' stays optional ('@?') so the container boots without doctrine/orm;
        // the classes keep the Doctrine-specific code path (QueryBuilder /
        // ClassMetadata) under `if ($this->em !== null)`. They stay excluded from
        // the autowire glob (config/services.yaml) to avoid double-registration.
        $container->services()
            ->set(\Sensiolabs\LumineAdminBundle\Component\GlobalSearchComponent::class)
            ->autowire()
            ->autoconfigure()
            ->arg('$em', service(\Doctrine\ORM\EntityManagerInterface::class)->nullOnInvalid());

        $container->services()
            ->set(\Sensiolabs\LumineAdminBundle\Controller\AutocompleteController::class)
            ->autowire()
            ->autoconfigure()
            ->arg('$em', service(\Doctrine\ORM\EntityManagerInterface::class)->nullOnInvalid());

        // BKL-264: the maker scaffolds admin resources from Doctrine entities, so
        // it is gated on doctrine/orm too — otherwise its mandatory EntityManager
        // dependency would break the container in a maker-without-Doctrine setup.
        if (class_exists(\Symfony\Bundle\MakerBundle\Maker\AbstractMaker::class) && class_exists(\Doctrine\ORM\EntityManager::class)) {
            $container->services()
                ->set(\Sensiolabs\LumineAdminBundle\Maker\MakeAdminResource::class)
                ->autowire()
                ->autoconfigure();
        }

        $builder->setParameter('lumine_admin.title', $config['title']);
        $builder->setParameter('lumine_admin.route_prefix', $config['route_prefix']);
        $builder->setParameter('lumine_admin.primary_color', $config['primary_color']);
        $builder->setParameter('lumine_admin.dark_mode', $config['dark_mode']);
        $builder->setParameter('lumine_admin.showcase_features', $config['showcase_features']);
        $builder->setParameter('lumine_admin.locales', $config['locales']);
        $builder->setParameter('lumine_admin.rtl_locales', $config['rtl_locales']);
        $builder->setParameter('lumine_admin.security', $config['security']);
        $builder->setParameter('lumine_admin.events', $config['events']);
        $builder->setParameter('lumine_admin.impersonation', $config['impersonation']);
        $builder->setParameter('lumine_admin.audit_log', $config['audit_log']);

        if ($config['audit_log']['enabled'] && $config['audit_log']['entity_class'] !== null) {
            $container->services()
                ->set(\Sensiolabs\LumineAdminBundle\EventSubscriber\AuditLogSubscriber::class)
                ->autowire()
                ->autoconfigure()
                ->arg('$auditLogEntityClass', $config['audit_log']['entity_class']);
        }

        if (class_exists(\Doctrine\ORM\EntityManager::class)) {
            $container->services()
                ->set(\Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineOrmDataProvider::class)
                ->autowire()
                ->autoconfigure();

            $container->services()
                ->alias(DataProviderInterface::class, \Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineOrmDataProvider::class)
                ->public();
        }

        if (class_exists(\Symfony\Component\Mercure\HubInterface::class)) {
            $container->services()
                ->set(\Sensiolabs\LumineAdminBundle\EventSubscriber\MercureResourceSubscriber::class)
                ->autowire()
                ->autoconfigure()
                ->tag('doctrine.event_listener', ['event' => 'postPersist', 'lazy' => true])
                ->tag('doctrine.event_listener', ['event' => 'postUpdate', 'lazy' => true])
                ->tag('doctrine.event_listener', ['event' => 'postRemove', 'lazy' => true]);
        }

        if (interface_exists(DataCollectorInterface::class)) {
            $container->services()
                ->set(AdminDataCollector::class)
                ->autowire()
                ->autoconfigure()
                ->tag('data_collector', [
                    'template' => '@LumineAdmin/data_collector/lumine_admin.html.twig',
                    'id' => 'lumine_admin',
                    'priority' => 255,
                ]);
        }
    }
}
