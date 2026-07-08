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

/**
 * Functional coverage for BKL-254: CodeEditorField and ArrayField on
 * ArticleResource, AvatarField on UserResource.
 */
final class RichFieldsFunctionalTest extends WebTestCase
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

    // --- CodeEditorField ---

    public function testArticleFormRendersCodeEditorController(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/article/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-code-editor"]');
        $this->assertSelectorExists('[data-controller="lumine-code-editor"][data-lumine-code-editor-language-value="javascript"]');
    }

    public function testArticleFormPersistsCodeSnippet(): void
    {
        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/article/new');

        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Create')->form([
            'form[title]' => 'Article With Snippet',
        ]);
        $form['form[codeSnippet]'] = 'console.log("hello");';

        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $article = $this->em->getRepository(Article::class)->findOneBy(['title' => 'Article With Snippet']);

        $this->assertNotNull($article);
        $this->assertSame('console.log("hello");', $article->getCodeSnippet());
    }

    public function testArticleEditFormPrefillsCodeSnippet(): void
    {
        // codeSnippet is hideOnIndex() (like most ArticleResource fields —
        // the index only shows title/status/priority/viewCount/coverImage),
        // so its rendering is exercised on the edit form, not the list page.
        $article = $this->createArticle('Article With Snippet Excerpt');
        $article->setCodeSnippet('const x = 1;');
        $this->em->flush();

        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/article/' . $article->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-code-editor"] textarea[name="form[codeSnippet]"]');
        self::assertSame('const x = 1;', $crawler->filter('textarea[name="form[codeSnippet]"]')->text());
    }

    // --- ArrayField ---

    public function testArticleFormRendersRepeaterControllerForRelatedTopics(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/article/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-repeater"][data-prototype*="form_relatedTopics"]');
    }

    public function testArticleFormPersistsRelatedTopics(): void
    {
        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/article/new');

        $this->assertResponseIsSuccessful();

        // relatedTopics starts with zero rows (rows are added client-side by
        // the lumine-repeater controller); inject the array field into the
        // raw PHP values rather than through the Crawler form, which only
        // allows filling inputs already present in the rendered DOM.
        $form = $crawler->selectButton('Create')->form([
            'form[title]' => 'Article With Topics',
        ]);
        $values = $form->getPhpValues();
        $values['form']['relatedTopics'] = ['innovation'];

        $this->client->request('POST', '/admin/article/new', $values);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $article = $this->em->getRepository(Article::class)->findOneBy(['title' => 'Article With Topics']);

        $this->assertNotNull($article);
        $this->assertSame(['innovation'], $article->getRelatedTopics());
    }

    public function testArticleEditFormPrefillsRelatedTopicsRows(): void
    {
        // relatedTopics is hideOnIndex() too; the repeater's server-rendered
        // rows (one per existing array entry) are exercised on the edit form.
        $article = $this->createArticle('Article With Topics Badges');
        $article->setRelatedTopics(['produits', 'connectique']);
        $this->em->flush();

        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/article/' . $article->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-repeater"] input[name="form[relatedTopics][0]"]');
        $this->assertSelectorExists('[data-controller="lumine-repeater"] input[name="form[relatedTopics][1]"]');
        self::assertSame('produits', $crawler->filter('input[name="form[relatedTopics][0]"]')->attr('value'));
        self::assertSame('connectique', $crawler->filter('input[name="form[relatedTopics][1]"]')->attr('value'));
    }

    // --- AvatarField ---

    public function testUserListRendersInitialsFallbackWhenNoAvatar(): void
    {
        $alice = $this->createUser('Alice Dupont', 'alice-avatar@test.com');

        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/user');

        $this->assertResponseIsSuccessful();
        $row = $crawler->filter('tr#row-' . $alice->getId());
        self::assertCount(1, $row, 'Expected exactly one row for Alice Dupont.');
        self::assertStringContainsString('AD', $row->filter('span[aria-hidden="true"].rounded-full')->text());
    }

    public function testUserShowRendersInitialsFallbackWhenNoAvatar(): void
    {
        $user = $this->createUser('Bob Martin', 'bob-avatar@test.com');

        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/user/' . $user->getId());

        $this->assertResponseIsSuccessful();
        // Scoped to <main>: the sidebar also has an (unrelated, normally
        // hidden) notification-count badge matching span[aria-hidden="true"].rounded-full.
        $main = $crawler->filter('main');
        self::assertStringContainsString('BM', $main->filter('span[aria-hidden="true"].rounded-full')->text());
    }

    public function testUserFormDoesNotRenderAvatarUploadWidget(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/user/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('input[name="form[avatar]"]');
    }

    private function loginAdmin(): void
    {
        $this->client->loginUser($this->createUser('Rich Fields Admin', 'rich-fields-admin@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']));
    }

    /** @param string[] $roles */
    private function createUser(string $name, string $email, array $roles = ['ROLE_USER']): User
    {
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
        $article = (new Article())
            ->setTitle($title)
            ->setStatus(ArticleStatus::Draft);
        $this->em->persist($article);
        $this->em->flush();

        return $article;
    }
}
