<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Article;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RowLinkFunctionalTest extends WebTestCase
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
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE "user", product, category, tag, article, media, setting, "order", order_item, note, admin_test_code_named_record RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testListRowsAreClickableWhenShowActionExists(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();

        // Both product rows should have the row-link controller
        $this->assertSelectorCount(2, 'tr[data-controller="lumine-row-link"]');
    }

    public function testListRowHasCorrectShowUrl(): void
    {
        $product = $this->createProduct('Test Product');
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();

        $tr = $crawler->filter('tr[data-controller="lumine-row-link"]')->first();
        $this->assertNotNull($tr);

        $url = $tr->attr('data-lumine-row-link-url-value');
        $this->assertStringContainsString('/admin/product/' . $product->getId(), (string) $url);
    }

    public function testListRowHasAccessibilityAttributes(): void
    {
        $this->createProduct('Accessible Product');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('tr[data-controller="lumine-row-link"][tabindex="0"][role="link"]');
    }

    public function testListRowHasKeydownAction(): void
    {
        $this->createProduct('Keyboard Product');
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();

        $tr = $crawler->filter('tr[data-controller="lumine-row-link"]')->first();
        $dataAction = $tr->attr('data-action');

        $this->assertStringContainsString('keydown->lumine-row-link#handleKeydown', (string) $dataAction);
    }

    public function testArticleListRowsAreClickable(): void
    {
        $this->createArticle('First Article');
        $this->createArticle('Second Article');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/article');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(2, 'tr[data-controller="lumine-row-link"]');
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin@test.com',
        array $roles = ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'],
    ): User {
        $user = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createProduct(string $name = 'Test Product', string $price = '9.99', bool $inStock = true): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setPrice($price)
            ->setInStock($inStock);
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
}
