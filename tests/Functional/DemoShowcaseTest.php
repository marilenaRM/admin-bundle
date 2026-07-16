<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional coverage for BKL-242: the demo resources declare their showcased
 * features, so the "Demonstrated features" callout (BKL-241) is populated on
 * their list pages. showcase_features is enabled in when@test.
 */
final class DemoShowcaseTest extends WebTestCase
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
        $this->em->getConnection()->executeStatement('TRUNCATE TABLE "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function resourceProvider(): iterable
    {
        // slug => a feature label expected in the showcase callout
        yield 'product (rich)' => ['product', 'Varied field types'];
        yield 'order (rich)' => ['order', 'Multi-step wizard'];
        yield 'article (rich)' => ['article', 'Rich text editor'];
        yield 'user' => ['user', 'Stacked column'];
        yield 'employee' => ['employee', 'Column summaries'];
        yield 'leave-request' => ['leave-request', 'Color-coded enum badges'];
        yield 'media' => ['media', 'Media library'];
        yield 'quote' => ['quote', 'Reactive form fields'];
        yield 'setting' => ['setting', 'Color picker field'];
        yield 'tag' => ['tag', 'Drag-and-drop reordering'];
        yield 'department' => ['department', 'Filters'];
        yield 'weatherforecast' => ['weatherforecast', 'Live API data provider (non-Doctrine)'];
        yield 'category (simple)' => ['category', 'One-to-many relation field'];
    }

    /**
     * @dataProvider resourceProvider
     */
    public function testListPageRendersPopulatedShowcase(string $slug, string $expectedLabel): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/' . $slug);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-showcase]');
        $this->assertSelectorTextContains('[data-lumine-showcase]', 'Demonstrated features');
        $this->assertSelectorTextContains('[data-lumine-showcase]', $expectedLabel);
    }

    public function testResourceWithoutFeaturesHasNoShowcase(): void
    {
        // CommentResource does not override getShowcasedFeatures().
        $this->loginAdmin();
        $this->client->request('GET', '/admin/comment');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[data-lumine-showcase]');
    }

    private function loginAdmin(): void
    {
        $user = (new User())
            ->setName('Showcase Admin')
            ->setEmail('demo-showcase-admin@test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        $this->client->loginUser($user);
    }
}
