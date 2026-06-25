<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Verifies that the lumine-table-columns Stimulus controller is correctly wired
 * on the resource list page when toggleable fields are declared — including fields
 * nested inside a Section.
 *
 * Regression test for BKL-188: the "Columns" button was unresponsive because
 * the controller root element was morphed away by LiveComponent during re-renders.
 */
final class ToggleableColumnsFunctionalTest extends WebTestCase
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

    /**
     * The LiveComponent root element must carry data-controller="lumine-table-columns"
     * so the controller survives morphdom re-renders. Previously this was on a nested
     * wrapper div which could be replaced during re-render, breaking the button.
     */
    public function testToggleableListRendersControllerOnRootElement(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/toggleable-product');

        $this->assertResponseIsSuccessful();
        // The controller must be on the LiveComponent root element (carries [data-controller~="live"])
        $this->assertSelectorExists('[data-controller~="live"][data-controller~="lumine-table-columns"]');
    }

    /**
     * Toggleable fields — whether at top level or nested in a Section — must produce
     * <th> elements with data-lumine-table-columns-target="column".
     * A product row must exist so that the table header is rendered.
     */
    public function testToggleableFieldsRenderColumnTargets(): void
    {
        $this->createProduct();
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/toggleable-product');

        $this->assertResponseIsSuccessful();

        // price — top-level toggleable field
        $this->assertSelectorExists('th[data-lumine-table-columns-target="column"][data-column-name="price"]');

        // inStock — toggleable field nested inside a Section
        $this->assertSelectorExists('th[data-lumine-table-columns-target="column"][data-column-name="inStock"]');

        // createdAt — top-level toggleable field
        $this->assertSelectorExists('th[data-lumine-table-columns-target="column"][data-column-name="createdAt"]');
    }

    /**
     * Non-toggleable fields must not carry the column target attribute.
     */
    public function testNonToggleableFieldDoesNotRenderColumnTarget(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/toggleable-product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('th[data-column-name="name"]');
    }

    /**
     * Resources without toggleable fields must not render the Columns controller at all.
     */
    public function testResourceWithoutToggleableFieldsHasNoController(): void
    {
        $this->client->loginUser($this->createAdminUser());
        // Use the user resource fixture which has no toggleable fields (slug = 'user')
        $this->client->request('GET', '/admin/user');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[data-controller~="lumine-table-columns"]');
    }

    private function createAdminUser(string $name = 'Admin', string $email = 'admin@toggleable-test.com'): User
    {
        $user = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createProduct(): void
    {
        $product = (new \Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity\Product())
            ->setName('Test product');
        $this->em->persist($product);
        $this->em->flush();
    }
}
