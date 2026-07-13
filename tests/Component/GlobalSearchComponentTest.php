<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Component;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Sensiolabs\LumineAdminBundle\Component\GlobalSearchComponent;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\GlobalSearch\BadFieldSearchResource;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class GlobalSearchComponentTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    private EntityManagerInterface $em;

    public static function setUpBeforeClass(): void
    {
        static::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $meta = $em->getMetadataFactory()->getAllMetadata();
        $tool = new SchemaTool($em);
        $tool->dropSchema($meta);
        $tool->createSchema($meta);
        static::ensureKernelShutdown();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE "user", product, article, category RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testReturnsEmptyWhenQueryTooShort(): void
    {
        $this->createProduct('GlobalSearchUniqueProductName');

        $component = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($this->createAdminUser());
        $component->set('query', 'G');
        $html = $component->render()->toString();

        $this->assertStringNotContainsString('GlobalSearchUniqueProductName', $html);
    }

    public function testFindsProductByName(): void
    {
        $this->createProduct('GlobalSearchTestLaptop');

        $component = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($this->createAdminUser());
        $component->set('query', 'GlobalSearch');
        $html = $component->render()->toString();

        $this->assertStringContainsString('GlobalSearchTestLaptop', $html);
    }

    public function testFindsProductByNameCaseInsensitive(): void
    {
        $this->createProduct('GlobalSearchMixedCaseLaptop');

        $component = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($this->createAdminUser());
        $component->set('query', 'globalsearchmixedcaselaptop');
        $html = $component->render()->toString();

        $this->assertStringContainsString('GlobalSearchMixedCaseLaptop', $html);
    }

    public function testTreatsLikeWildcardsAsLiterals(): void
    {
        $this->createProduct('Global 100% Match');
        $this->createProduct('Global 100X Match');
        $this->createProduct('Global SKU_A');
        $this->createProduct('Global SKUXA');

        $component = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($this->createAdminUser());

        $component->set('query', '100%');
        $percentHtml = $component->render()->toString();

        $this->assertStringContainsString('Global 100% Match', $percentHtml);
        $this->assertStringNotContainsString('Global 100X Match', $percentHtml);

        $component->set('query', 'SKU_');
        $underscoreHtml = $component->render()->toString();

        $this->assertStringContainsString('Global SKU_A', $underscoreHtml);
        $this->assertStringNotContainsString('Global SKUXA', $underscoreHtml);
    }

    public function testFindsArticleByTitle(): void
    {
        $this->createArticle('GlobalSearchTestArticleXYZ');

        $component = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($this->createAdminUser());
        $component->set('query', 'GlobalSearchTest');
        $html = $component->render()->toString();

        $this->assertStringContainsString('GlobalSearchTestArticleXYZ', $html);
    }

    public function testFindsUserByEmail(): void
    {
        $this->createUser('SearchableUser', 'globalsearchtest@example.com');

        $component = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($this->createAdminUser());
        $component->set('query', 'globalsearchtest');
        $html = $component->render()->toString();

        $this->assertStringContainsString('SearchableUser', $html);
    }

    public function testDoesNotReturnNonSearchableResource(): void
    {
        $this->createCategory('NonSearchableTestCategory999');

        $component = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($this->createAdminUser());
        $component->set('query', 'NonSearchableTestCategory999');
        $html = $component->render()->toString();

        // CategoryResource does not override isGloballySearchable() → returns false by default
        // so categories must never appear in global search results
        $this->assertStringNotContainsString('Catégories', $html);
    }

    public function testMaxFiveResultsPerResource(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->createProduct('SearchLimitTestProduct' . $i);
        }

        $component = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($this->createAdminUser());
        $component->set('query', 'SearchLimitTest');
        $html = $component->render()->toString();

        // Count product name labels only (not the query string in data-live-props-value / value attr)
        $this->assertLessThanOrEqual(5, substr_count($html, 'SearchLimitTestProduct'));
    }

    public function testCanShowRoleFiltersResource(): void
    {
        $product = (new Product())
            ->setName('PrivateProduct')
            ->setDescription('PrivateRestrictedDesc999')
            ->setPrice('1.00')
            ->setInStock(true);
        $this->em->persist($product);

        // ROLE_ADMIN without ROLE_SUPER_ADMIN should not see PrivateProductResource (canShow='ROLE_SUPER_ADMIN')
        $limitedAdmin = (new User())
            ->setName('Limited Admin')
            ->setEmail('limited@test.com')
            ->setRoles(['ROLE_ADMIN'])
            ->setPassword('password');
        $this->em->persist($limitedAdmin);
        $this->em->flush();

        $component = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($limitedAdmin);
        $component->set('query', 'PrivateRestrictedDesc');
        $html = $component->render()->toString();

        // ProductResource (canShow=true) finds via description → 'Products' appears
        $this->assertStringContainsString('Products', $html);
        // PrivateProductResource (canShow='ROLE_SUPER_ADMIN') must be excluded
        $this->assertStringNotContainsString('Private products', $html);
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

    private function createUser(string $name, string $email): User
    {
        $user = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRoles(['ROLE_USER'])
            ->setPassword('password');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createProduct(string $name): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setPrice('9.99')
            ->setInStock(true);
        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }

    private function createArticle(string $title): Article
    {
        $article = (new Article())->setTitle($title);
        $this->em->persist($article);
        $this->em->flush();

        return $article;
    }

    private function createCategory(string $name): Category
    {
        $category = (new Category())->setName($name);
        $this->em->persist($category);
        $this->em->flush();

        return $category;
    }

    public function testCanShowFalseExcludesResource(): void
    {
        $product = new Product();
        $product->setName('CanShowFalseProductGS999');
        $product->setPrice('1.00');
        $product->setInStock(true);
        $this->em->persist($product);
        $this->em->flush();

        $user = $this->createAdminUser();
        $html = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($user)
            ->set('query', 'CanShowFalseProduct')
            ->render()
            ->toString();

        // The base ProductResource (canShow=true) must find the result
        self::assertStringContainsString('CanShowFalseProductGS999', $html);
        // The CanShowFalseGSResource label must NOT appear (resource skipped due to canShow=false)
        self::assertStringNotContainsString('CanShowFalseGSResource', $html);
    }

    public function testSoftDeletedArticleExcludedFromGlobalSearch(): void
    {
        $active = new Article();
        $active->setTitle('GSActiveTitleXYZ789');
        $active->setContent('active content');
        $active->setStatus(ArticleStatus::Draft);
        $this->em->persist($active);

        $deleted = new Article();
        $deleted->setTitle('GSSoftDeletedTitleXYZ789');
        $deleted->setContent('deleted content');
        $deleted->setStatus(ArticleStatus::Draft);
        $deleted->setDeletedAt(new \DateTimeImmutable());
        $this->em->persist($deleted);
        $this->em->flush();

        $user = $this->createAdminUser();
        $html = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($user)
            ->set('query', 'GSActiveTitleXYZ789')
            ->render()
            ->toString();

        self::assertStringContainsString('GSActiveTitleXYZ789', $html);

        $html2 = $this->createLiveComponent(name: 'Admin:GlobalSearch', data: [])
            ->actingAs($user)
            ->set('query', 'GSSoftDeletedTitleXYZ789')
            ->render()
            ->toString();

        // The soft-deleted article must not appear in the result items (truncate spans)
        // The title string may still appear in the search input value or "No results" text
        self::assertStringContainsString('No results', $html2);
    }

    public function testInvalidFieldThrowsInvalidArgumentException(): void
    {
        $product = new Product();
        $product->setName('BadFieldTestProduct');
        $product->setPrice('1.00');
        $product->setInStock(true);
        $this->em->persist($product);
        $this->em->flush();

        // Build a registry with only BadFieldSearchResource so it does not pollute other tests
        $badResource = new BadFieldSearchResource();
        $registry = new ResourceRegistry([$badResource]);

        $component = new GlobalSearchComponent(
            $registry,
            $this->em,
            static::getContainer()->get(PropertyAccessorInterface::class),
            static::getContainer()->get(UrlGeneratorInterface::class),
            static::getContainer()->get(Security::class),
            ['guard_role' => 'ROLE_ADMIN'],
            static::getContainer()->get(\Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface::class),
        );
        $component->query = 'BadFieldTest';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/declares invalid global search fields/');

        $component->getResults();
    }

    public function testCheckGuardRoleDoesNotThrowWhenUserHasRole(): void
    {
        $registry = static::getContainer()->get(ResourceRegistry::class);
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->with('ROLE_ADMIN')->willReturn(true);

        $component = new GlobalSearchComponent(
            $registry,
            $this->em,
            static::getContainer()->get(PropertyAccessorInterface::class),
            static::getContainer()->get(UrlGeneratorInterface::class),
            $security,
            ['guard_role' => 'ROLE_ADMIN'],
            static::getContainer()->get(\Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface::class),
        );

        $component->checkGuardRole();

        $this->addToAssertionCount(1);
    }

    public function testCheckGuardRoleThrowsWhenUserLacksRole(): void
    {
        $registry = static::getContainer()->get(ResourceRegistry::class);
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->with('ROLE_ADMIN')->willReturn(false);

        $component = new GlobalSearchComponent(
            $registry,
            $this->em,
            static::getContainer()->get(PropertyAccessorInterface::class),
            static::getContainer()->get(UrlGeneratorInterface::class),
            $security,
            ['guard_role' => 'ROLE_ADMIN'],
            static::getContainer()->get(\Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface::class),
        );

        $this->expectException(AccessDeniedException::class);

        $component->checkGuardRole();
    }
}
