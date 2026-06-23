<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ActionGroupTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE "user", article RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testActionGroupDropdownIsRendered(): void
    {
        $this->createArticle('Dropdown Article');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article');

        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $crawler->filter('[data-controller="lumine-dropdown"]')->count());
    }

    public function testTriggerHasAriaAttributes(): void
    {
        $this->createArticle('Aria Article');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article');

        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(
            0,
            $crawler->filter('button[data-lumine-dropdown-target="trigger"][aria-haspopup="menu"][aria-expanded="false"]')->count()
        );
    }

    public function testMenuHasRoleMenu(): void
    {
        $this->createArticle('Menu Article');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article');

        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $crawler->filter('ul[role="menu"]')->count());
        $this->assertGreaterThan(0, $crawler->filter('[role="menuitem"]')->count());

        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Duplicate', $content);
        $this->assertStringContainsString('Preview', $content);
    }

    public function testMenuIsHiddenByDefault(): void
    {
        $this->createArticle('Hidden Menu Article');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article');

        $this->assertResponseIsSuccessful();
        $this->assertNotNull($crawler->filter('ul[role="menu"][hidden]')->first()->getNode(0));
    }

    public function testGroupedItemsHonorRecordConditions(): void
    {
        $article = $this->createArticle('Archived grouped actions');
        $article->setStatus(ArticleStatus::Archived);
        $this->em->flush();
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/article');

        $this->assertResponseIsSuccessful();
        $this->assertSame('Duplicate', trim($crawler->filter('button[role="menuitem"][disabled]')->text()));
        $this->assertStringNotContainsString('Preview', (string) $this->client->getResponse()->getContent());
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

    private function createArticle(string $title): Article
    {
        $article = (new Article())->setTitle($title);
        $this->em->persist($article);
        $this->em->flush();
        return $article;
    }
}
