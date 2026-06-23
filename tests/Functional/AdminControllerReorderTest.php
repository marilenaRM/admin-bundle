<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Tag;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminControllerReorderTest extends WebTestCase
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

    public function testReorderSucceeds(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $tag1 = (new Tag())->setName('Tag 1')->setPosition(1);
        $tag2 = (new Tag())->setName('Tag 2')->setPosition(2);
        $tag3 = (new Tag())->setName('Tag 3')->setPosition(3);
        $this->em->persist($tag1);
        $this->em->persist($tag2);
        $this->em->persist($tag3);
        $this->em->flush();

        $id1 = $tag1->getId();
        $id2 = $tag2->getId();
        $id3 = $tag3->getId();

        // Establish session via GET request, then inject CSRF token
        $this->client->request('GET', '/admin/tag');
        $csrfToken = 'test_reorder_csrf_token';
        $session = $this->client->getRequest()->getSession();
        $session->set('_csrf/reorder.tag', $csrfToken);
        $session->save();

        $this->client->request(
            'POST',
            '/admin/tag/reorder',
            [],
            [],
            ['HTTP_X-CSRF-Token' => $csrfToken, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['ids' => [$id3, $id1, $id2]])
        );
        $this->assertResponseStatusCodeSame(200);

        $this->em->clear();
        $reloadedTag1 = $this->em->getRepository(Tag::class)->find($id1);
        $reloadedTag2 = $this->em->getRepository(Tag::class)->find($id2);
        $reloadedTag3 = $this->em->getRepository(Tag::class)->find($id3);

        $this->assertSame(2, $reloadedTag1->getPosition());
        $this->assertSame(3, $reloadedTag2->getPosition());
        $this->assertSame(1, $reloadedTag3->getPosition());
    }

    public function testReorderRequiresAuthentication(): void
    {
        $this->client->request(
            'POST',
            '/admin/tag/reorder',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['ids' => [1, 2, 3]])
        );
        $this->assertResponseRedirects();
    }

    public function testReorderReturns422ForInvalidCsrf(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $tag = (new Tag())->setName('CSRF Tag')->setPosition(1);
        $this->em->persist($tag);
        $this->em->flush();

        $this->client->request(
            'POST',
            '/admin/tag/reorder',
            [],
            [],
            ['HTTP_X-CSRF-Token' => 'invalid_token_xyz', 'CONTENT_TYPE' => 'application/json'],
            json_encode(['ids' => [$tag->getId()]])
        );
        $this->assertResponseStatusCodeSame(422);
    }

    public function testReorderReturns404ForUnknownResource(): void
    {
        $this->client->loginUser($this->createAdminUser());

        // Establish session, then inject CSRF token
        $this->client->request('GET', '/admin/tag');
        $csrfToken = 'test_404_csrf_token';
        $session = $this->client->getRequest()->getSession();
        $session->set('_csrf/reorder.nonexistent_resource_xyz_abc', $csrfToken);
        $session->save();

        $this->client->request(
            'POST',
            '/admin/nonexistent_resource_xyz_abc/reorder',
            [],
            [],
            ['HTTP_X-CSRF-Token' => $csrfToken, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['ids' => [1]])
        );
        $this->assertResponseStatusCodeSame(404);
    }
}
