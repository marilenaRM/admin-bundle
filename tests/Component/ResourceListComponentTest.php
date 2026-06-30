<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Component;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Sensiolabs\LumineAdminBundle\Component\ResourceListComponent;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class ResourceListComponentTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    private EntityManagerInterface $em;

    public static function setUpBeforeClass(): void
    {
        static::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $em->getConnection();
        $conn->executeStatement('DROP SCHEMA IF EXISTS public CASCADE');
        $conn->executeStatement('CREATE SCHEMA public');
        $conn->executeStatement('GRANT ALL ON SCHEMA public TO PUBLIC');
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
        static::ensureKernelShutdown();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE "user", product, article RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testLiveSearch(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('q', 'Laptop');
        $html = $component->render()->toString();

        $this->assertStringContainsString('Laptop', $html);
        $this->assertStringNotContainsString('Mouse', $html);
    }

    public function testLiveSearchNoMatch(): void
    {
        $this->createProduct('Laptop');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('q', 'zzznomatch');
        $html = $component->render()->toString();

        $this->assertStringNotContainsString('Laptop', $html);
    }

    public function testListWidgetsReceiveCurrentSearchAndFilterState(): void
    {
        $this->createProduct('Laptop', '999.00', true);
        $this->createProduct('Mouse', '25.00', false);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $initial = $component->render()->crawler();
        $this->assertSame('2', trim($initial->filter('[data-lumine-list-widget] [data-lumine-stats-card-value]')->first()->text()));

        $component->set('q', 'Mouse');
        $component->set('filters', ['inStock' => '0']);
        $filtered = $component->render()->crawler();

        $this->assertSame('1', trim($filtered->filter('[data-lumine-list-widget] [data-lumine-stats-card-value]')->first()->text()));
    }

    public function testColumnSummarySeparatesCurrentPageAndFilteredTotal(): void
    {
        foreach (range(1, 16) as $number) {
            $this->createProduct(sprintf('Product %02d', $number), (string) $number);
        }

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product-summary'],
        )->actingAs($this->createAdminUser());

        $firstPage = $component->render()->crawler();
        $this->assertStringContainsString('135,00', $firstPage->filter('[data-lumine-table-summary="page"] [data-lumine-table-summary-value="price"]')->text());
        $this->assertStringContainsString('136,00', $firstPage->filter('[data-lumine-table-summary="total"] [data-lumine-table-summary-value="price"]')->text());
        $this->assertStringContainsString('15.00', $firstPage->filter('[data-lumine-table-summary="page"] [data-lumine-table-summary-value="id"]')->text());
        $this->assertStringContainsString('16.00', $firstPage->filter('[data-lumine-table-summary="total"] [data-lumine-table-summary-value="id"]')->text());

        $component->set('page', 2);
        $secondPage = $component->render()->crawler();
        $this->assertStringContainsString('1,00', $secondPage->filter('[data-lumine-table-summary="page"] [data-lumine-table-summary-value="price"]')->text());
        $this->assertStringContainsString('136,00', $secondPage->filter('[data-lumine-table-summary="total"] [data-lumine-table-summary-value="price"]')->text());

        $component->set('q', 'Product 01');
        $filtered = $component->render()->crawler();
        $this->assertStringContainsString('1,00', $filtered->filter('[data-lumine-table-summary="total"] [data-lumine-table-summary-value="price"]')->text());
    }
  
    public function testToggleableColumnsRenderAnAccessibleResourceScopedMenu(): void
    {
        $this->createProduct('Laptop');

        $crawler = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser())->render()->crawler();

        self::assertStringContainsString('Columns', $crawler->filter('[data-lumine-table-columns-target="trigger"]')->text());
        self::assertCount(1, $crawler->filter('[data-lumine-table-columns-storage-key-value="lumine_admin.columns.product"]'));
        self::assertCount(1, $crawler->filter('#columns-menu-product[hidden] fieldset legend'));
        self::assertCount(3, $crawler->filter('[data-lumine-table-columns-target="checkbox"]'));
        self::assertCount(1, $crawler->filter('[data-lumine-table-columns-target="checkbox"][value="category"]'));
        self::assertCount(2, $crawler->filter('[data-lumine-table-columns-target="column"][data-column-name="category"]'));
        self::assertCount(0, $crawler->filter('[data-lumine-table-columns-target="checkbox"][value="name"]'));
    }

    public function testLiveSearchTreatsLikeWildcardsAsLiterals(): void
    {
        $this->createProduct('100% Match');
        $this->createProduct('100X Match');
        $this->createProduct('SKU_A');
        $this->createProduct('SKUXA');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('q', '100%');
        $percentHtml = $component->render()->toString();

        $this->assertStringContainsString('100% Match', $percentHtml);
        $this->assertStringNotContainsString('100X Match', $percentHtml);

        $component->set('q', 'SKU_');
        $underscoreHtml = $component->render()->toString();

        $this->assertStringContainsString('SKU_A', $underscoreHtml);
        $this->assertStringNotContainsString('SKUXA', $underscoreHtml);
    }

    public function testLiveSortAsc(): void
    {
        $this->createProduct('Zebra');
        $this->createProduct('Apple');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('sort', 'name');
        $component->set('dir', 'ASC');
        $html = $component->render()->toString();

        $this->assertStringContainsString('Apple', $html);
        $this->assertStringContainsString('Zebra', $html);
        $this->assertLessThan(strpos($html, 'Zebra'), strpos($html, 'Apple'));
    }

    public function testLiveSortDesc(): void
    {
        $this->createProduct('Apple');
        $this->createProduct('Zebra');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('sort', 'name');
        $component->set('dir', 'DESC');
        $html = $component->render()->toString();

        $this->assertStringContainsString('Apple', $html);
        $this->assertStringContainsString('Zebra', $html);
        $this->assertLessThan(strpos($html, 'Apple'), strpos($html, 'Zebra'));
    }

    public function testLivePaginationFirstPage(): void
    {
        // ID DESC order: AlphaFirst gets the lowest ID → lands on page 2
        $this->createProduct('AlphaFirst');
        for ($i = 1; $i <= 15; $i++) {
            $this->createProduct("Beta-$i");
        }

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        $this->assertStringNotContainsString('AlphaFirst', $html);
    }

    public function testLivePaginationSecondPage(): void
    {
        $this->createProduct('AlphaFirst');
        for ($i = 1; $i <= 15; $i++) {
            $this->createProduct("Beta-$i");
        }

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('page', 2);
        $html = $component->render()->toString();

        $this->assertStringContainsString('AlphaFirst', $html);
    }

    public function testLivePaginationClampsPageBelowOne(): void
    {
        $this->createProduct('AlphaFirst');
        for ($i = 1; $i <= 15; $i++) {
            $this->createProduct("Beta-$i");
        }

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('page', 0);
        $html = $component->render()->toString();

        $this->assertStringContainsString('Beta-15', $html);
        $this->assertStringNotContainsString('AlphaFirst', $html);
    }

    public function testLivePaginationClampsPageAboveLastPage(): void
    {
        $this->createProduct('AlphaFirst');
        for ($i = 1; $i <= 15; $i++) {
            $this->createProduct("Beta-$i");
        }

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('page', 9999);
        $html = $component->render()->toString();

        $this->assertStringContainsString('AlphaFirst', $html);
        $this->assertStringNotContainsString('Beta-15', $html);
    }

    public function testLivePaginationUsesResourcePerPage(): void
    {
        $this->createProduct('AlphaFirst');
        for ($i = 1; $i <= 5; $i++) {
            $this->createProduct("Beta-$i");
        }

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product-paginated'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        $this->assertStringNotContainsString('AlphaFirst', $html);

        $component->set('page', 2);
        $secondPageHtml = $component->render()->toString();

        $this->assertStringContainsString('AlphaFirst', $secondPageHtml);
        $this->assertStringNotContainsString('Beta-5', $secondPageHtml);
    }

    public function testFilterBarRenderedWhenFiltersConfigured(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        $this->assertStringContainsString('data-lumine-filter-bar', $html);
    }

    public function testFilterBarHiddenWhenNoFiltersConfigured(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'user'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        $this->assertStringNotContainsString('data-lumine-filter-bar', $html);
    }

    public function testTextFilterFiltersResults(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('filters', ['name' => 'Laptop']);
        $html = $component->render()->toString();

        $this->assertStringContainsString('Laptop', $html);
        $this->assertStringNotContainsString('Mouse', $html);
    }

    public function testTextFilterTreatsLikeWildcardsAsLiterals(): void
    {
        $this->createProduct('Filter 100% Match');
        $this->createProduct('Filter 100X Match');
        $this->createProduct('Filter SKU_A');
        $this->createProduct('Filter SKUXA');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('filters', ['name' => '100%']);
        $percentHtml = $component->render()->toString();

        $this->assertStringContainsString('Filter 100% Match', $percentHtml);
        $this->assertStringNotContainsString('Filter 100X Match', $percentHtml);

        $component->set('filters', ['name' => 'SKU_']);
        $underscoreHtml = $component->render()->toString();

        $this->assertStringContainsString('Filter SKU_A', $underscoreHtml);
        $this->assertStringNotContainsString('Filter SKUXA', $underscoreHtml);
    }

    public function testBooleanFilterFiltersResults(): void
    {
        $this->createProduct('InStockProduct', '9.99', true);
        $this->createProduct('OutOfStockProduct', '9.99', false);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('filters', ['inStock' => '0']);
        $html = $component->render()->toString();

        $this->assertStringContainsString('OutOfStockProduct', $html);
        $this->assertStringNotContainsString('InStockProduct', $html);
    }

    public function testQueryBuilderFilterCombinesConfiguredRulesWithAndAndOr(): void
    {
        $this->createProduct('Laptop available', '999.00', true);
        $this->createProduct('Laptop unavailable', '899.00', false);
        $this->createProduct('Mouse unavailable', '25.00', false);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $rules = [
            ['field' => 'name', 'operator' => 'contains', 'value' => 'Laptop'],
            ['field' => 'inStock', 'operator' => 'is_false', 'value' => ''],
        ];
        $component->set('filters', ['advanced' => ['combinator' => 'and', 'rules' => $rules]]);
        $andHtml = $component->render()->toString();

        self::assertStringNotContainsString('Laptop available', $andHtml);
        self::assertStringContainsString('Laptop unavailable', $andHtml);
        self::assertStringNotContainsString('Mouse unavailable', $andHtml);

        $component->set('filters', ['advanced' => ['combinator' => 'or', 'rules' => $rules]]);
        $orHtml = $component->render()->toString();

        self::assertStringContainsString('Laptop available', $orHtml);
        self::assertStringContainsString('Laptop unavailable', $orHtml);
        self::assertStringContainsString('Mouse unavailable', $orHtml);
    }

    public function testQueryBuilderUiCanAddAndRemoveRules(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $initial = $component->render()->crawler();
        self::assertCount(1, $initial->filter('[data-lumine-query-builder="advanced"]'));
        self::assertCount(1, $initial->filter('[data-lumine-query-builder-rule]'));

        $component->call('addQueryBuilderRule', ['filter' => 'advanced']);
        self::assertCount(2, $component->render()->crawler()->filter('[data-lumine-query-builder-rule]'));

        $component->call('removeQueryBuilderRule', ['filter' => 'advanced', 'index' => 0]);
        self::assertCount(1, $component->render()->crawler()->filter('[data-lumine-query-builder-rule]'));
    }

    public function testQueryBuilderIgnoresBrowserSuppliedFieldsAndOperators(): void
    {
        $this->createProduct('Safe product');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('filters', ['advanced' => [
            'combinator' => 'or) OR 1 = 1',
            'rules' => [
                ['field' => 'name) = 1 OR (1', 'operator' => 'equals', 'value' => 'attack'],
                ['field' => 'name', 'operator' => 'arbitrary_dql', 'value' => 'attack'],
            ],
        ]]);

        self::assertStringContainsString('Safe product', $component->render()->toString());
    }

    public function testResetFiltersAction(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $component->set('filters', ['name' => 'Laptop']);
        $component->call('resetFilters');
        $html = $component->render()->toString();

        $this->assertStringContainsString('Laptop', $html);
        $this->assertStringContainsString('Mouse', $html);
    }

    public function testSoftDeletedEntityHiddenByDefault(): void
    {
        $this->createArticle('ArticleAlphaXYZ');
        $softDeleted = $this->createArticle('ArticleSoftDeletedXYZ');
        $softDeleted->setDeletedAt(new \DateTimeImmutable());
        $this->em->flush();

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article'],
        )->actingAs($this->createAdminUser());

        $rendered = $component->render();

        $this->assertStringContainsString('ArticleAlphaXYZ', $rendered->toString());
        $this->assertCount(0, $rendered->crawler()->filterXPath('//td[contains(., "ArticleSoftDeletedXYZ")]'));
    }

    public function testSoftDeletedEntityVisibleWhenShowDeletedEnabled(): void
    {
        $this->createArticle('ArticleAlphaXYZ');
        $softDeleted = $this->createArticle('ArticleSoftDeletedXYZ');
        $softDeleted->setDeletedAt(new \DateTimeImmutable());
        $this->em->flush();

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article'],
        )->actingAs($this->createAdminUser());

        $component->set('showDeleted', true);
        $html = $component->render()->toString();

        $this->assertStringContainsString('ArticleAlphaXYZ', $html);
        $this->assertStringContainsString('ArticleSoftDeletedXYZ', $html);
    }

    public function testResetFiltersAlsoClearsShowDeleted(): void
    {
        $softDeleted = $this->createArticle('ArticleResetTestXYZ');
        $softDeleted->setDeletedAt(new \DateTimeImmutable());
        $this->em->flush();

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article'],
        )->actingAs($this->createAdminUser());

        $component->set('showDeleted', true);
        $component->call('resetFilters');
        $rendered = $component->render();

        $this->assertCount(0, $rendered->crawler()->filterXPath('//td[contains(., "ArticleResetTestXYZ")]'));
    }

    private function createArticle(string $title): Article
    {
        $article = (new Article())->setTitle($title);
        $this->em->persist($article);
        $this->em->flush();
        return $article;
    }

    private function createAdminUser(): User
    {
        $user = (new User())
            ->setName('Admin')
            ->setEmail('admin@test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createProduct(string $name, string $price = '9.99', bool $inStock = true): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setPrice($price)
            ->setInStock($inStock);
        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }

    public function testCustomAliasSearch(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product-custom-alias'],
        )->actingAs($this->createAdminUser());

        $component->set('q', 'Laptop');
        $html = $component->render()->toString();

        $this->assertStringContainsString('Laptop', $html);
        $this->assertStringNotContainsString('Mouse', $html);
    }

    public function testCustomAliasSortAsc(): void
    {
        $this->createProduct('Zebra');
        $this->createProduct('Apple');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product-custom-alias'],
        )->actingAs($this->createAdminUser());

        $component->set('sort', 'name');
        $component->set('dir', 'ASC');
        $html = $component->render()->toString();

        $this->assertStringContainsString('Apple', $html);
        $this->assertStringContainsString('Zebra', $html);
        $this->assertLessThan(strpos($html, 'Zebra'), strpos($html, 'Apple'));
    }

    public function testCustomAliasFilter(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product-custom-alias'],
        )->actingAs($this->createAdminUser());

        $component->set('filters', ['name' => 'Laptop']);
        $html = $component->render()->toString();

        $this->assertStringContainsString('Laptop', $html);
        $this->assertStringNotContainsString('Mouse', $html);
    }

    public function testCustomAliasTotalCount(): void
    {
        $this->createProduct('P1');
        $this->createProduct('P2');
        $this->createProduct('P3');

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product-custom-alias'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        $this->assertStringContainsString('P1', $html);
        $this->assertStringContainsString('P2', $html);
        $this->assertStringContainsString('P3', $html);
    }

    public function testCheckGuardRoleDoesNotThrowWhenUserHasRole(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->with('ROLE_ADMIN')->willReturn(true);

        $component = new ResourceListComponent(
            static::getContainer()->get(ResourceRegistry::class),
            $this->em,
            $this->createMock(DataProviderInterface::class),
            static::getContainer()->get(PropertyAccessorInterface::class),
            static::getContainer()->get(UrlGeneratorInterface::class),
            $security,
            static::getContainer()->get(TranslatorInterface::class),
            ['guard_role' => 'ROLE_ADMIN'],
        );

        $component->checkGuardRole();

        $this->addToAssertionCount(1);
    }

    public function testCheckGuardRoleThrowsWhenUserLacksRole(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->with('ROLE_ADMIN')->willReturn(false);

        $component = new ResourceListComponent(
            static::getContainer()->get(ResourceRegistry::class),
            $this->em,
            $this->createMock(DataProviderInterface::class),
            static::getContainer()->get(PropertyAccessorInterface::class),
            static::getContainer()->get(UrlGeneratorInterface::class),
            $security,
            static::getContainer()->get(TranslatorInterface::class),
            ['guard_role' => 'ROLE_ADMIN'],
        );

        $this->expectException(AccessDeniedException::class);

        $component->checkGuardRole();
    }

    public function testTabBarRenderedWhenTabsConfigured(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-tabbed'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        $this->assertStringContainsString('role="tablist"', $html);
        $this->assertStringContainsString('role="tab"', $html);
    }

    public function testTabBarHiddenWhenNoTabsConfigured(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        $this->assertStringNotContainsString('role="tablist"', $html);
    }

    public function testTabScopeFiltersByActiveTab(): void
    {
        $this->createArticleWithStatus('DraftArticleXYZ', ArticleStatus::Draft);
        $this->createArticleWithStatus('PublishedArticleXYZ', ArticleStatus::Published);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-tabbed', 'tab' => 'published'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        $this->assertStringContainsString('PublishedArticleXYZ', $html);
        $this->assertStringNotContainsString('DraftArticleXYZ', $html);
    }

    public function testTabScopeAllTabShowsAllArticles(): void
    {
        $this->createArticleWithStatus('DraftArticleABC', ArticleStatus::Draft);
        $this->createArticleWithStatus('PublishedArticleABC', ArticleStatus::Published);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-tabbed', 'tab' => 'all'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        $this->assertStringContainsString('DraftArticleABC', $html);
        $this->assertStringContainsString('PublishedArticleABC', $html);
    }

    public function testActiveTabHasAriaSelectedTrue(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-tabbed', 'tab' => 'published'],
        )->actingAs($this->createAdminUser());

        $rendered = $component->render();
        $crawler = $rendered->crawler();

        $this->assertCount(1, $crawler->filter('[role="tab"][aria-selected="true"]'));
        $this->assertCount(1, $crawler->filter('#tab-published[aria-selected="true"]'));
    }

    public function testTabScopeResetFiltersClearsTab(): void
    {
        $this->createArticleWithStatus('DraftTabReset', ArticleStatus::Draft);
        $this->createArticleWithStatus('PublishedTabReset', ArticleStatus::Published);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-tabbed', 'tab' => 'published'],
        )->actingAs($this->createAdminUser());

        $component->call('resetFilters');
        $html = $component->render()->toString();

        $this->assertStringContainsString('DraftTabReset', $html);
        $this->assertStringContainsString('PublishedTabReset', $html);
        $this->assertStringNotContainsString('aria-selected="true"', $html);
    }

    public function testSwitchTabActionFiltersResults(): void
    {
        $this->createArticleWithStatus('DraftSwitchTab', ArticleStatus::Draft);
        $this->createArticleWithStatus('PublishedSwitchTab', ArticleStatus::Published);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-tabbed'],
        )->actingAs($this->createAdminUser());

        $component->call('switchTab', ['tab' => 'published']);
        $html = $component->render()->toString();

        $this->assertStringContainsString('PublishedSwitchTab', $html);
        $this->assertStringNotContainsString('DraftSwitchTab', $html);
    }

    public function testSwitchTabActionResetsPageToOne(): void
    {
        $this->createArticleWithStatus('DraftResetPage', ArticleStatus::Draft);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-tabbed', 'page' => 3],
        )->actingAs($this->createAdminUser());

        $component->call('switchTab', ['tab' => 'draft']);
        $component->render();

        $this->assertSame(1, $component->component()->page);
    }

    public function testSetGroupActionGroupsByField(): void
    {
        $this->createArticleWithStatus('GroupedDraft', ArticleStatus::Draft);
        $this->createArticleWithStatus('GroupedPublished', ArticleStatus::Published);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-grouping'],
        )->actingAs($this->createAdminUser());

        $component->call('setGroup', ['field' => 'status']);

        $this->assertSame('status', $component->component()->groupBy);
        $this->assertSame('asc', $component->component()->groupDir);
    }

    public function testSetGroupActionTogglesDirectionOnSameField(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-grouping', 'groupBy' => 'status', 'groupDir' => 'asc'],
        )->actingAs($this->createAdminUser());

        $component->call('setGroup', ['field' => 'status']);

        $this->assertSame('status', $component->component()->groupBy);
        $this->assertSame('desc', $component->component()->groupDir);
    }

    private function createArticleWithStatus(string $title, ArticleStatus $status): Article
    {
        $article = (new Article())->setTitle($title)->setStatus($status);
        $this->em->persist($article);
        $this->em->flush();

        return $article;
    }
}
