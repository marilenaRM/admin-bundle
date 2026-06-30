<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use App\Repository\ArticleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Verifies that ArticleRepository::countByMonth() returns data for articles
 * published within the last 12 months (BKL-234).
 */
final class ArticleCountByMonthTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private ArticleRepository $repo;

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
        static::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->repo = $this->em->getRepository(Article::class);

        $this->em->getConnection()->executeStatement(
            'TRUNCATE TABLE article RESTART IDENTITY CASCADE'
        );
        $this->em->clear();
    }

    public function testCountByMonthReturnsAtLeastThreeEntries(): void
    {
        // Create published articles spread over at least 3 distinct months
        // within the last 12 months (relative to today: 2026-06-30).
        $dates = [
            '2025-08-10',
            '2025-10-05',
            '2025-12-20',
            '2026-01-15',
            '2026-03-08',
            '2026-05-22',
        ];

        foreach ($dates as $date) {
            $article = new Article();
            $article->setTitle('Article ' . $date);
            $article->setSlug('article-' . str_replace('-', '', $date));
            $article->setContent(null);
            $article->setStatus(ArticleStatus::Published);
            $article->setPriority('medium');
            $article->setFeatured(false);
            $article->setViewCount(0);
            $article->setPublishedAt(new \DateTimeImmutable($date));
            $article->setKeywords([]);
            $article->setTakeaways([]);
            $article->setDistributionChannels([]);
            $this->em->persist($article);
        }

        $this->em->flush();
        $this->em->clear();

        $counts = $this->repo->countByMonth(12);

        self::assertGreaterThanOrEqual(
            3,
            \count($counts),
            sprintf(
                'countByMonth(12) should return at least 3 monthly entries, got %d: %s',
                \count($counts),
                implode(', ', array_keys($counts))
            )
        );
    }
}
