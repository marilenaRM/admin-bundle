<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for the BKL-241 "Demonstrated features" page showcase.
 *
 * The showcase flag (lumine_admin.showcase_features) is enabled in when@test,
 * so the callout renders for a resource exposing getShowcasedFeatures() and is
 * absent for one that returns the default empty list.
 */
final class PageShowcaseTest extends WebTestCase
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

    public function testShowcaseCalloutRenderedForResourceWithFeatures(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/showcase-product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-showcase]');
        $this->assertSelectorTextContains('[data-lumine-showcase]', 'Demonstrated features');
        $this->assertSelectorTextContains('[data-lumine-showcase]', 'Text field');
        $this->assertSelectorTextContains('[data-lumine-showcase]', 'Searchable column');
        // The descriptor carrying a doc URL becomes a link.
        $this->assertSelectorExists('[data-lumine-showcase] a[href="https://example.test/docs/fields/text"]');
    }

    public function testShowcaseCalloutAbsentForResourceWithoutFeatures(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/product-summary');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[data-lumine-showcase]');
    }

    private function loginAdmin(): void
    {
        $user = (new User())
            ->setName('Showcase Admin')
            ->setEmail('showcase-admin@test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        $this->client->loginUser($user);
    }
}
