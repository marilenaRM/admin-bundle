<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Tag;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class InlineCreateControllerTest extends WebTestCase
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

    public function testRedirectsWhenUnauthenticated(): void
    {
        $this->client->request('GET', '/admin/inline-create/tag');
        $this->assertResponseRedirects();
    }

    public function testReturns404ForUnknownResource(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/inline-create/nonexistent-slug-xyz-abc');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testFormRendersForAuthorizedUser(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/inline-create/tag');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString(
            'inline-create-frame',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testSubmitCreatesEntityAndReturns201(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/inline-create/tag');

        $this->assertResponseIsSuccessful();

        $form = $crawler->filter('form')->form();
        $form['form[name]'] = 'InlineTagCreated';
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(201);

        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->assertNotNull($data['id']);
        $this->assertIsString($data['label']);
        $this->assertNotEmpty($data['label']);

        $this->em->clear();
        $tag = $this->em->getRepository(Tag::class)->findOneBy(['name' => 'InlineTagCreated']);
        $this->assertNotNull($tag);
    }

    public function testSubmitInvalidFormReturns422(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/inline-create/tag');

        $this->assertResponseIsSuccessful();

        $form = $crawler->filter('form')->form();
        $form['form[name]'] = '';
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(422);
    }

    public function testReturns403WhenCanCreateIsFalse(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/inline-create/no-create-tag');
        $this->assertResponseStatusCodeSame(403);
    }

    // --- Helpers ---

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
