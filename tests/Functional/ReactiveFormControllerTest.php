<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Quote;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ReactiveFormControllerTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE "user", product, category, tag, article, media, setting, "order", order_item, note, quote, admin_test_code_named_record RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testComputeEndpointReturnsJsonForComputedFields(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $this->client->request(
            'POST',
            '/admin/reactive/compute',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            ],
            json_encode([
                'resourceSlug' => 'quote',
                'formValues' => [
                    'billingType' => 'hourly',
                    'dailyRate' => '250',
                    'daysRequested' => '5',
                    'taxRate' => '20',
                ],
            ])
        );

        self::assertResponseStatusCodeSame(200);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertEqualsWithDelta(1250.0, $data['results']['amount'], 0.001);
        self::assertEqualsWithDelta(1500.0, $data['results']['totalAmount'], 0.001);
    }

    public function testComputeEndpointRequiresAuthentication(): void
    {
        // Use a fresh client without logging in to verify authentication is required.
        // We restart the kernel to avoid the "booting twice" constraint.
        static::ensureKernelShutdown();
        $client = static::createClient();
        $client->request('POST', '/admin/reactive/compute');
        self::assertResponseRedirects();
        static::ensureKernelShutdown();
    }

    public function testNewFormRendersReactiveDataAttributes(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/quote/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller~="lumine-reactive-form"]');
        self::assertSelectorExists('[data-reactive-visible-when]');
    }

    public function testEditFormRendersReactiveDataAttributes(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $quote = new Quote();
        $quote->setBillingType('hourly');
        $quote->setDailyRate(250.0);
        $quote->setDaysRequested(5);
        $quote->setTaxRate(20.0);
        $this->em->persist($quote);
        $this->em->flush();

        $this->client->request('GET', '/admin/quote/' . $quote->getId() . '/edit');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller~="lumine-reactive-form"]');
        self::assertSelectorExists('[data-reactive-visible-when]');

        $this->em->remove($quote);
        $this->em->flush();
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
}
