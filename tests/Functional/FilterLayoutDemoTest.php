<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-244: demonstrate the non-default filter layouts.
 *
 * ProductResource renders FilterLayout::CollapsiblePanel, ArticleResource renders
 * FilterLayout::AboveContent, while resources keeping the default (OrderResource)
 * stay on FilterLayout::Inline. Each layout emits distinct DOM markers.
 */
final class FilterLayoutDemoTest extends WebTestCase
{
    private KernelBrowser $client;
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
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->executeStatement('TRUNCATE TABLE "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testProductListUsesCollapsiblePanelFilterLayout(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        self::assertSelectorExists('[data-lumine-filter-bar][data-controller="lumine-collapsible"]');
        self::assertSelectorExists('#filter-panel-body-product');
        self::assertSelectorCount(0, '[data-lumine-filter-bar].bg-primary-50');
    }

    public function testArticleListUsesAboveContentFilterLayout(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article');

        $this->assertResponseIsSuccessful();
        self::assertSelectorExists('[data-lumine-filter-bar].bg-primary-50');
        self::assertSelectorCount(0, '[data-lumine-filter-bar][data-controller="lumine-collapsible"]');
    }

    public function testOrderListKeepsInlineFilterLayout(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/order');

        $this->assertResponseIsSuccessful();
        self::assertSelectorExists('[data-lumine-filter-bar]');
        self::assertSelectorCount(0, '[data-lumine-filter-bar][data-controller="lumine-collapsible"]');
        self::assertSelectorCount(0, '[data-lumine-filter-bar].bg-primary-50');
    }

    private function createAdminUser(string $email = 'admin@filter-layout-test.com'): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setName('Admin')
            ->setRoles(['ROLE_ADMIN']);
        $user->setPassword('$2y$13$fake-bcrypt-hash-for-tests');

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
