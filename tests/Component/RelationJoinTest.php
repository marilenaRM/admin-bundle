<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Component;

use App\Entity\Order;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class RelationJoinTest extends KernelTestCase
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
        $conn->executeStatement('TRUNCATE TABLE "order", "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testSortByRelationFieldAsc(): void
    {
        $admin = $this->createAdminUser();
        $alice = $this->createUser('Alice Martin', 'alice-rj@test.com');
        $zara = $this->createUser('Zara Dupont', 'zara-rj@test.com');
        $this->createOrder($alice);
        $this->createOrder($zara);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'order'],
        )->actingAs($admin);

        $component->set('sort', 'customer.name');
        $component->set('dir', 'ASC');
        $html = $component->render()->toString();

        $this->assertStringContainsString('Alice Martin', $html);
        $this->assertStringContainsString('Zara Dupont', $html);
        $this->assertLessThan(strpos($html, 'Zara Dupont'), strpos($html, 'Alice Martin'));
    }

    public function testSortByRelationFieldDesc(): void
    {
        $admin = $this->createAdminUser();
        $alice = $this->createUser('Alice Martin', 'alice-rj2@test.com');
        $zara = $this->createUser('Zara Dupont', 'zara-rj2@test.com');
        $this->createOrder($alice);
        $this->createOrder($zara);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'order'],
        )->actingAs($admin);

        $component->set('sort', 'customer.name');
        $component->set('dir', 'DESC');
        $html = $component->render()->toString();

        $this->assertStringContainsString('Alice Martin', $html);
        $this->assertStringContainsString('Zara Dupont', $html);
        $this->assertLessThan(strpos($html, 'Alice Martin'), strpos($html, 'Zara Dupont'));
    }

    public function testFilterByRelationTextField(): void
    {
        $admin = $this->createAdminUser();
        $alice = $this->createUser('Alice Martin', 'alice-rj3@test.com');
        $bob = $this->createUser('Bob Dupont', 'bob-rj3@test.com');
        $this->createOrder($alice);
        $this->createOrder($bob);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'order'],
        )->actingAs($admin);

        $component->set('filters', ['customerName' => 'Alice']);
        $html = $component->render()->toString();

        $this->assertStringContainsString('Alice Martin', $html);
        $this->assertStringNotContainsString('Bob Dupont', $html);
    }

    public function testUnknownRelationSortFallsBackGracefully(): void
    {
        $admin = $this->createAdminUser();
        $user = $this->createUser('Test User', 'test-rj4@test.com');
        $this->createOrder($user);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'order'],
        )->actingAs($admin);

        $component->set('sort', 'unknown.field');
        $html = $component->render()->toString();

        $this->assertStringNotContainsString('[Semantical Error]', $html);
    }

    public function testSameRelationUsedByBothSortAndFilterProducesOneJoin(): void
    {
        $admin = $this->createAdminUser();
        $alice = $this->createUser('Alice Martin', 'alice-rj5@test.com');
        $bob = $this->createUser('Bob Dupont', 'bob-rj5@test.com');
        $this->createOrder($alice);
        $this->createOrder($bob);

        $component = $this->createLiveComponent(
            name: 'Admin:ResourceList',
            data: ['resourceSlug' => 'order'],
        )->actingAs($admin);

        $component->set('sort', 'customer.name');
        $component->set('dir', 'ASC');
        $component->set('filters', ['customerName' => 'Alice']);
        $html = $component->render()->toString();

        $this->assertStringContainsString('Alice Martin', $html);
        $this->assertStringNotContainsString('Bob Dupont', $html);
        $this->assertStringNotContainsString('[Semantical Error]', $html);
    }

    private function createAdminUser(): User
    {
        $user = (new User())
            ->setName('Admin')
            ->setEmail('rel-join-admin@test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createUser(string $name, string $email): User
    {
        $user = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRoles(['ROLE_USER'])
            ->setPassword('password');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createOrder(User $customer): Order
    {
        $order = (new Order())->setCustomer($customer);
        $this->em->persist($order);
        $this->em->flush();

        return $order;
    }
}
