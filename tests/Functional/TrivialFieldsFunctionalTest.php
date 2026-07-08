<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-252 — UrlField, TelephoneField, PercentField,
 * HiddenField and IdField as wired on UserResource / ProductResource.
 */
final class TrivialFieldsFunctionalTest extends WebTestCase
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

    // --- UserResource: UrlField / TelephoneField (show page) ---

    public function testShowPageRendersClickableWebsiteLink(): void
    {
        $user = $this->createUser(website: 'https://example.com');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/user/{$user->getId()}");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href="https://example.com"][target="_blank"][rel="noopener noreferrer"]');
    }

    public function testShowPageRendersClickableTelLink(): void
    {
        $user = $this->createUser(phone: '0123456789');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/user/{$user->getId()}");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href="tel:0123456789"]');
    }

    public function testShowPageRendersPlaceholderForNullWebsite(): void
    {
        $user = $this->createUser(website: null);
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/user/{$user->getId()}");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('a[href^="tel:"]');
    }

    // --- UserResource: IdField ---

    public function testListPageShowsIdColumn(): void
    {
        $this->createUser();
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/user');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('thead th', 'ID');
    }

    public function testNewFormDoesNotExposeIdField(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/user/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[name="form[id]"]');
    }

    // --- UserResource: HiddenField ---

    public function testListPageDoesNotShowReferralSourceColumn(): void
    {
        $this->createUser();
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/user');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextNotContains('thead', 'referralSource');
    }

    public function testNewFormRendersReferralSourceAsHiddenInput(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/user/new');

        $this->assertResponseIsSuccessful();
        $input = $crawler->filter('input[name="form[referralSource]"]');
        $this->assertCount(1, $input);
        $this->assertSame('hidden', $input->attr('type'));
    }

    // --- ProductResource: PercentField ---

    public function testShowPageRendersDiscountPercentSuffix(): void
    {
        $product = $this->createProduct();
        $product->applyDiscount(20);
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product/{$product->getId()}");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', '20%');
    }

    public function testDiscountPercentFieldIsAbsentFromForm(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[name="form[discountPercent]"]');
    }

    // --- Helpers ---

    private function createAdminUser(string $email = 'admin@trivial-fields-test.com'): User
    {
        $user = (new User())
            ->setName('Admin')
            ->setEmail($email)
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createUser(?string $website = null, ?string $phone = null): User
    {
        static $counter = 0;
        ++$counter;

        $user = (new User())
            ->setName('Demo User ' . $counter)
            ->setEmail(sprintf('demo-user-%d@trivial-fields-test.com', $counter))
            ->setRoles(['ROLE_USER'])
            ->setPassword('password')
            ->setWebsite($website)
            ->setPhone($phone);
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createProduct(string $name = 'Test Product', string $price = '99.99'): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setPrice($price);
        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }
}
