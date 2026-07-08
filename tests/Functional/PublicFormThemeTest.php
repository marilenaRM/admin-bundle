<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Tag;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Functional tests for BKL-256 — the public admin form theme
 * (@LumineAdmin/form_theme.html.twig) applied to a plain FormType that is
 * not tied to any resource, plus non-regression on resource CRUD forms.
 */
final class PublicFormThemeTest extends WebTestCase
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
        $this->em->getConnection()->executeStatement('TRUNCATE TABLE "user", tag RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    // --- Demo page rendering ---

    public function testContactFormPageRendersSuccessfully(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/contact-form');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#lumine-sidebar');
        $this->assertSelectorTextContains('h1', 'Contact form');
    }

    public function testContactFormPageRequiresAuthentication(): void
    {
        $this->client->request('GET', '/admin/contact-form');

        $this->assertResponseRedirects();
    }

    // --- Tailwind classes applied by the public form theme ---

    public function testTextInputHasAdminInputClasses(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/contact-form');

        $this->assertResponseIsSuccessful();
        $class = $this->classOf($crawler, 'input[type="text"]');
        self::assertStringContainsString('rounded-lg', $class);
        self::assertStringContainsString('border-gray-200', $class);
        self::assertStringContainsString('dark:bg-gray-900', $class);
        self::assertStringContainsString('focus:ring-primary-500', $class);
    }

    public function testEmailInputHasAdminInputClasses(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/contact-form');

        $this->assertResponseIsSuccessful();
        $class = $this->classOf($crawler, 'input[type="email"]');
        self::assertStringContainsString('rounded-lg', $class);
        self::assertStringContainsString('dark:border-gray-600', $class);
    }

    public function testTextareaHasAdminInputClasses(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/contact-form');

        $this->assertResponseIsSuccessful();
        $class = $this->classOf($crawler, 'textarea');
        self::assertStringContainsString('rounded-lg', $class);
        self::assertStringContainsString('focus:border-primary-500', $class);
    }

    public function testChoiceWidgetHasAdminSelectClasses(): void
    {
        $this->client->loginUser($this->createAdminUser());

        // The admin layout also renders a locale-switcher <select> in the
        // header, so target the form's own select by id rather than a bare
        // "select" selector.
        $crawler = $this->client->request('GET', '/admin/contact-form');

        $this->assertResponseIsSuccessful();
        $class = $this->classOf($crawler, 'select#contact_request_subject');
        self::assertStringContainsString('rounded-lg', $class);
        self::assertStringContainsString('dark:bg-gray-900', $class);
    }

    public function testCheckboxHasAdminCheckboxClasses(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/contact-form');

        $this->assertResponseIsSuccessful();
        $class = $this->classOf($crawler, 'input[type="checkbox"]');
        self::assertStringContainsString('text-primary-600', $class);
        self::assertStringContainsString('rounded', $class);
    }

    public function testLabelsHaveAdminLabelClasses(): void
    {
        $this->client->loginUser($this->createAdminUser());

        // The admin layout also renders a sr-only <label> for the locale
        // switcher, so target the form's own "name" field label by id.
        $crawler = $this->client->request('GET', '/admin/contact-form');

        $this->assertResponseIsSuccessful();
        $class = $this->classOf($crawler, 'label[for="contact_request_name"]');
        self::assertStringContainsString('text-sm', $class);
        self::assertStringContainsString('font-medium', $class);
        self::assertStringContainsString('dark:text-gray-300', $class);
    }

    public function testSubmitButtonHasAdminPrimaryButtonClasses(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/contact-form');

        $this->assertResponseIsSuccessful();
        $class = $this->classOf($crawler, 'button[type="submit"]');
        self::assertStringContainsString('bg-primary-600', $class);
        self::assertStringContainsString('rounded-lg', $class);
    }

    // --- Error rendering ---

    public function testInvalidSubmissionRerendersFormWithStyledErrors(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/contact-form');
        $form = $crawler->selectButton('Send')->form();
        // Leave required fields blank to trigger NotBlank violations.
        $form['contact_request[name]'] = '';
        $form['contact_request[email]'] = '';
        $form['contact_request[message]'] = '';

        $crawler = $this->client->submit($form);

        // Symfony renders an invalid form submission as 422 Unprocessable
        // Content rather than 200 — the form is still re-rendered in place.
        $this->assertResponseStatusCodeSame(422);
        $errorList = $crawler->filter('ul.text-red-600');
        self::assertGreaterThan(0, $errorList->count(), 'Expected at least one styled error list (ul.text-red-600) after an invalid submission.');
    }

    public function testValidSubmissionRedirectsWithSuccessFlash(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/contact-form');
        $form = $crawler->selectButton('Send')->form();
        $form['contact_request[name]'] = 'Ada Lovelace';
        $form['contact_request[email]'] = 'ada@example.com';
        $form['contact_request[subject]'] = 'general';
        $form['contact_request[message]'] = 'Hello from a functional test.';

        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/contact-form');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Your message has been sent.');
    }

    public function testSubmitRouteDeniedForUnprivilegedUser(): void
    {
        $this->client->loginUser($this->createUser(['ROLE_USER']));

        $this->client->request('POST', '/admin/contact-form', [
            'contact_request' => ['name' => 'X', 'email' => 'x@example.com', 'subject' => 'general', 'message' => 'x'],
        ]);

        $this->assertResponseStatusCodeSame(403);
    }

    // --- Non-regression: resource forms keep their existing styling ---

    public function testResourceNewFormStillRendersWithHistoricalInputClasses(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/tag/new');

        $this->assertResponseIsSuccessful();
        // Classes historically applied inline by templates/components/_section.html.twig,
        // independent from the new public form theme.
        $class = $this->classOf($crawler, 'input[type="text"]');
        self::assertStringContainsString('rounded-lg', $class);
        self::assertStringContainsString('border-gray-200', $class);
        self::assertStringContainsString('dark:bg-gray-900', $class);
    }

    public function testResourceEditFormStillRendersWithHistoricalInputClasses(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $tag = $this->createTag('Featured');

        $crawler = $this->client->request('GET', '/admin/tag/' . $tag->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $class = $this->classOf($crawler, 'input[type="text"]');
        self::assertStringContainsString('rounded-lg', $class);
        self::assertStringContainsString('border-gray-200', $class);
    }

    // --- Helpers ---

    private function classOf(Crawler $crawler, string $selector): string
    {
        $matches = $crawler->filter($selector);
        self::assertSame(1, $matches->count(), sprintf('Expected selector "%s" to match exactly one element, got %d.', $selector, $matches->count()));

        return (string) $matches->attr('class');
    }

    private function createAdminUser(): User
    {
        return $this->createUser(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
    }

    private function createUser(array $roles): User
    {
        $user = (new User())
            ->setName('Test User')
            ->setEmail('user-' . uniqid() . '@test.com')
            ->setRoles($roles)
            ->setPassword('password');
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
