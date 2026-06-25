<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Component;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class ResourceListMercureTest extends KernelTestCase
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
        $conn->executeStatement('TRUNCATE TABLE "user", product, article RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    private function createAdminUser(): User
    {
        $user = (new User())
            ->setName('Admin')
            ->setEmail('mercure-admin@test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function testDataPollPresentWhenResourceHasPollInterval(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'order'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        self::assertStringContainsString('data-poll', $html);
        self::assertStringNotContainsString('data-mercure-topics', $html);
    }

    public function testNeitherAttributeWhenNoRefreshStrategy(): void
    {
        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'product'],
        )->actingAs($this->createAdminUser());

        $html = $component->render()->toString();

        self::assertStringNotContainsString('data-poll', $html);
        self::assertStringNotContainsString('data-mercure-topics', $html);
    }

    public function testDataMercureTopicsPresentWhenConfigured(): void
    {
        // This test requires both symfony/mercure-bundle installed AND a demo resource
        // configured with $this->mercure('some/topic'). OrderResource currently uses poll()
        // (kept until mercure-bundle is installed in the demo — BKL-182).
        // When the dependency is added, create a fixture AbstractResource calling mercure()
        // and assert assertStringContainsString('data-mercure-topics', $html).
        self::markTestSkipped('Needs a fixture resource with mercure() configured — install symfony/mercure-bundle first.');
    }
}
