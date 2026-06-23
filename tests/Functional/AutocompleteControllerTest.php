<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Tag;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AutocompleteControllerTest extends WebTestCase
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
        $this->client->request('GET', '/admin/autocomplete/tag/name');
        $this->assertResponseRedirects();
    }

    public function testReturns404ForUnknownResource(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/autocomplete/nonexistent/name');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testReturnsEmptyResults(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/autocomplete/tag/name?q=zzzzz');

        $this->assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->assertSame([], $data['results']);
        $this->assertFalse($data['hasMore']);
    }

    public function testFiltersResultsByQuery(): void
    {
        $this->createTag('PHP');
        $this->createTag('Java');

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/autocomplete/tag/name?q=PHP');

        $this->assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->assertCount(1, $data['results']);
        $this->assertSame('PHP', $data['results'][0]['label']);
    }

    public function testCaseInsensitiveSearch(): void
    {
        $this->createTag('JavaScript');

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/autocomplete/tag/name?q=javascript');

        $this->assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->assertCount(1, $data['results']);
        $this->assertSame('JavaScript', $data['results'][0]['label']);
    }

    public function testReturnsAllWhenQueryEmpty(): void
    {
        $this->createTag('A');
        $this->createTag('B');
        $this->createTag('C');

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/autocomplete/tag/name');

        $this->assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->assertCount(3, $data['results']);
    }

    public function testSingleItemLookupById(): void
    {
        $tag = $this->createTag('PHP');

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', sprintf('/admin/autocomplete/tag/name?id=%d', (int) $tag->getId()));

        $this->assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->assertCount(1, $data['results']);
        $this->assertSame('PHP', $data['results'][0]['label']);
        $this->assertFalse($data['hasMore']);
    }

    public function testHasMorePagination(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->createTag(sprintf('Tag%02d', $i));
        }

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/autocomplete/tag/name');

        $this->assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->assertTrue($data['hasMore']);
        $this->assertCount(10, $data['results']);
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

    private function createTag(string $name): Tag
    {
        $tag = (new Tag())->setName($name);
        $this->em->persist($tag);
        $this->em->flush();
        return $tag;
    }
}
