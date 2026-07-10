<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\RouterInterface;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigTest;

final class AdminExtension extends AbstractExtension implements GlobalsInterface
{
    /**
     * @param list<string> $locales
     * @param list<string> $rtlLocales
     */
    public function __construct(
        #[Autowire(param: 'lumine_admin.title')]
        private readonly string $title,
        #[Autowire(param: 'lumine_admin.primary_color')]
        private readonly string $primaryColor,
        #[Autowire(param: 'lumine_admin.dark_mode')]
        private readonly bool $darkMode,
        #[Autowire(param: 'lumine_admin.showcase_features')]
        private readonly bool $showcaseFeatures,
        #[Autowire(param: 'lumine_admin.locales')]
        private readonly array $locales,
        #[Autowire(param: 'lumine_admin.rtl_locales')]
        private readonly array $rtlLocales,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $security,
        #[Autowire(param: 'lumine_admin.impersonation')]
        private readonly array $impersonation,
        private readonly RouterInterface $router,
    ) {}

    public function getTests(): array
    {
        return [
            new TwigTest('instanceof', static function (mixed $value, string $class): bool {
                return $value instanceof $class;
            }),
        ];
    }

    public function getGlobals(): array
    {
        return [
            'admin' => [
                'title' => $this->title,
                'primary_color' => $this->primaryColor,
                'dark_mode' => $this->darkMode,
                'showcase_features' => $this->showcaseFeatures,
                'locales' => $this->locales,
                'rtl_locales' => $this->rtlLocales,
                'logout_route' => $this->security['logout_route'],
                'logout_route_exists' => $this->router->getRouteCollection()->get($this->security['logout_route']) !== null,
                'impersonation_enabled' => $this->impersonation['enabled'],
            ],
            'lumine_xlsx_available' => class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class),
            // BKL-264: templates feature-detect doctrine/orm to hide the global
            // search field and relation autocomplete when it is not installed.
            'lumine_doctrine_available' => class_exists(\Doctrine\ORM\EntityManager::class),
        ];
    }
}
