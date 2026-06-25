<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use App\Entity\Comment;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Verifies that the show page renders correctly when InfolistRenderer is in use.
 */
final class InfolistRendererFunctionalTest extends WebTestCase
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
        string $email = 'admin@infolist-test.com',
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

    public function testArticleShowRendersInfolistWithTextBadgeAndIcon(): void
    {
        $article = $this->createArticle('Renderer coverage');
        $article
            ->setStatus(ArticleStatus::Published)
            ->setFeatured(true)
            ->setKeywords(['symfony', 'ux'])
            ->setTakeaways(['Point one', 'Point two'])
            ->setCoverImage('cover.png')
            ->setContent('<p>Hello <strong>world</strong></p>');
        $article->addComment((new Comment())->setAuthor('Tester')->setContent('Looks good'));
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/article/{$article->getId()}");

        $this->assertResponseIsSuccessful();

        // Section header is rendered
        $this->assertSelectorTextContains('body', 'Article overview');

        // TextEntry — title
        $this->assertSelectorTextContains('body', 'Renderer coverage');

        // BadgeEntry — status
        $this->assertSelectorTextContains('body', 'published');

        // IconEntry — featured (star icon rendered)
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('data-icon="star"', $content);

        // ImageEntry — cover
        $this->assertSelectorExists('img[src="/uploads/images/cover.png"]');

        // RichTextEntry — content (sanitized, XSS script stripped)
        $this->assertSelectorTextContains('body', 'Hello');
        $this->assertStringNotContainsString('<script>alert(1)</script>', $content);

        // KeyValueEntry — keywords
        $this->assertSelectorTextContains('body', 'symfony');

        // RepeatableEntry — takeaways
        $this->assertSelectorTextContains('body', 'Point one');
        $this->assertSelectorTextContains('body', 'Point two');

        // TableEntry — comments
        $this->assertSelectorTextContains('body', 'Tester');
        $this->assertSelectorTextContains('body', 'Looks good');
    }

    public function testArticleShowWithNoOptionalDataUsesPlaceholders(): void
    {
        $article = $this->createArticle('Minimal article');
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/article/{$article->getId()}");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'No cover image');
        $this->assertSelectorTextContains('body', 'No content');
    }

}
