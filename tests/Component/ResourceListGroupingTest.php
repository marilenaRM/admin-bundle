<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Component;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class ResourceListGroupingTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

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
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE "user", article RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testGroupByValidGroupableFieldRendersGroupHeaders(): void
    {
        $this->createArticle('Draft One', ArticleStatus::Draft);
        $this->createArticle('Published One', ArticleStatus::Published);
        $this->createArticle('Draft Two', ArticleStatus::Draft);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-grouping'],
        )->actingAs($this->createAdminUser('GroupingTest Admin', 'grouping-test-admin@test.com'));

        $component->set('groupBy', 'status');
        $html = $component->render()->toString();

        $this->assertStringContainsString('lumine-group-header', $html);
    }

    public function testGroupByProducesContiguousGroupRows(): void
    {
        $this->createArticle('Published Alpha', ArticleStatus::Published);
        $this->createArticle('Draft Alpha', ArticleStatus::Draft);
        $this->createArticle('Published Beta', ArticleStatus::Published);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-grouping'],
        )->actingAs($this->createAdminUser('GroupingTest Admin', 'grouping-test-admin@test.com'));

        $component->set('groupBy', 'status');
        $html = $component->render()->toString();

        $draftPos = strpos($html, 'draft');
        $publishedPos = strpos($html, 'published');

        // Both groups appear in the output
        $this->assertNotFalse($draftPos);
        $this->assertNotFalse($publishedPos);
        // Groups are contiguous: each group header appears only once (not interleaved)
        $this->assertSame(1, substr_count($html, 'data-lumine-group-key="draft"'));
        $this->assertSame(1, substr_count($html, 'data-lumine-group-key="published"'));
    }

    public function testGroupDirAscOrdersGroupsAscending(): void
    {
        $this->createArticle('Published Article', ArticleStatus::Published);
        $this->createArticle('Draft Article', ArticleStatus::Draft);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-grouping'],
        )->actingAs($this->createAdminUser('GroupingTest Admin', 'grouping-test-admin@test.com'));

        $component->set('groupBy', 'status');
        $component->set('groupDir', 'asc');
        $html = $component->render()->toString();

        $draftKeyPos = strpos($html, 'data-lumine-group-key="draft"');
        $publishedKeyPos = strpos($html, 'data-lumine-group-key="published"');

        $this->assertNotFalse($draftKeyPos);
        $this->assertNotFalse($publishedKeyPos);
        // "draft" < "published" alphabetically, so draft header appears first in asc order
        $this->assertLessThan($publishedKeyPos, $draftKeyPos);
    }

    public function testGroupDirDescReversesGroupOrder(): void
    {
        $this->createArticle('Published Article', ArticleStatus::Published);
        $this->createArticle('Draft Article', ArticleStatus::Draft);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-grouping'],
        )->actingAs($this->createAdminUser('GroupingTest Admin', 'grouping-test-admin@test.com'));

        $component->set('groupBy', 'status');
        $component->set('groupDir', 'desc');
        $html = $component->render()->toString();

        $draftKeyPos = strpos($html, 'data-lumine-group-key="draft"');
        $publishedKeyPos = strpos($html, 'data-lumine-group-key="published"');

        $this->assertNotFalse($draftKeyPos);
        $this->assertNotFalse($publishedKeyPos);
        // In desc order, "published" > "draft", so published header appears first
        $this->assertLessThan($draftKeyPos, $publishedKeyPos);
    }

    public function testInvalidGroupByFallsBackToFlatList(): void
    {
        $this->createArticle('Article One', ArticleStatus::Draft);
        $this->createArticle('Article Two', ArticleStatus::Published);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-grouping'],
        )->actingAs($this->createAdminUser('GroupingTest Admin', 'grouping-test-admin@test.com'));

        $component->set('groupBy', 'nonExistentField');
        $html = $component->render()->toString();

        // No group headers should appear in a flat list
        $this->assertStringNotContainsString('lumine-group-header', $html);
        // But data is still visible
        $this->assertStringContainsString('Article One', $html);
        $this->assertStringContainsString('Article Two', $html);
    }

    public function testGroupByAndGroupDirAreWritable(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'article-grouping'],
        )->actingAs($this->createAdminUser('GroupingTest Admin', 'grouping-test-admin@test.com'));

        $component->set('groupBy', 'status');
        $component->set('groupDir', 'desc');

        // If these are not writable LiveProps, an exception is thrown; so just rendering proves they work
        $html = $component->render()->toString();
        $this->assertIsString($html);
    }

    private function createArticle(string $title, ArticleStatus $status): Article
    {
        $article = (new Article())->setTitle($title)->setStatus($status);
        $this->em->persist($article);
        $this->em->flush();

        return $article;
    }

    private function createAdminUser(string $name, string $email): User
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
}
