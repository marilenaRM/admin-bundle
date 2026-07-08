<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Admin\ArticleResource;
use App\Admin\CommentResource;
use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Note;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\OrderStatus;
use App\Entity\ArticleStatus;
use App\Entity\Product;
use App\Entity\Tag;
use App\Entity\User;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity\CodeNamedRecord;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalSecondaryAction;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminControllerTest extends WebTestCase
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

    // --- Security ---

    public function testDashboardRedirectsWhenUnauthenticated(): void
    {
        $this->client->request('GET', '/admin');
        $this->assertResponseRedirects();
    }

    public function testResourceListRedirectsWhenUnauthenticated(): void
    {
        $this->client->request('GET', '/admin/product');
        $this->assertResponseRedirects();
    }

    // --- Dashboard ---

    public function testDashboard(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('h1');
        self::assertStringContainsString(
            '--color-primary-600: var(--color-indigo-600, #4f46e5);',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testDashboardTableWidgetRendersOrders(): void
    {
        $alice = $this->createAdminUser('Alice Martin', 'alice@test.com');
        $bob = $this->createAdminUser('Bob Durand', 'bob@test.com');
        $this->createOrder($alice);
        $this->createOrder($bob);

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Recent orders');
        $this->assertSelectorTextContains('body', 'Alice Martin');
        $this->assertSelectorTextContains('body', 'Bob Durand');
    }

    public function testDashboardRendersRichStatsAndChartWidgets(): void
    {
        $customer = $this->createAdminUser('Client Demo', 'client@test.com');
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');
        $this->createOrder($customer, OrderStatus::Pending);
        $this->createOrder($customer, OrderStatus::Confirmed);
        $this->createOrder($customer, OrderStatus::Shipped);
        $this->createOrder($customer, OrderStatus::Delivered);
        $this->createOrder($customer, OrderStatus::Delivered);
        $this->createOrder($customer, OrderStatus::Cancelled);

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'References visible in the catalog');
        $this->assertSelectorTextContains('body', 'Delivered orders');
        $this->assertSelectorTextContains('body', '12.5%');

        $this->assertCount(1, $crawler->filter('canvas[data-controller="chart"][data-chart-type-value="line"]'));
        $this->assertGreaterThanOrEqual(2, $crawler->filter('canvas[data-controller="chart"][data-chart-type-value="pie"]')->count());

        $barChart = $crawler->filter('canvas[data-controller="chart"][data-chart-type-value="bar"][data-chart-dataset-label-value="Orders by status"]');
        $this->assertCount(1, $barChart);
        $this->assertStringContainsString('En attente', (string) $barChart->attr('data-chart-labels-value'));
        $this->assertSame('[1,1,1,2,1]', $barChart->attr('data-chart-data-value'));
    }

    public function testDashboardFiltersAreSharedAcrossWidgets(): void
    {
        $customer = $this->createAdminUser('Filter Client', 'filter-client@test.com');

        $pending = $this->createOrder($customer, OrderStatus::Pending);
        $pending->setCreatedAt(new \DateTimeImmutable('2026-01-10 09:00:00'));

        $delivered = $this->createOrder($customer, OrderStatus::Delivered);
        $delivered->setCreatedAt(new \DateTimeImmutable('2026-01-15 09:00:00'));

        $outsideRange = $this->createOrder($customer, OrderStatus::Delivered);
        $outsideRange->setCreatedAt(new \DateTimeImmutable('2026-02-10 09:00:00'));

        $this->em->flush();
        $this->em->clear();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin?df[start_date]=2026-01-01&df[end_date]=2026-01-31&df[order_status]=delivered');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertSelectorExists('select[name="df[order_status]"]');
        $this->assertSame('2026-01-01', $crawler->filter('input[name="df[start_date]"]')->attr('value'));
        $this->assertSame('2026-01-31', $crawler->filter('input[name="df[end_date]"]')->attr('value'));
        $this->assertSame('delivered', $crawler->filter('select[name="df[order_status]"] option[selected]')->attr('value'));
        $values = array_map(
            static fn (\DOMElement $node): string => trim($node->textContent),
            iterator_to_array($crawler->filter('.text-3xl.font-bold')->slice(0, 3)),
        );

        $this->assertSame(['1', '1', '1'], array_values($values));
    }

    public function testDashboardServiceAwareWidgetDisplaysDeliveredRevenue(): void
    {
        $customer = $this->createAdminUser('Revenue Client', 'revenue@test.com');
        $p1 = $this->createProduct('Widget A', '50.00');
        $p2 = $this->createProduct('Widget B', '30.00');

        $deliveredOrder = $this->createOrder($customer, OrderStatus::Delivered);
        $this->createOrderItem($deliveredOrder, 2, '50.00', $p1);
        $this->createOrderItem($deliveredOrder, 1, '30.00', $p2);

        // Pending order — must NOT be counted in revenue
        $pendingOrder = $this->createOrder($customer, OrderStatus::Pending);
        $this->createOrderItem($pendingOrder, 10, '99.99', $p1);

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Delivered Revenue');
        // 2×50 + 1×30 = 130.00
        $this->assertSelectorTextContains('body', '130');
    }

    // --- Product list ---

    public function testProductList(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Laptop');
    }

    public function testProductListSearch(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product?q=Laptop');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Laptop');
        $this->assertSelectorTextNotContains('body', 'Mouse');
    }

    public function testProductListSearchIsCaseInsensitive(): void
    {
        $this->createProduct('LaPtOp MixedCase');
        $this->createProduct('Mouse');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/product?q=laptop');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'LaPtOp MixedCase');
        $this->assertSelectorTextNotContains('body', 'Mouse');

        $this->client->request('GET', '/admin/product?q=LAPTOP');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'LaPtOp MixedCase');
    }

    // --- Product create ---

    public function testProductNewForm(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/new');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertSelectorExists('input[name="form[name]"]');
    }

    public function testProductCreate(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => 'New Laptop',
            'form[price]' => '999.99',
            'form[description]' => 'A great laptop',
            'form[inStock]' => '1',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $product = $this->em->getRepository(Product::class)->findOneBy(['name' => 'New Laptop']);
        $this->assertNotNull($product);
        $this->assertSame('A great laptop', $product->getDescription());
    }

    public function testCollapsibleSectionRendersDataController(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/new');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-collapsible"]');
    }

    public function testNonCollapsibleSectionOmitsDataController(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/new');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, '[data-controller="lumine-collapsible"]');
    }

    public function testProductFormRendersSectionDescriptionsAndRelationAutocomplete(): void
    {
        $this->createTag('Promo');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Catalog price and availability used by sales teams.');
        $this->assertSelectorTextContains('body', 'Catalog organization and tags visible in filters.');
        $this->assertSelectorExists('[data-controller="lumine-autocomplete"]');
        $this->assertSelectorNotExists('input[type="checkbox"][name^="form[tags]"]');
    }

    // --- Product edit ---

    public function testProductEditForm(): void
    {
        $product = $this->createProduct('Old Name');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product/{$product->getId()}/edit");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertSelectorTextContains('h1', 'Edit — Old Name');
        $this->assertSelectorTextNotContains('h1', sprintf('Produits — #%d', $product->getId()));
        $this->assertInputValueSame('form[name]', 'Old Name');
    }

    public function testProductUpdate(): void
    {
        $product = $this->createProduct('Old Name');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product/{$product->getId()}/edit");

        $form = $crawler->selectButton('Save')->form([
            'form[name]' => 'Updated Name',
            'form[price]' => '49.99',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Updated Name', $updated->getName());
    }

    public function testProductEditFormLoadsWhenMediaFilesSet(): void
    {
        $product = $this->createProduct('Media Product');
        $product->setMediaFiles(['photo1.jpg', 'photo2.png']);
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product/{$product->getId()}/edit");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testProductListRendersCoverImageThumbnail(): void
    {
        $product = $this->createProduct('Product With Cover');
        $product->setCoverImage('product-cover.png');
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('table img[src="/uploads/images/products/product-cover.png"]');
    }

    public function testProductEditNotFound(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/99999/edit');
        $this->assertResponseStatusCodeSame(404);
    }

    // --- Product delete ---

    public function testProductDelete(): void
    {
        $product = $this->createProduct('To Delete');
        $id = $product->getId();
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/product/{$id}/edit");
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $this->assertNull($this->em->getRepository(Product::class)->find($id));
    }

    // --- User list ---

    public function testUserList(): void
    {
        $this->createAdminUser('Alice', 'alice@test.com');
        $this->client->loginUser($this->createAdminUser('Admin', 'admin@test.com'));
        $this->client->request('GET', '/admin/user');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Alice');
    }

    // --- User create ---

    public function testUserNewForm(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/user/new');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertSelectorExists('input[name="form[name]"]');
        $this->assertSelectorNotExists('input[name="form[password]"]');
    }

    public function testUserCreate(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/user/new');

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => 'New User',
            'form[email]' => 'new@test.com',
            'form[isActive]' => '1',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/user');

        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'new@test.com']);
        $this->assertNotNull($user);
        $this->assertSame('New User', $user->getName());
    }

    // --- User edit ---

    public function testUserEdit(): void
    {
        $user = $this->createAdminUser('Old Name', 'edit@test.com', ['ROLE_ADMIN']);
        $admin = $this->createAdminUser('Admin', 'admin@test.com');
        $this->client->loginUser($admin);
        $crawler = $this->client->request('GET', "/admin/user/{$user->getId()}/edit");

        $form = $crawler->selectButton('Save')->form([
            'form[name]' => 'New Name',
            'form[email]' => 'edit@test.com',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/user');

        $this->em->clear();
        $updated = $this->em->getRepository(User::class)->find($user->getId());
        $this->assertSame('New Name', $updated->getName());
    }

    // --- User delete (ROLE_SUPER_ADMIN required) ---

    public function testUserDeleteDeniedWithoutSuperAdmin(): void
    {
        $target = $this->createAdminUser('Target', 'target@test.com', ['ROLE_ADMIN']);
        $editor = $this->createAdminUser('Editor', 'editor@test.com', ['ROLE_ADMIN']);
        $id = $target->getId();

        $this->client->loginUser($editor);
        $this->client->request('POST', "/admin/user/{$id}/delete");
        $this->assertResponseStatusCodeSame(403);
    }

    public function testUserDeleteWithSuperAdmin(): void
    {
        $target = $this->createAdminUser('Target', 'target@test.com', ['ROLE_ADMIN']);
        $superAdmin = $this->createAdminUser('Super', 'super@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $id = $target->getId();

        $this->client->loginUser($superAdmin);
        $crawler = $this->client->request('GET', "/admin/user/{$id}/edit");
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/user');

        $this->em->clear();
        $this->assertNull($this->em->getRepository(User::class)->find($id));
    }

    // --- Product show ---

    public function testProductShow(): void
    {
        $product = $this->createProduct('Visible Product');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product/{$product->getId()}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Visible Product');
        $this->assertSelectorTextNotContains('h1', sprintf('Produits — #%d', $product->getId()));
        $this->assertSelectorTextContains('body', 'Visible Product');
    }

    public function testProductShowNotFound(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/99999');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testShowUsesResourceIdentifierForEntityWithoutIdProperty(): void
    {
        $record = new CodeNamedRecord('code-064', 'BKL064 Code Record');
        $this->em->persist($record);
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/code-record/code-064');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'BKL064 Code Record');
        $this->assertSelectorTextContains('body', 'code-064');
        $this->assertSelectorExists('a[href^="/admin/code-record/code-064/edit"]');
        $this->assertSame('/admin/code-record/code-064/delete', $crawler->filter('form#delete-form-show')->attr('action'));
    }

    public function testShowActionDeniedWhenNotConfigured(): void
    {
        $product = $this->createProduct('No Show Action Product');

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product-instock/{$product->getId()}");

        $this->assertResponseStatusCodeSame(403);
    }

    public function testListRowIsClickableWhenShowActionIsEnabled(): void
    {
        $product = $this->createProduct('Clickable Row Product');
        $this->client->loginUser($this->createAdminUser('Admin', 'row-click-admin@test.com'));
        $crawler = $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();

        $row = $crawler->filter("#row-{$product->getId()}");
        $this->assertCount(1, $row);
        $this->assertSame('lumine-row-link', $row->attr('data-controller'));
        $this->assertSame(
            "/admin/product/{$product->getId()}",
            $row->attr('data-lumine-row-link-url-value'),
        );
        $this->assertStringContainsString('cursor-pointer', $row->attr('class'));
    }

    public function testListRowIsNotClickableWhenShowActionIsAbsent(): void
    {
        $product = $this->createProduct('Non-clickable Row Product');
        $this->client->loginUser($this->createAdminUser('Admin', 'row-noclick-admin@test.com'));
        $crawler = $this->client->request('GET', '/admin/product-instock');
        $this->assertResponseIsSuccessful();

        $row = $crawler->filter("#row-{$product->getId()}");
        $this->assertCount(1, $row);
        $this->assertNull($row->attr('data-controller'));
        $this->assertStringNotContainsString('cursor-pointer', (string) $row->attr('class'));
    }

    // --- Edge cases ---

    public function testUnknownResourceSlugReturns404(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/doesnotexist');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testEditActionDeniedWhenNotConfigured(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product-instock/1/edit');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testNewFormInvalidSubmissionReturns200(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => '',
            'form[price]' => '0',
        ]);
        $this->client->submit($form);
        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorExists('form');
    }

    // --- configureFormOptions() ---

    public function testConfigureFormOptionsConstraintAppliedOnCreate(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product-form-options/new');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => 'My Product',
        ]);
        $this->client->submit($form);

        // The Callback constraint from configureFormOptions('create') must fire
        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'configureFormOptions create constraint triggered');
    }

    public function testConfigureFormOptionsNotAppliedOnEdit(): void
    {
        $product = $this->createProduct('Edit Target', '5.00');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product-form-options/{$product->getId()}/edit");
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Save')->form([
            'form[name]' => 'Updated Name',
        ]);
        $this->client->submit($form);

        // No extra constraints on edit — should redirect successfully
        $this->assertResponseRedirects();
    }

    // --- findDataCollection() override ---

    public function testFindDataCollectionOverrideFiltersResults(): void
    {
        $this->createProduct('InStock Item', '10.00', true);
        $this->createProduct('OutOfStock Item', '5.00', false);
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product-instock');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'InStock Item');
        $this->assertSelectorTextNotContains('body', 'OutOfStock Item');
    }

    // --- findDataItem() override ---

    public function testFindDataItemOverrideAllowsInStockProduct(): void
    {
        $product = $this->createProduct('InStock Featured', '20.00', true);
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product-featured/{$product->getId()}/edit");
        $this->assertResponseIsSuccessful();
    }

    public function testFindDataItemOverrideReturns404ForOutOfStockProduct(): void
    {
        $product = $this->createProduct('OutOfStock Featured', '5.00', false);
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product-featured/{$product->getId()}/edit");
        $this->assertResponseStatusCodeSame(404);
    }

    // --- Sort ---

    public function testProductListSortByNameAsc(): void
    {
        $this->createProduct('Zebra');
        $this->createProduct('Apple');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product?sort=name&dir=ASC');
        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertLessThan(strpos($content, 'Zebra'), strpos($content, 'Apple'));
    }

    public function testProductListSortByNameDesc(): void
    {
        $this->createProduct('Apple');
        $this->createProduct('Zebra');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product?sort=name&dir=DESC');
        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertLessThan(strpos($content, 'Apple'), strpos($content, 'Zebra'));
    }

    // --- Pagination ---

    public function testProductListPaginationSecondPage(): void
    {
        $this->createProduct('AlphaFirst'); // lowest ID → page 2 (default sort: ID DESC)
        for ($i = 1; $i <= 15; $i++) {
            $this->createProduct("Beta-$i");
        }
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/product?page=2');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'AlphaFirst');

        $this->client->request('GET', '/admin/product?page=1');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextNotContains('body', 'AlphaFirst');
    }

    public function testProductListPaginationClampsInvalidPageFromUrl(): void
    {
        $this->createProduct('AlphaFirst'); // lowest ID -> page 2 (default sort: ID DESC)
        for ($i = 1; $i <= 15; $i++) {
            $this->createProduct("Beta-$i");
        }
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/product?page=0');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Beta-15');
        $this->assertSelectorTextNotContains('body', 'AlphaFirst');

        $this->client->request('GET', '/admin/product?page=9999');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'AlphaFirst');
        $this->assertSelectorTextNotContains('body', 'Beta-15');
    }

    public function testPaginationLinksPreserveActiveFilters(): void
    {
        for ($i = 1; $i <= 16; $i++) {
            $this->createProduct(sprintf('BKL063 Filtered %02d', $i));
        }

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product?filters%5Bname%5D=BKL063');

        $this->assertResponseIsSuccessful();
        $href = $crawler->filterXPath('//a[contains(@href, "page=2")]')->first()->attr('href');

        $this->assertNotNull($href);
        $this->assertStringContainsString('filters%5Bname%5D=BKL063', $href);
    }

    public function testPaginationLinksPreserveShowDeletedMode(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->createArticle(sprintf('BKL063 Active %02d', $i));
        }
        $deleted = $this->createArticle('BKL063 Deleted');
        $deleted->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article?showDeleted=1');

        $this->assertResponseIsSuccessful();
        $href = $crawler->filterXPath('//a[contains(@href, "page=2")]')->first()->attr('href');

        $this->assertNotNull($href);
        $this->assertStringContainsString('showDeleted=1', $href);
    }

    public function testSortLinksPreserveActiveFiltersAndShowDeletedMode(): void
    {
        $this->createArticle('BKL063 Sortable');

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article?filters%5Btitle%5D=BKL063&showDeleted=1');

        $this->assertResponseIsSuccessful();
        $href = $crawler->filterXPath('//a[contains(@href, "sort=title")]')->first()->attr('href');

        $this->assertNotNull($href);
        $this->assertStringContainsString('filters%5Btitle%5D=BKL063', $href);
        $this->assertStringContainsString('showDeleted=1', $href);
    }

    // --- Category resource ---

    public function testCategoryList(): void
    {
        $this->createCategory('Informatique');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/category');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Informatique');
    }

    public function testCategoryCreate(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/category/new');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Create')->form(['form[name]' => 'Audio']);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/category');

        $this->em->clear();
        $cat = $this->em->getRepository(Category::class)->findOneBy(['name' => 'Audio']);
        $this->assertNotNull($cat);
    }

    // --- Category show with OneToManyField ---

    public function testCategoryShowRendersEmbeddedProductTable(): void
    {
        $cat = $this->createCategory('Informatique');
        $product = $this->createProduct('Laptop');
        $product->setCategory($cat);
        $this->em->flush();
        $catId = $cat->getId();
        $this->em->clear(); // reload inverse side from DB

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/category/{$catId}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Laptop');
        $this->assertSelectorExists('table');
    }

    public function testCategoryShowWithNoProductsShowsPlaceholder(): void
    {
        $cat = $this->createCategory('Vide');

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/category/{$cat->getId()}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', '—');
    }

    // --- Product with RelationField (ManyToOne) ---

    public function testProductListWithNullCategoryDoesNotCrash(): void
    {
        $this->createProduct('Sans catégorie');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
    }

    public function testProductListShowsCategoryName(): void
    {
        $cat = $this->createCategory('Périphériques');
        $product = $this->createProduct('Souris');
        $product->setCategory($cat);
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Périphériques');
    }

    public function testProductFormContainsCategorySelect(): void
    {
        $this->createCategory('Informatique');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/new');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('select[name="form[category]"]');
    }

    public function testProductCreateWithCategory(): void
    {
        $cat = $this->createCategory('Informatique');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => 'Laptop Pro',
            'form[price]' => '1299.99',
            'form[category]' => (string) $cat->getId(),
            'form[inStock]' => '1',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $product = $this->em->getRepository(Product::class)->findOneBy(['name' => 'Laptop Pro']);
        $this->assertNotNull($product);
        $this->assertSame('Informatique', $product->getCategory()?->getName());
    }

    public function testProductShowDisplaysCategoryName(): void
    {
        $cat = $this->createCategory('Audio');
        $product = $this->createProduct('Casque');
        $product->setCategory($cat);
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product/{$product->getId()}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Audio');
    }

    // --- Product with RelationField (ManyToMany) ---

    public function testProductListWithNoTagsDoesNotCrash(): void
    {
        $this->createProduct('Sans tags');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
    }

    public function testProductListShowsTagLabels(): void
    {
        $tag = $this->createTag('Gaming');
        $product = $this->createProduct('Laptop Gamer');
        $product->addTag($tag);
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Gaming');
    }

    public function testProductFormContainsTagsAutocomplete(): void
    {
        $this->createTag('Promo');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/new');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-autocomplete"]');
        $this->assertSelectorNotExists('input[type="checkbox"][name^="form[tags]"]');
    }

    public function testProductCreateWithTags(): void
    {
        $tag1 = $this->createTag('Nouveau');
        $tag2 = $this->createTag('Pro');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => 'Tagged Product',
            'form[price]' => '99.99',
            'form[inStock]' => '1',
            'form[tags]' => [(string) $tag1->getId(), (string) $tag2->getId()],
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $product = $this->em->getRepository(Product::class)->findOneBy(['name' => 'Tagged Product']);
        $this->assertNotNull($product);
        $this->assertCount(2, $product->getTags());
    }

    public function testProductListFiltersByTags(): void
    {
        $tag = $this->createTag('Promo');
        $matchingProduct = $this->createProduct('Tagged Filter Match');
        $matchingProduct->addTag($tag);
        $this->createProduct('Tagged Filter Miss');
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product', [
            'filters' => [
                'tags_filter' => [(string) $tag->getId()],
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Tags', $content);
        $this->assertStringNotContainsString('Catégorie (select)', $content);
        $this->assertSelectorTextContains('body', 'Tagged Filter Match');
        $this->assertSelectorTextNotContains('body', 'Tagged Filter Miss');
    }

    public function testProductPriceFilterDoesNotAllowNegativeValues(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertCount(1, $crawler->filterXPath('//input[@type="number" and @data-model="on(change)|filters.price_min" and @min="0"]'));
        $this->assertCount(1, $crawler->filterXPath('//input[@type="number" and @data-model="on(change)|filters.price_max" and @min="0"]'));
    }

    public function testTagList(): void
    {
        $this->createTag('Promo');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/tag');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Promo');
    }

    public function testTagCreate(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/tag/new');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Create')->form(['form[name]' => 'Nouveau']);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/tag');

        $this->em->clear();
        $tag = $this->em->getRepository(Tag::class)->findOneBy(['name' => 'Nouveau']);
        $this->assertNotNull($tag);
    }

    // --- Navigation groups ---

    public function testCustomPageIsRenderedWithNavigationAndBreadcrumbs(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/features');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'LumineAdminBundle features');
        $this->assertSelectorExists('a[href="/admin/features"][data-page-icon="sparkles"]');
        $this->assertSelectorTextContains('header nav', 'LumineAdminBundle features');
    }

    public function testCustomPageRoleHidesNavigationAndDeniesDirectAccess(): void
    {
        $this->client->loginUser($this->createAdminUser('Regular Admin', 'regular-page@test.com', ['ROLE_ADMIN']));
        $this->client->request('GET', '/admin/features');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('a[href="/admin/restricted-page"]');

        $this->client->request('GET', '/admin/restricted-page');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testNavigationGroupLabelsAppearInSidebar(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Catalog', $content);
        $this->assertStringContainsString('Users', $content);
        $this->assertStringContainsString('Content', $content);
    }

    public function testNavigationGroupResourceLinksAppearInSidebar(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href="/admin/product"]');
        $this->assertSelectorExists('a[href="/admin/category"]');
        $this->assertSelectorExists('a[href="/admin/user"]');
    }

    public function testNavigationHidesResourceDeniedByApplicationVoter(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href="/admin/product"]');
        $this->assertSelectorNotExists('a[href="/admin/product-locked"]');
    }

    public function testNavigationHidesResourceWhenApplicationVoterRoleIsNotGranted(): void
    {
        $this->client->loginUser($this->createAdminUser('Regular Admin', 'regular-navigation@test.com', ['ROLE_ADMIN']));
        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('a[href="/admin/private-product"]');
    }

    public function testNavigationShowsResourceWhenApplicationVoterRoleIsGranted(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href="/admin/private-product"]');
    }

    public function testHiddenNavigationResourceStillDeniesDirectAccess(): void
    {
        $product = $this->createProduct('Private Product');
        $this->client->loginUser($this->createAdminUser('Regular Admin', 'regular-direct-access@test.com', ['ROLE_ADMIN']));
        $this->client->request('GET', sprintf('/admin/private-product/%d', $product->getId()));

        $this->assertResponseStatusCodeSame(403);
    }

    public function testHiddenNavigationResourceDeniesDirectListAccess(): void
    {
        $this->client->loginUser($this->createAdminUser('Regular Admin', 'regular-list-access@test.com', ['ROLE_ADMIN']));
        $this->client->request('GET', '/admin/private-product');

        $this->assertResponseStatusCodeSame(403);
    }

    // --- Navigation links and separators ---

    public function testNavigationExternalLinkAppearsInSidebar(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[target="_blank"]');
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Documentation', $content);
    }

    public function testNavigationSeparatorAppearsInSidebar(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('hr');
    }

    public function testSidebarNavigationIsVerticallyScrollable(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();

        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('class="fixed inset-y-0 start-0 z-30 flex w-64 transform flex-col -translate-x-full rtl:translate-x-full lg:translate-x-0 bg-slate-900"', $content);
        $this->assertStringContainsString('class="flex h-16 shrink-0 items-center justify-between px-6 border-b border-slate-700"', $content);
        $this->assertStringContainsString('class="min-h-0 flex-1 flex flex-col gap-1 p-4 overflow-y-auto"', $content);
        $this->assertStringContainsString('class="shrink-0 border-t border-slate-700 p-4"', $content);
        $this->assertStringNotContainsString('absolute bottom-0 left-0 right-0 border-t border-slate-700 p-4', $content);
    }

    // --- Navigation badge ---

    public function testNavigationBadgeShownWhenCountIsPositive(): void
    {
        $this->createProduct('Laptop', '100.00', false);
        $this->createProduct('Mouse', '50.00', false);
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('>2<', $content);
    }

    public function testNavigationBadgeNotShownWhenCountIsZero(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringNotContainsString('rounded-full bg-primary-500', $content);
    }

    // --- Bulk actions ---

    public function testBulkDeleteProducts(): void
    {
        $p1 = $this->createProduct('To Delete 1');
        $p2 = $this->createProduct('To Delete 2');
        $p3 = $this->createProduct('Keep Me');

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();

        $token = $crawler->filter('form[action*="/bulk/bulk_delete"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/admin/product/bulk/bulk_delete', [
            '_token' => $token,
            'ids' => [(string) $p1->getId(), (string) $p2->getId()],
        ]);
        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $this->assertNull($this->em->getRepository(Product::class)->find($p1->getId()));
        $this->assertNull($this->em->getRepository(Product::class)->find($p2->getId()));
        $this->assertNotNull($this->em->getRepository(Product::class)->find($p3->getId()));
    }

    public function testBulkDeleteWithUnknownActionReturns404(): void
    {
        $this->client->loginUser($this->createAdminUser());
        // 404 is thrown before CSRF validation
        $this->client->request('POST', '/admin/product/bulk/nonexistent', [
            '_token' => 'any',
            'ids' => ['1'],
        ]);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testBulkDeleteWithInvalidCsrfReturns403(): void
    {
        $product = $this->createProduct('Test');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('POST', '/admin/product/bulk/bulk_delete', [
            '_token' => 'bad_token',
            'ids' => [(string) $product->getId()],
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testBulkDeleteRequiresAuthentication(): void
    {
        $this->client->request('POST', '/admin/product/bulk/bulk_delete', [
            '_token' => 'any',
            'ids' => ['1'],
        ]);
        $this->assertResponseRedirects();
    }

    public function testBulkActionLifecycleCommitsSuccessfulHooks(): void
    {
        $product = $this->createProduct('Bulk lifecycle');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product-modal');
        $token = $crawler->filter('form[action$="/bulk/lifecycleSuccess"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/admin/product-modal/bulk/lifecycleSuccess', [
            '_token' => $token,
            'ids' => [(string) $product->getId()],
        ]);

        $this->assertResponseRedirects('/admin/product-modal');
        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Bulk lifecycle:handle:after', $updated->getName());
    }

    public function testBulkActionValidationInterruptsWithUserMessage(): void
    {
        $product = $this->createProduct('Bulk interrupted');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product-modal');
        $token = $crawler->filter('form[action$="/bulk/lifecycleInterrupted"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/admin/product-modal/bulk/lifecycleInterrupted', [
            '_token' => $token,
            'ids' => [(string) $product->getId()],
        ]);

        $this->assertResponseRedirects('/admin/product-modal');
        $this->assertSame(
            ['Bulk processing is closed.'],
            $this->client->getRequest()->getSession()->getFlashBag()->peek('error'),
        );
        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Bulk interrupted', $updated->getName());
    }

    public function testBulkActionExceptionRollsBackAnInternalFlush(): void
    {
        $product = $this->createProduct('Bulk rollback');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product-modal');
        $token = $crawler->filter('form[action$="/bulk/lifecycleException"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/admin/product-modal/bulk/lifecycleException', [
            '_token' => $token,
            'ids' => [(string) $product->getId()],
        ]);

        $this->assertResponseRedirects('/admin/product-modal');
        $this->assertSame(
            ['An unexpected error occurred while running the bulk action. Please try again.'],
            $this->client->getRequest()->getSession()->getFlashBag()->peek('error'),
        );
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Bulk rollback', $updated->getName());
    }

    public function testProductListRendersRowActionButton(): void
    {
        $product = $this->createProduct('Row Action Product');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'View');

        $modalButton = $crawler->filter('button[data-action="click->lumine-modal-action#open"]');
        $this->assertCount(1, $modalButton);
        $this->assertSame(
            "/admin/product/{$product->getId()}/modal/applyDiscount",
            $modalButton->attr('data-lumine-modal-action-url-param')
        );
    }

    public function testDemoProductActionRolesAreEnforcedOnServerEndpoints(): void
    {
        $product = $this->createProduct('Role gated product');
        $this->client->loginUser($this->createAdminUser('Regular Admin', 'regular-product-role@test.com', ['ROLE_ADMIN']));

        $this->client->request('GET', '/admin/product/export');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('GET', "/admin/product/{$product->getId()}/modal/applyDiscount");
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('POST', "/admin/product/{$product->getId()}/delete", [
            '_token' => 'role-check-before-csrf',
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testDemoImportAndBulkActionRolesAreEnforcedOnServerEndpoints(): void
    {
        $this->client->loginUser($this->createAdminUser('Regular Admin', 'regular-data-role@test.com', ['ROLE_ADMIN']));

        $this->client->request('GET', '/admin/user/import');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/admin/article/bulk/publish', [
            '_token' => 'role-check-before-csrf',
            'ids' => ['1'],
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    // --- US-072: Per-action permissions (resource-level) ---

    public function testCanCreateBlockedByResourceLevelPermission(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin', 'admin2@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']));
        $this->client->request('GET', '/admin/product-locked/new');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testCanEditBlockedByResourceLevelCallable(): void
    {
        $product = $this->createProduct('Locked Product');
        $this->client->loginUser($this->createAdminUser('Editor', 'editor2@test.com', ['ROLE_ADMIN']));
        $this->client->request('GET', "/admin/product-locked/{$product->getId()}/edit");
        $this->assertResponseStatusCodeSame(403);
    }

    public function testCanEditAllowedByResourceLevelCallable(): void
    {
        $product = $this->createProduct('Locked Product');
        $this->client->loginUser($this->createAdminUser('Super', 'super2@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']));
        $this->client->request('GET', "/admin/product-locked/{$product->getId()}/edit");
        $this->assertResponseIsSuccessful();
    }

    // --- B5-04: ExportAction gating ---

    public function testExportButtonAppearsWhenExportActionConfigured(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href*="/product/export"]');
    }

    public function testDemoXlsxExportButtonAppearsWhenSpreadsheetIsInstalled(): void
    {
        $this->assertTrue(class_exists('PhpOffice\\PhpSpreadsheet\\Spreadsheet'));

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href*="/product/export"][href*="format=xlsx"]');
    }

    public function testExportButtonAbsentWhenExportActionNotConfigured(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/user');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('a[href*="/user/export"]');
    }

    public function testExportCsvEndpointRequiresExportAction(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/user/export');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testExportActionRequiredRoleBlocksExport(): void
    {
        $this->client->loginUser($this->createAdminUser('Export Admin', 'export-admin@test.com', ['ROLE_ADMIN']));
        $this->client->request('GET', '/admin/product-export-restricted/export');
        $this->assertResponseStatusCodeSame(403);
    }

    // --- CSV Export (US-073) ---

    private function getCsvContent(string $url): string
    {
        $this->client->request('GET', $url);
        return (string) $this->client->getInternalResponse()->getContent();
    }

    private function loadXlsxResponse(): object
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_export_') . '.xlsx';
        file_put_contents($tmpFile, (string) $this->client->getInternalResponse()->getContent());

        try {
            $ioFactory = 'PhpOffice\\PhpSpreadsheet\\IOFactory';

            return $ioFactory::load($tmpFile);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function testExportCsvReturnsFile(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');
        $this->client->loginUser($this->createAdminUser());
        $content = $this->getCsvContent('/admin/product/export');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Laptop', $content);
        $this->assertStringContainsString('Mouse', $content);
    }

    public function testExportCsvFiltersResultsBySearch(): void
    {
        $this->createProduct('Laptop');
        $this->createProduct('Mouse');
        $this->client->loginUser($this->createAdminUser());
        $content = $this->getCsvContent('/admin/product/export?q=Laptop');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Laptop', $content);
        $this->assertStringNotContainsString('Mouse', $content);
    }

    public function testExportCsvContainsHeaderRow(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $content = $this->getCsvContent('/admin/product/export');

        $this->assertResponseIsSuccessful();
        $firstLine = strtok(ltrim($content, "\xEF\xBB\xBF"), "\n");
        $this->assertNotEmpty($firstLine);
        $columns = str_getcsv((string) $firstLine);
        $this->assertGreaterThan(0, count($columns));
    }

    public function testExportCsvEscapesFormulaInjectionPrefixes(): void
    {
        foreach (['=SUM(A1:A2)', '+SUM(A1:A2)', '-SUM(A1:A2)', '@SUM(A1:A2)'] as $name) {
            $this->createProduct($name);
        }

        $this->client->loginUser($this->createAdminUser());
        $content = $this->getCsvContent('/admin/product/export?sort=name&dir=ASC');

        $this->assertResponseIsSuccessful();
        $lines = array_filter(explode("\n", ltrim($content, "\xEF\xBB\xBF")));
        array_shift($lines);
        $exportedNames = array_map(static fn (string $line): string => str_getcsv($line)[0], $lines);

        $this->assertContains("'=SUM(A1:A2)", $exportedNames);
        $this->assertContains("'+SUM(A1:A2)", $exportedNames);
        $this->assertContains("'-SUM(A1:A2)", $exportedNames);
        $this->assertContains("'@SUM(A1:A2)", $exportedNames);
    }

    public function testExportCsvSanitizesTabAndCarriageReturn(): void
    {
        $this->createProduct("Tab\there");
        $this->createProduct("CR\rhere");

        $this->client->loginUser($this->createAdminUser('Admin', 'sanitize-export@test.com'));
        $content = $this->getCsvContent('/admin/product/export?sort=name&dir=ASC');

        $this->assertResponseIsSuccessful();
        $this->assertStringNotContainsString("\t", $content);
        $this->assertStringNotContainsString("\r", $content);
    }

    public function testExportCsvRequiresAuthentication(): void
    {
        $this->client->request('GET', '/admin/product/export');
        $this->assertResponseRedirects();
    }

    public function testExportCsvBlockedByCanShow(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product-locked/export');
        $this->assertResponseStatusCodeSame(403);
    }

    // --- Excel Export (US-074) ---

    public function testExportXlsxReturns501WhenSpreadsheetNotInstalled(): void
    {
        if (class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $this->markTestSkipped('phpoffice/phpspreadsheet is installed — 501 path not reachable.');
        }

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/export?format=xlsx');
        $this->assertResponseStatusCodeSame(501);
    }

    public function testExportXlsxFormatMustBeAllowed(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/order/export?format=xlsx');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testExportDefaultCsvFormatMustBeAllowed(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product-xlsx-only/export');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testExportXlsxEscapesFormulaInjectionPrefixes(): void
    {
        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $this->markTestSkipped('phpoffice/phpspreadsheet is not installed.');
        }

        $this->createProduct('=SUM(A1:A2)');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/export?format=xlsx');

        $this->assertResponseIsSuccessful();
        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_export_') . '.xlsx';
        file_put_contents($tmpFile, (string) $this->client->getInternalResponse()->getContent());

        try {
            $ioFactory = 'PhpOffice\\PhpSpreadsheet\\IOFactory';
            $spreadsheet = $ioFactory::load($tmpFile);
            $this->assertSame("'=SUM(A1:A2)", $spreadsheet->getActiveSheet()->getCell('A2')->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function testDemoExportXlsxFiltersResultsByActiveFilters(): void
    {
        $this->assertTrue(class_exists('PhpOffice\\PhpSpreadsheet\\Spreadsheet'));

        $this->createProduct('Filtered In Stock', '10.00', true);
        $this->createProduct('Filtered Out Of Stock', '20.00', false);
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/export?format=xlsx&q=Filtered&filters%5BinStock%5D=1');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $spreadsheet = $this->loadXlsxResponse();
        try {
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('Name', $sheet->getCell('A1')->getValue());
            $this->assertSame('Filtered In Stock', $sheet->getCell('A2')->getValue());
            $this->assertNull($sheet->getCell('A3')->getValue());
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testExportLinksPreserveShowDeletedMode(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article?showDeleted=1');

        $this->assertResponseIsSuccessful();

        $href = $crawler->filterXPath('//a[contains(@href, "/article/export") and contains(@href, "showDeleted=1")]')->first()->attr('href');
        $this->assertNotNull($href);
    }

    public function testExportCsvIncludesSoftDeletedRowsWhenShowDeletedModeIsEnabled(): void
    {
        $active = $this->createArticle('BKL075 Active Export');
        $deleted = $this->createArticle('BKL075 Deleted Export');
        $deleted->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();
        $this->em->clear();

        $this->client->loginUser($this->createAdminUser());
        $defaultContent = $this->getCsvContent('/admin/article/export?q=BKL075');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($active->getTitle(), $defaultContent);
        $this->assertStringNotContainsString($deleted->getTitle(), $defaultContent);

        $showDeletedContent = $this->getCsvContent('/admin/article/export?q=BKL075&showDeleted=1');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($active->getTitle(), $showDeletedContent);
        $this->assertStringContainsString($deleted->getTitle(), $showDeletedContent);
    }

    // --- Soft delete (US-075) ---

    public function testSoftDeleteSetsDeletedAt(): void
    {
        $article = $this->createArticle('To Soft Delete');
        $id = $article->getId();
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/article/{$id}/edit");
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $found = $this->em->getRepository(Article::class)->find($id);
        $this->assertNotNull($found, 'Entity must still exist after soft delete');
        $this->assertNotNull($found->getDeletedAt(), 'deletedAt must be set after soft delete');
    }

    public function testDashboardStatsExcludeSoftDeletedEntities(): void
    {
        $this->createArticle('Dashboard Stats Kept');
        $toDelete = $this->createArticle('Dashboard Stats Soft Deleted');
        $id = $toDelete->getId();

        $admin = $this->createAdminUser();
        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', "/admin/article/{$id}/edit");
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();

        $resource = new ArticleResource();
        $resource->setEntityManager($this->em);
        $resource->setDataProvider(new \Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineOrmDataProvider($this->em));
        $this->assertSame(1, $resource->countDataCollection(), 'Dashboard stats must exclude soft-deleted entities');
    }

    public function testArticleFormRendersCollectionFieldAndExpandedChoices(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-collection"][data-prototype*="form_takeaways"]');
        $this->assertSelectorExists('input[type="radio"][name="form[priority]"]');
        $this->assertSelectorExists('input[type="checkbox"][name^="form[distributionChannels]"]');
    }

    public function testArticleFormPersistsUploadedCoverImage(): void
    {
        $tmpPath = $this->createValidPng();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form[enctype="multipart/form-data"]');

        $form = $crawler->selectButton('Create')->form([
            'form[title]' => 'Article With Cover',
        ]);
        $form['form[coverImage][file]']->upload($tmpPath);

        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $article = $this->em->getRepository(Article::class)->findOneBy(['title' => 'Article With Cover']);

        $this->assertNotNull($article);
        $this->assertNotNull($article->getCoverImage());
        $this->assertFileExists(\dirname(__DIR__, 2) . '/app/public/uploads/images/' . $article->getCoverImage());
    }

    public function testArticleEditRedirectsToRequestedOrigin(): void
    {
        $article = $this->createArticle('Redirect Origin Article');

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/article/{$article->getId()}/edit?_redirect=/admin");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href="/admin"]');

        $form = $crawler->selectButton('Save')->form([
            'form[title]' => 'Updated Redirect Origin Article',
        ]);

        $this->client->submit($form);
        $this->assertResponseRedirects('/admin');
    }

    public function testArticleListRendersCoverImageThumbnail(): void
    {
        $article = $this->createArticle('Article With List Cover');
        $article->setCoverImage('article-cover.png');
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('table img[src="/uploads/images/article-cover.png"]');
    }

    public function testArticleDetailRendersDedicatedInfolist(): void
    {
        $article = $this->createArticle('Demo field coverage');
        $article
            ->setContent('<p>Safe <strong>article</strong><script>alert(1)</script></p>')
            ->setStatus(ArticleStatus::Published)
            ->setFeatured(true)
            ->setKeywords(['symfony', 'ux'])
            ->setTakeaways(['Comparer les options', 'Publier la synthèse'])
            ->setCoverImage('article-cover.png');
        $article->addComment((new Comment())->setAuthor('Review Bot')->setContent('Ready to publish'));
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/article/{$article->getId()}");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Article overview');
        $this->assertSelectorTextContains('body', 'Comparer les options');
        $this->assertSelectorTextContains('body', 'published');
        $this->assertSelectorTextContains('body', 'Safe article');
        $this->assertSelectorTextContains('body', 'Review Bot');
        $this->assertSelectorTextContains('body', 'Ready to publish');
        $this->assertSelectorExists('img[src="/uploads/images/article-cover.png"]');
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('data-icon="star"', $content);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $content);
    }

    public function testArticleInfolistUsesPlaceholdersAndOmitsFormOnlyValues(): void
    {
        $article = $this->createArticle('Hidden view count coverage');
        $article->setViewCount(1452);
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser('Editor', 'editor-hidden@test.com', ['ROLE_ADMIN']));
        $this->client->request('GET', "/admin/article/{$article->getId()}");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'No cover image');
        $this->assertSelectorTextContains('body', 'No content');
        $this->assertSelectorTextNotContains('body', 'Vues');
        $this->assertStringNotContainsString('1,452.00', (string) $this->client->getResponse()->getContent());
    }

    public function testSoftDeletedArticleNotShownByDefault(): void
    {
        $article = $this->createArticle('SoftHiddenArticleXYZ');
        $article->setDeletedAt(new \DateTimeImmutable());
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextNotContains('body', 'SoftHiddenArticleXYZ');
    }

    public function testActiveArticleShownByDefault(): void
    {
        $this->createArticle('ActiveArticleXYZ');

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'ActiveArticleXYZ');
    }

    public function testRestoreResetsDeletedAt(): void
    {
        $article = $this->createArticle('To Restore');
        $article->setDeletedAt(new \DateTimeImmutable());
        $this->em->flush();
        $id = $article->getId();

        $this->client->loginUser($this->createAdminUser());
        // Establish session with a GET request
        $this->client->request('GET', '/admin/article');

        // Inject a CSRF token directly into the session with the expected key
        $session = $this->client->getRequest()->getSession();
        $token = 'test_restore_csrf_token';
        $session->set('_csrf/restore.article.' . $id, $token);
        $session->save();

        $this->client->request('POST', "/admin/article/{$id}/restore", [
            '_token' => $token,
        ]);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $found = $this->em->getRepository(Article::class)->find($id);
        $this->assertNotNull($found);
        $this->assertNull($found->getDeletedAt(), 'deletedAt must be null after restore');
    }

    public function testRestoreOnNonSoftDeletableReturns404(): void
    {
        $product = $this->createProduct('Normal Product');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('POST', "/admin/product/{$product->getId()}/restore", [
            '_token' => 'any',
        ]);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testShowDeletedToggleAppearsForSoftDeletableResource(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-show-deleted]');
    }

    public function testShowDeletedToggleAbsentForNonSoftDeletableResource(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[data-lumine-show-deleted]');
    }

    public function testDemoSoftDeleteWorkflowListShowDeletedRestore(): void
    {
        $article = $this->createArticle('ArticleSoftDeletedDemoXYZ');
        $article->setDeletedAt(new \DateTimeImmutable());
        $this->em->flush();
        $id = $article->getId();

        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/article');
        $this->assertResponseIsSuccessful();
        $this->assertCount(0, $this->client->getCrawler()->filterXPath('//td[contains(., "ArticleSoftDeletedDemoXYZ")]'));

        $session = $this->client->getRequest()->getSession();
        $token = 'test_restore_csrf_token';
        $session->set('_csrf/restore.article.' . $id, $token);
        $session->save();

        $this->client->request('POST', "/admin/article/{$id}/restore", [
            '_token' => $token,
        ]);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $found = $this->em->getRepository(Article::class)->find($id);
        $this->assertNotNull($found);
        $this->assertNull($found->getDeletedAt());

        $this->client->request('GET', '/admin/article');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('table tbody', 'ArticleSoftDeletedDemoXYZ');
    }

    // --- B8-02/D4-03: Record-level permissions ---

    public function testCannotEditSuperAdminRecordAsAdmin(): void
    {
        $superAdmin = $this->createAdminUser('Super', 'super@record.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $editor = $this->createAdminUser('Editor', 'editor@record.com', ['ROLE_ADMIN']);

        $this->client->loginUser($editor);
        $this->client->request('GET', "/admin/user/{$superAdmin->getId()}/edit");
        $this->assertResponseStatusCodeSame(403);
    }

    public function testSuperAdminCanEditSuperAdminRecord(): void
    {
        $target = $this->createAdminUser('Target Super', 'target.super@record.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $currentSuper = $this->createAdminUser('Current Super', 'current.super@record.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);

        $this->client->loginUser($currentSuper);
        $this->client->request('GET', "/admin/user/{$target->getId()}/edit");
        $this->assertResponseIsSuccessful();
    }

    public function testAdminCanEditRegularAdminRecord(): void
    {
        $regularAdmin = $this->createAdminUser('Regular', 'regular@record.com', ['ROLE_ADMIN']);
        $editor = $this->createAdminUser('Editor2', 'editor2@record.com', ['ROLE_ADMIN']);

        $this->client->loginUser($editor);
        $this->client->request('GET', "/admin/user/{$regularAdmin->getId()}/edit");
        $this->assertResponseIsSuccessful();
    }

    public function testDefaultCanEditRecordDoesNotBlockRegularResource(): void
    {
        $product = $this->createProduct('Record-Level Product');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product/{$product->getId()}/edit");
        $this->assertResponseIsSuccessful();
    }

    public function testUserCanShowRecordHidesInactiveUserShowControlForRegularAdmin(): void
    {
        $inactiveUser = $this->createAdminUser('Inactive User', 'inactive-show@test.com', ['ROLE_ADMIN']);
        $inactiveUser->setIsActive(false);
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser('Regular Admin', 'regular-show@test.com', ['ROLE_ADMIN']));
        $crawler = $this->client->request('GET', '/admin/user');

        $this->assertResponseIsSuccessful();
        $inactiveRow = $crawler->filter('tbody tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'inactive-show@test.com')
        );
        $this->assertCount(1, $inactiveRow);
        $this->assertCount(0, $inactiveRow->filter(sprintf('a[href="/admin/user/%d"]', $inactiveUser->getId())));
    }

    public function testUserCanShowRecordDeniesInactiveUserShowEndpointForRegularAdmin(): void
    {
        $inactiveUser = $this->createAdminUser('Inactive Endpoint User', 'inactive-show-endpoint@test.com', ['ROLE_ADMIN']);
        $inactiveUser->setIsActive(false);
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser('Regular Admin', 'regular-show-endpoint@test.com', ['ROLE_ADMIN']));
        $this->client->request('GET', "/admin/user/{$inactiveUser->getId()}");

        $this->assertResponseStatusCodeSame(403);
    }

    public function testUserCanDeleteRecordHidesCurrentUserDeleteControl(): void
    {
        $currentUser = $this->createAdminUser('Current Super', 'current-delete@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $otherUser = $this->createAdminUser('Other Admin', 'other-delete@test.com', ['ROLE_ADMIN']);

        $this->client->loginUser($currentUser);
        $crawler = $this->client->request('GET', '/admin/user');

        $this->assertResponseIsSuccessful();
        $currentRow = $crawler->filter('tbody tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'current-delete@test.com')
        );
        $otherRow = $crawler->filter('tbody tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'other-delete@test.com')
        );

        $this->assertCount(1, $currentRow);
        $this->assertCount(1, $otherRow);
        $this->assertCount(0, $currentRow->filter(sprintf('form[action="/admin/user/%d/delete"]', $currentUser->getId())));
        $this->assertCount(1, $otherRow->filter(sprintf('form[action="/admin/user/%d/delete"]', $otherUser->getId())));
    }

    public function testUserCanDeleteRecordDeniesDeletingCurrentUserEndpoint(): void
    {
        $currentUser = $this->createAdminUser('Current Super Endpoint', 'current-delete-endpoint@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $this->client->loginUser($currentUser);
        $this->client->request('GET', '/admin/user');

        $session = $this->client->getRequest()->getSession();
        $token = 'delete_current_user_token';
        $session->set('_csrf/delete.user.' . $currentUser->getId(), $token);
        $session->save();

        $this->client->request('POST', "/admin/user/{$currentUser->getId()}/delete", [
            '_token' => $token,
        ]);

        $this->assertResponseStatusCodeSame(403);
    }

    // --- Modal actions ---

    public function testModalActionFormRenderedForProduct(): void
    {
        $product = $this->createProduct('Laptop', '100.00');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product/{$product->getId()}/modal/applyDiscount");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testModalActionSubmitAppliesDiscountOnProduct(): void
    {
        $product = $this->createProduct('Laptop', '100.00');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product/{$product->getId()}/modal/applyDiscount");
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Submit')->form(['form[percent]' => '20']);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('80.00', $updated->getPrice());
        $this->assertSame('100.00', $updated->getOriginalPrice());
        $this->assertSame(20, $updated->getDiscountPercent());

        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', '100,00');
        $this->assertSelectorTextContains('body', '-20%');
        $this->assertSelectorTextContains('body', '80,00');
    }

    public function testModalActionUnknownActionReturns404(): void
    {
        $product = $this->createProduct('Laptop');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/product/{$product->getId()}/modal/nonexistent");
        $this->assertResponseStatusCodeSame(404);
    }

    public function testModalActionRequiredRoleIsEnforced(): void
    {
        $product = $this->createProduct('Restricted modal product');
        $this->client->loginUser($this->createAdminUser('Modal Admin', 'modal-admin@test.com', ['ROLE_ADMIN']));

        $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/restricted");

        $this->assertResponseStatusCodeSame(403);
    }

    public function testRowActionRequiredRoleControlsListRendering(): void
    {
        $this->createProduct('Restricted row action product');
        $this->client->loginUser($this->createAdminUser('Regular Row Admin', 'regular-row@test.com', ['ROLE_ADMIN']));

        $this->client->request('GET', '/admin/product-modal');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextNotContains('body', 'Restricted row link');

        $this->client->loginUser($this->createAdminUser('Super Row Admin', 'super-row@test.com'));
        $this->client->request('GET', '/admin/product-modal');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Restricted row link');
    }

    public function testModalActionInvalidValidationReturns422(): void
    {
        $product = $this->createProduct('Validation modal product', '100.00');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product/{$product->getId()}/modal/applyDiscount");
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Submit')->form(['form[percent]' => '']);
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(422);

        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('100.00', $updated->getPrice());
    }

    public function testModalActionDomainExceptionReturns422(): void
    {
        $product = $this->createProduct('Domain modal product', '100.00');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product/{$product->getId()}/modal/applyDiscount");
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Submit')->form(['form[percent]' => '101']);
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(422);

        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('100.00', $updated->getPrice());
    }

    public function testModalActionWithSkipRecordPermissionCheckSucceeds(): void
    {
        $product = $this->createProduct('Record denied modal product');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/product-modal/{$product->getId()}/edit");
        $this->assertResponseStatusCodeSame(403);

        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/rename");
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Submit')->form(['form[name]' => 'Renamed through modal']);
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product-modal');

        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Renamed through modal', $updated->getName());
    }

    public function testModalActionLifecycleCommitsSuccessfulHooksInOrder(): void
    {
        $product = $this->createProduct('Modal lifecycle');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/lifecycleSuccess");

        $this->client->submit($crawler->selectButton('Submit')->form());

        $this->assertResponseRedirects('/admin/product-modal');
        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Modal lifecycle:before:handle:after', $updated->getName());
    }

    public function testModalActionValidationInterruptsWithUserMessage(): void
    {
        $product = $this->createProduct('Modal interrupted');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/lifecycleInterrupted");

        $this->client->submit($crawler->selectButton('Submit')->form());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(
            ['The total must be positive.'],
            $this->client->getRequest()->getSession()->getFlashBag()->peek('error'),
        );
        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Modal interrupted', $updated->getName());
    }

    public function testModalActionTranslatesInterruptionMessage(): void
    {
        $product = $this->createProduct('Modal translated interruption');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/lifecycleTranslatedInterruption");

        $this->client->submit($crawler->selectButton('Submit')->form());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(
            ['A discount requires a positive product price.'],
            $this->client->getRequest()->getSession()->getFlashBag()->peek('error'),
        );
    }

    public function testModalBeforeInterruptionRollsBackAnInternalFlush(): void
    {
        $product = $this->createProduct('Modal before rollback');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/lifecycleBeforeInterrupted");

        $this->client->submit($crawler->selectButton('Submit')->form());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(
            ['Approval is closed.'],
            $this->client->getRequest()->getSession()->getFlashBag()->peek('error'),
        );
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Modal before rollback', $updated->getName());
    }

    public function testModalActionExceptionRollsBackAnInternalFlush(): void
    {
        $product = $this->createProduct('Modal rollback');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/lifecycleException");

        $this->client->submit($crawler->selectButton('Submit')->form());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(
            ['An unexpected error occurred. Please try again.'],
            $this->client->getRequest()->getSession()->getFlashBag()->peek('error'),
        );
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Modal rollback', $updated->getName());
    }

    public function testModalActionAfterExceptionRollsBackAnInternalFlush(): void
    {
        $product = $this->createProduct('Modal after rollback');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/lifecycleAfterException");

        $this->client->submit($crawler->selectButton('Submit')->form());

        $this->assertResponseStatusCodeSame(422);
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Modal after rollback', $updated->getName());
    }

    public function testOrderModalActionFormRendered(): void
    {
        $user = $this->createAdminUser('Order User', 'order.user@test.com');
        $order = $this->createOrder($user);
        $this->client->loginUser($this->createAdminUser('Admin2', 'admin2@test.com'));
        $this->client->request('GET', "/admin/order/{$order->getId()}/modal/cancelOrder");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testRecordActionIsAvailableOnShowPageWhenTransitionIsValid(): void
    {
        $user = $this->createAdminUser('Action Customer', 'action-customer@test.com');
        $order = $this->createOrder($user, OrderStatus::Pending);
        $this->client->loginUser($this->createAdminUser('Action Admin', 'action-admin@test.com'));

        $this->client->request('GET', "/admin/order/{$order->getId()}");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists(sprintf(
            'button[data-lumine-modal-action-url-param="/admin/order/%d/modal/cancelOrder"]',
            $order->getId(),
        ));
    }

    public function testDisabledRecordTransitionIsEnforcedByModalEndpoints(): void
    {
        $user = $this->createAdminUser('Shipped Customer', 'shipped-customer@test.com');
        $order = $this->createOrder($user, OrderStatus::Shipped);
        $this->client->loginUser($this->createAdminUser('Transition Admin', 'transition-admin@test.com'));

        $this->client->request('GET', "/admin/order/{$order->getId()}/modal/cancelOrder");
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('POST', "/admin/order/{$order->getId()}/modal/cancelOrder", [
            'form' => ['reason' => 'Invalid transition'],
        ]);
        $this->assertResponseStatusCodeSame(403);

        $this->em->clear();
        self::assertSame(OrderStatus::Shipped, $this->em->find(Order::class, $order->getId())->getStatus());
    }

    public function testOrderModalActionCancelsOrder(): void
    {
        $user = $this->createAdminUser('Order User2', 'order.user2@test.com');
        $order = $this->createOrder($user);
        $this->client->loginUser($this->createAdminUser('Admin3', 'admin3@test.com'));
        $crawler = $this->client->request('GET', "/admin/order/{$order->getId()}/modal/cancelOrder");
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Submit')->form(['form[reason]' => 'Client request']);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/order');

        $this->em->clear();
        $updated = $this->em->getRepository(Order::class)->find($order->getId());
        $this->assertSame(OrderStatus::Cancelled, $updated->getStatus());
        $this->assertSame('Client request', $updated->getCancelledReason());
    }

    public function testOrderModalActionAlreadyCancelledIsRejectedBeforeFormHandling(): void
    {
        $user = $this->createAdminUser('Order User3', 'order.user3@test.com');
        $order = $this->createOrder($user);
        $order->cancel('Première annulation');
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser('Admin4', 'admin4@test.com'));
        $this->client->request('GET', "/admin/order/{$order->getId()}/modal/cancelOrder");
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('POST', "/admin/order/{$order->getId()}/modal/cancelOrder", [
            'form' => ['reason' => 'Deuxième tentative'],
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    // --- BKL-122: Inline modal CRUD ---

    public function testModalCrudFormCreateReturns200(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin', 'modal-crud-create-form@test.com'));
        $this->client->request('GET', '/admin/inline-modal-tag/inline-modal/create');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('turbo-frame#lumine-modal-crud-frame');
        $this->assertSelectorExists('form');
    }

    public function testModalCrudSubmitCreateRedirects(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin', 'modal-crud-submit-create@test.com'));
        $crawler = $this->client->request('GET', '/admin/inline-modal-tag/inline-modal/create');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Save')->form(['form[name]' => 'InlineTag']);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/inline-modal-tag');

        $this->em->clear();
        $tag = $this->em->getRepository(Tag::class)->findOneBy(['name' => 'InlineTag']);
        $this->assertNotNull($tag);
    }

    public function testModalCrudSubmitCreateInvalidReturns422(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin', 'modal-crud-submit-invalid@test.com'));
        $crawler = $this->client->request('GET', '/admin/inline-modal-tag/inline-modal/create');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Save')->form(['form[name]' => '']);
        $this->client->submit($form);
        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorExists('turbo-frame#lumine-modal-crud-frame');
    }

    public function testModalCrudFormEditReturns200(): void
    {
        $tag = $this->createTag('EditableTag');
        $this->client->loginUser($this->createAdminUser('Admin', 'modal-crud-edit-form@test.com'));
        $this->client->request('GET', "/admin/inline-modal-tag/inline-modal/edit/{$tag->getId()}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('turbo-frame#lumine-modal-crud-frame');
        $this->assertSelectorExists('form');
    }

    public function testModalCrudSubmitEditRedirects(): void
    {
        $tag = $this->createTag('OldInlineTag');
        $this->client->loginUser($this->createAdminUser('Admin', 'modal-crud-submit-edit@test.com'));
        $crawler = $this->client->request('GET', "/admin/inline-modal-tag/inline-modal/edit/{$tag->getId()}");
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Save')->form(['form[name]' => 'UpdatedInlineTag']);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/inline-modal-tag');

        $this->em->clear();
        $updated = $this->em->getRepository(Tag::class)->find($tag->getId());
        $this->assertSame('UpdatedInlineTag', $updated->getName());
    }

    public function testModalCrudFormCreateDenied403(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin', 'modal-crud-denied@test.com'));
        $this->client->request('GET', '/admin/inline-modal-no-create-tag/inline-modal/create');
        $this->assertResponseStatusCodeSame(403);
    }

    // --- B5-03/D4-04: ImportAction ---

    public function testImportPageIsAccessible(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/user/import');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[type="file"][name="csv_file"]');
    }

    public function testImportPageReturns403ForResourceWithoutImportAction(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product/import');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testImportRequiresAuthentication(): void
    {
        $this->client->request('GET', '/admin/user/import');
        $this->assertResponseRedirects();
    }

    public function testImportCsvCreatesUsers(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/user/import');
        $token = $crawler->filter('input[name="_token"]')->attr('value');

        $tmpFile = tempnam(sys_get_temp_dir(), 'import_test_') . '.csv';
        file_put_contents($tmpFile, "name,email,roles\nAlice Import,alice@import.test,ROLE_USER\nBob Import,bob@import.test,ROLE_ADMIN\n");

        $file = new UploadedFile($tmpFile, 'users.csv', 'text/csv', null, true);
        $this->client->request('POST', '/admin/user/import', ['_token' => $token], ['csv_file' => $file]);

        $this->assertResponseIsSuccessful();

        $this->em->clear();
        $alice = $this->em->getRepository(User::class)->findOneBy(['email' => 'alice@import.test']);
        $bob   = $this->em->getRepository(User::class)->findOneBy(['email' => 'bob@import.test']);
        $this->assertNotNull($alice);
        $this->assertNotNull($bob);
        $this->assertSame('Alice Import', $alice->getName());

        @unlink($tmpFile);
    }

    public function testImportCsvWithInvalidRowsShowsErrors(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/user/import');
        $token = $crawler->filter('input[name="_token"]')->attr('value');

        $tmpFile = tempnam(sys_get_temp_dir(), 'import_test_') . '.csv';
        file_put_contents($tmpFile, "name,email,roles\n,bad-email,\nValid Name,valid@import.test,\n");

        $file = new UploadedFile($tmpFile, 'users.csv', 'text/csv', null, true);
        $this->client->request('POST', '/admin/user/import', ['_token' => $token], ['csv_file' => $file]);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('ul.list-disc li', 'Line 2: Columns "name" and "email" are required.');

        $this->em->clear();
        $valid = $this->em->getRepository(User::class)->findOneBy(['email' => 'valid@import.test']);
        $this->assertNotNull($valid, 'Valid row should still be imported');

        @unlink($tmpFile);
    }

    public function testImportCsvTranslatesParameterizedRowErrorsInFrench(): void
    {
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', 'fr');
        $this->client->loginUser($this->createAdminUser());

        $this->submitImportCsv('user', "name,email,roles\nInvalid Email,bad-email,\n");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('ul.list-disc li', 'Ligne 2 : Adresse e-mail invalide : « bad-email ».');
    }

    public function testImportCsvWithMissingColumnsConfigurationShowsError(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $content = $this->submitImportCsv('user-import-broken', "name,email\nBroken,broken@test.com\n");

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('ImportAction is not properly configured', $content);
    }

    public function testImportCsvShowsBatchFlushErrors(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $content = $this->submitImportCsv(
            'user-import-batch-failing',
            "name,email\nBatch One,duplicate-batch@test.com\nBatch Two,duplicate-batch@test.com\n"
        );

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Batch flush failed', $content);
    }

    public function testImportCsvShowsFinalFlushErrors(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $content = $this->submitImportCsv(
            'user-import-final-failing',
            "name,email\nFinal One,duplicate-final@test.com\nFinal Two,duplicate-final@test.com\n"
        );

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Final flush failed', $content);
        // BKL-067: success must not be reported when the only flush failed
        $this->assertStringContainsString('0 row(s) imported', $content);
        $this->em->clear();
        $this->assertNull($this->em->getRepository(User::class)->findOneBy(['email' => 'duplicate-final@test.com']));
    }

    public function testImportCsvStopsAfterBatchFlushFailureAndDoesNotCountSuccess(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $content = $this->submitImportCsv(
            'user-import-batch-failing',
            "name,email\nBatch One,duplicate-batch@test.com\nBatch Two,duplicate-batch@test.com\nBatch Three,batch-three@test.com\n"
        );

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Batch flush failed', $content);
        $this->assertStringContainsString('Import stopped', $content);

        // The row after the failing batch must not have been processed at all.
        $this->em->clear();
        $this->assertNull($this->em->getRepository(User::class)->findOneBy(['email' => 'batch-three@test.com']));
    }

    public function testImportCsvCapsErrorsAndReportsRemainingCount(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $rows = "name,email\n";
        for ($i = 1; $i <= 105; ++$i) {
            $rows .= sprintf("Row %d,row%d@test.com\n", $i, $i);
        }

        $content = $this->submitImportCsv('user-import-always-error', $rows);

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Line 101', $content);
        $this->assertStringNotContainsString('Line 102', $content);
        $this->assertStringContainsString('+5 more errors not shown.', $content);
    }

    public function testImportCsvWithCustomSeparatorCreatesUsers(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin Semicolon', 'admin-semicolon@test.com'));

        $content = $this->submitImportCsv(
            'user-import-semicolon',
            "name;email\nAlice Semi;alice-semi@import.test\nBob Semi;bob-semi@import.test\n"
        );

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('2 row(s) imported', $content);

        $this->em->clear();
        $this->assertNotNull($this->em->getRepository(User::class)->findOneBy(['email' => 'alice-semi@import.test']));
        $this->assertNotNull($this->em->getRepository(User::class)->findOneBy(['email' => 'bob-semi@import.test']));
    }

    public function testImportCsvWithColumnMappingCreatesUsers(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin Mapping', 'admin-mapping@test.com'));

        $content = $this->submitImportCsv(
            'user-import-column-mapping',
            "Nom,Courriel,ExtraColumn\nAlice Mapped,alice-mapped@import.test,ignored\nBob Mapped,bob-mapped@import.test,ignored\n"
        );

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('2 row(s) imported', $content);

        $this->em->clear();
        $alice = $this->em->getRepository(User::class)->findOneBy(['email' => 'alice-mapped@import.test']);
        $this->assertNotNull($alice);
        $this->assertSame('Alice Mapped', $alice->getName());
    }

    public function testImportCsvDryRunDoesNotPersistData(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin DryRun', 'admin-dryrun@test.com'));

        $content = $this->submitImportCsv(
            'user-import-dry-run',
            "name,email\nAlice DryRun,alice-dryrun@import.test\nBob DryRun,bob-dryrun@import.test\n"
        );

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('2 row(s) imported', $content);
        $this->assertStringContainsString('Dry run', $content);

        // No data must be persisted in dry-run mode
        $this->em->clear();
        $this->assertNull($this->em->getRepository(User::class)->findOneBy(['email' => 'alice-dryrun@import.test']));
        $this->assertNull($this->em->getRepository(User::class)->findOneBy(['email' => 'bob-dryrun@import.test']));
    }

    // --- Order resource ---

    public function testOrderResourceListIsAccessible(): void
    {
        $admin = $this->createAdminUser();
        $this->createOrder($admin, OrderStatus::Pending);
        $this->createOrder($admin, OrderStatus::Confirmed);
        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin/order');
        $this->assertResponseIsSuccessful();
    }

    public function testOrderResourcePendingTabOnlyShowsPendingOrders(): void
    {
        $admin = $this->createAdminUser('Tab Admin', 'tab-admin@test.com');
        $this->createOrder($admin, OrderStatus::Pending);
        $this->createOrder($admin, OrderStatus::Confirmed);
        $this->createOrder($admin, OrderStatus::Shipped);
        $this->createOrder($admin, OrderStatus::Delivered);
        $this->createOrder($admin, OrderStatus::Cancelled);

        $this->client->loginUser($admin);
        $crawler = $this->client->request('GET', '/admin/order?tab=pending');

        $this->assertResponseIsSuccessful();
        $rows = $crawler->filter('tbody tr');
        $this->assertCount(1, $rows);
        $this->assertStringContainsString('En attente', $rows->text());
    }

    public function testOrderResourceListDisplaysStatusBadgeIcon(): void
    {
        $admin = $this->createAdminUser();
        $this->createOrder($admin, OrderStatus::Pending);
        $this->client->loginUser($admin);
        $crawler = $this->client->request('GET', '/admin/order');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.badge-yellow svg');
    }

    public function testOrderResourceShowDisplaysRelationManager(): void
    {
        $admin = $this->createAdminUser('Marie Dupont');
        $product = $this->createProduct('Clavier mecanique');
        $product->setCoverImage('keyboard-cover.png');
        $order = $this->createOrder($admin, OrderStatus::Pending);
        $this->createOrderItem($order, 2, '15.00', $product);
        $this->em->flush();
        $orderId = $order->getId();
        $this->em->clear();

        $this->client->loginUser($admin);
        $this->client->request('GET', "/admin/order/{$orderId}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('table');
        $this->assertSelectorTextContains('h1', sprintf('Commande #%d', $orderId));
        $this->assertSelectorTextContains('body', 'Marie Dupont');
        $this->assertSelectorTextContains('body', 'Clavier mecanique');
        $this->assertSelectorExists('#relation-items img[src="/uploads/images/products/keyboard-cover.png"]');
        $this->assertSelectorTextNotContains('body', 'Proxies\\__CG__\\App\\Entity\\User');
        $this->assertSelectorTextNotContains('body', 'Proxies\\__CG__\\App\\Entity\\Product');
    }

    // --- Helpers ---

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

    private function createProduct(string $name = 'Test Product', string $price = '9.99', bool $inStock = true): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setPrice($price)
            ->setInStock($inStock);
        $this->em->persist($product);
        $this->em->flush();
        return $product;
    }

    private function createArticle(string $title): Article
    {
        $article = (new Article())->setTitle($title);
        $this->em->persist($article);
        $this->em->flush();
        return $article;
    }

    private function createValidPng(): string
    {
        $path = sys_get_temp_dir() . '/lumine_functional_png_' . uniqid('', true) . '.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        return $path;
    }

    private function createArticleWithSlug(string $title, string $slug): Article
    {
        $article = (new Article())->setTitle($title)->setSlug($slug);
        $this->em->persist($article);
        $this->em->flush();
        return $article;
    }

    private function createNote(string $title): Note
    {
        $note = (new Note())->setTitle($title);
        $this->em->persist($note);
        $this->em->flush();
        return $note;
    }

    private function createCategory(string $name): Category
    {
        $cat = (new Category())->setName($name);
        $this->em->persist($cat);
        $this->em->flush();
        return $cat;
    }

    private function createTag(string $name): Tag
    {
        $tag = (new Tag())->setName($name);
        $this->em->persist($tag);
        $this->em->flush();
        return $tag;
    }

    private function createOrder(User $customer, OrderStatus $status = OrderStatus::Pending): Order
    {
        $order = (new Order())->setCustomer($customer)->setStatus($status);
        $this->em->persist($order);
        $this->em->flush();
        return $order;
    }

    private function createOrderItem(Order $order, int $quantity = 1, string $unitPrice = '10.00', ?Product $product = null): OrderItem
    {
        $item = (new OrderItem())
            ->setOrder($order)
            ->setQuantity($quantity)
            ->setUnitPrice($unitPrice);

        if ($product !== null) {
            $item->setProduct($product);
        }

        $this->em->persist($item);
        $this->em->flush();
        return $item;
    }

    private function createComment(Article $article, string $author = 'Alice', string $content = 'Hello'): Comment
    {
        $comment = (new Comment())
            ->setAuthor($author)
            ->setContent($content)
            ->setArticle($article);
        $this->em->persist($comment);
        $this->em->flush();
        $this->em->clear();
        return $comment;
    }

    private function submitImportCsv(string $resourceSlug, string $csv): string
    {
        $crawler = $this->client->request('GET', sprintf('/admin/%s/import', $resourceSlug));
        $token = $crawler->filter('input[name="_token"]')->attr('value');

        $tmpFile = tempnam(sys_get_temp_dir(), 'import_test_') . '.csv';
        file_put_contents($tmpFile, $csv);

        try {
            $file = new UploadedFile($tmpFile, 'users.csv', 'text/csv', null, true);
            $this->client->request('POST', sprintf('/admin/%s/import', $resourceSlug), ['_token' => $token], ['csv_file' => $file]);

            return (string) $this->client->getResponse()->getContent();
        } finally {
            @unlink($tmpFile);
        }
    }

    // --- RelationManager (B6-01) ---

    public function testArticleShowRendersCommentsPanel(): void
    {
        $article = $this->createArticle('Article With Comments');
        $comment = $this->createComment($article, 'Alice', 'Hello');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article/{$article->getId()}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#relation-comments');
        $this->assertSelectorTextContains('body', $comment->getAuthor());
    }

    public function testRelationListPageRendersWhenDedicatedPageEnabled(): void
    {
        $article = $this->createArticle('Article With Dedicated Comments');
        $this->createComment($article, 'ListAuthor', 'Listed comment');
        $this->client->loginUser($this->createAdminUser('RelListAdmin', 'rel-list-admin@test.com'));

        $this->client->request('GET', "/admin/article/{$article->getId()}/relation/comments");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Comments');
        $this->assertSelectorExists('a[href*="/relation/comments/new"]');
    }

    public function testRelationListReturns404WhenDedicatedPageDisabled(): void
    {
        $article = $this->createArticle('Article For Restricted Parent Relation');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article-restricted-parent/{$article->getId()}/relation/comments");
        $this->assertResponseStatusCodeSame(404);
    }

    public function testRelationListWithoutPermissionIsForbidden(): void
    {
        $article = $this->createArticle('Forbidden Relation List Article');
        $unprivileged = $this->createAdminUser('Unprivileged', 'unprivileged-rel-list@test.com', ['ROLE_USER']);

        $this->client->loginUser($unprivileged);
        $this->client->request('GET', "/admin/article/{$article->getId()}/relation/comments");
        $this->assertResponseStatusCodeSame(403);
    }

    public function testRelationNewFormRenders(): void
    {
        $article = $this->createArticle('Article For Relation');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article/{$article->getId()}/relation/comments/new");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertSelectorNotExists('input[name="form[author]"]');
    }

    /**
     * BKL-135: GET on relationNew must not add() the child to the parent collection.
     * If add() happened on GET, the UnitOfWork would mark the parent's collection
     * as dirty and a subsequent flush() elsewhere in the request would persist an
     * incomplete child entity.
     */
    public function testRelationNewGetDoesNotMutateParentCollection(): void
    {
        $article = $this->createArticle('Article No Mutation On GET');
        $articleId = $article->getId();
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article/{$articleId}/relation/comments/new");
        $this->assertResponseIsSuccessful();

        // After a GET, the article should still have zero comments.
        $this->em->clear();
        $fresh = $this->em->getRepository(Article::class)->find($articleId);
        $this->assertNotNull($fresh);
        $this->assertCount(0, $fresh->getComments(), 'GET on relationNew must not persist a child to the parent collection.');
    }

    public function testRelationCreate(): void
    {
        $article = $this->createArticle('Article For Create');
        $this->client->loginUser($this->createAdminUser('Current Admin'));

        $crawler = $this->client->request('GET', "/admin/article/{$article->getId()}/relation/comments/new");
        $form = $crawler->selectButton('Create')->form([
            'form[content]' => 'Test content',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects("/admin/article/{$article->getId()}#relation-comments");

        $this->em->clear();
        $comment = $this->em->getRepository(Comment::class)->findOneBy(['author' => 'Current Admin']);
        $this->assertNotNull($comment);
        $this->assertSame($article->getId(), $comment->getArticle()?->getId());
    }

    public function testRelationEditUpdates(): void
    {
        $article = $this->createArticle('Article For Edit');
        $comment = $this->createComment($article, 'Original Author', 'Original content');
        $commentId = $comment->getId();
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/article/{$article->getId()}/relation/comments/{$commentId}/edit");
        $form = $crawler->selectButton('Save')->form([
            'form[content]' => 'New content',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects("/admin/article/{$article->getId()}#relation-comments");

        $this->em->clear();
        $updated = $this->em->getRepository(Comment::class)->find($commentId);
        $this->assertSame('Original Author', $updated->getAuthor());
        $this->assertSame('New content', $updated->getContent());
    }

    public function testRelationDelete(): void
    {
        $article = $this->createArticle('Article For Delete');
        $comment = $this->createComment($article, 'To Delete', 'Bye');
        $commentId = $comment->getId();
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/article/{$article->getId()}");
        $token = $crawler->filter('form[id="rel-del-comments-' . $commentId . '"] input[name="_token"]')->attr('value');

        $this->client->request('POST', "/admin/article/{$article->getId()}/relation/comments/{$commentId}/delete", [
            '_token' => $token,
        ]);
        $this->assertResponseRedirects("/admin/article/{$article->getId()}");

        $this->em->clear();
        $this->assertNull($this->em->getRepository(Comment::class)->find($commentId));
    }

    public function testRelationDeleteInvalidCsrfReturns403(): void
    {
        $article = $this->createArticle('Article For Bad CSRF');
        $comment = $this->createComment($article, 'Alice', 'Hello');
        $commentId = $comment->getId();
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('POST', "/admin/article/{$article->getId()}/relation/comments/{$commentId}/delete", [
            '_token' => 'bad-token',
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testRelationNewDoesNotExposeMappedByField(): void
    {
        $article = $this->createArticle('Article For Hidden Parent Field');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article/{$article->getId()}/relation/comments/new");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('select[name="form[article]"]');
    }

    public function testRelationEditRejectsChildFromAnotherParent(): void
    {
        $firstArticle = $this->createArticle('First Article');
        $secondArticle = $this->createArticle('Second Article');
        $comment = $this->createComment($secondArticle, 'Wrong Parent', 'Cross parent edit');
        $firstArticleId = $firstArticle->getId();
        $commentId = $comment->getId();
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article/{$firstArticleId}/relation/comments/{$commentId}/edit");

        $this->assertResponseStatusCodeSame(404);
    }

    public function testRelationDeleteRejectsChildFromAnotherParentBeforeCsrf(): void
    {
        $firstArticle = $this->createArticle('First Article For Delete');
        $secondArticle = $this->createArticle('Second Article For Delete');
        $comment = $this->createComment($secondArticle, 'Wrong Parent', 'Cross parent delete');
        $firstArticleId = $firstArticle->getId();
        $commentId = $comment->getId();
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('POST', "/admin/article/{$firstArticleId}/relation/comments/{$commentId}/delete", [
            '_token' => 'bad-token',
        ]);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testRelationManagerRejectsExposedMappedByField(): void
    {
        $article = $this->createArticle('Article With Exposed Parent Field');
        $this->client->loginUser($this->createAdminUser());
        $this->client->catchExceptions(false);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('must not expose the mapped-by field "article"');

        $this->client->request('GET', "/admin/article-mapped-by-relation/{$article->getId()}/relation/comments/new");
    }

    public function testRelationManagerRejectsUnknownAssociation(): void
    {
        $article = $this->createArticle('Article With Broken Relation Manager');
        $this->client->loginUser($this->createAdminUser());
        $this->client->catchExceptions(false);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('references unknown association "missingComments"');

        $this->client->request('GET', "/admin/article-broken-relation/{$article->getId()}");
    }

    // --- BKL-103: Relation managers on edit page ---

    public function testArticleEditRendersRelationManagers(): void
    {
        $article = $this->createArticle('Article Edit With Comments');
        $comment = $this->createComment($article, 'EditAuthor', 'Edit page comment');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article/{$article->getId()}/edit");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#relation-comments');
        $this->assertSelectorTextContains('body', $comment->getAuthor());
    }

    public function testArticleEditRendersNoRelationManagersWhenNoneConfigured(): void
    {
        $product = $this->createProduct('Product Without Relations');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/product/{$product->getId()}/edit");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(0, '[id^="relation-"]');
    }

    public function testRelationNewFromEditPageRedirectsToEdit(): void
    {
        $article = $this->createArticle('Article Relation New From Edit');
        $this->client->loginUser($this->createAdminUser('New Edit Admin'));

        $crawler = $this->client->request(
            'GET',
            "/admin/article/{$article->getId()}/relation/comments/new?returnPage=edit"
        );
        $form = $crawler->selectButton('Create')->form([
            'form[content]' => 'Created from edit page',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects("/admin/article/{$article->getId()}/edit#relation-comments");
    }

    public function testRelationEditFromEditPageRedirectsToEdit(): void
    {
        $article = $this->createArticle('Article Relation Edit From Edit');
        $comment = $this->createComment($article, 'Charlie', 'Original');
        $commentId = $comment->getId();
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request(
            'GET',
            "/admin/article/{$article->getId()}/relation/comments/{$commentId}/edit?returnPage=edit"
        );
        $form = $crawler->selectButton('Save')->form([
            'form[content]' => 'Updated from edit page',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects("/admin/article/{$article->getId()}/edit#relation-comments");
    }

    public function testRelationDeleteFromEditPageRedirectsToEdit(): void
    {
        $article = $this->createArticle('Article Relation Delete From Edit');
        $comment = $this->createComment($article, 'Dave', 'To be deleted from edit');
        $commentId = $comment->getId();
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/article/{$article->getId()}/edit");
        $token = $crawler->filter('form[id="rel-del-comments-' . $commentId . '"] input[name="_token"]')->attr('value');

        $this->client->request(
            'POST',
            "/admin/article/{$article->getId()}/relation/comments/{$commentId}/delete?returnPage=edit",
            ['_token' => $token]
        );
        $this->assertResponseRedirects("/admin/article/{$article->getId()}/edit");

        $this->em->clear();
        $this->assertNull($this->em->getRepository(Comment::class)->find($commentId));
    }

    // --- BKL-056: i18n, dark mode, Stimulus ---

    public function testDashboardRendersEnglishTranslationsByDefault(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
        // 'nav.dashboard' in EN = 'Dashboard'
        $this->assertSelectorTextContains('body', 'Dashboard');
        // 'nav.logout' in EN = 'Logout'
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Logout', $content);
    }

    public function testDashboardRendersFrenchTranslationsWithAcceptLanguageHeader(): void
    {
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', 'fr');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
        // The default dashboard (AppDashboard) now uses a custom title 'E-commerce', not the bundle key.
        // Verify French translations are active via 'nav.dashboards' sidebar header and 'nav.logout'.
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Tableaux de bord', $content);
        // 'nav.logout' in FR = 'Déconnexion'
        $this->assertStringContainsString('Déconnexion', $content);
        // Reset to avoid polluting next tests
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', '');
    }

    public function testDashboardLocaleSwitcherPersistsSelectedLocale(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('select[name="locale"]');

        $form = $crawler->filter('form[action="/admin/_locale"]')->form([
            'locale' => 'fr',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin');

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        // The default dashboard uses a custom title; verify FR locale via sidebar section header.
        $this->assertSelectorTextContains('body', 'Tableaux de bord');
        $this->assertSelectorExists('html[lang="fr"]');
        $this->assertSelectorExists('select[name="locale"] option[value="fr"][selected]');
    }

    public function testStimulusFormLabelsRenderEnglishTranslationsByDefault(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/article/new');
        $this->assertResponseIsSuccessful();

        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('data-lumine-tags-remove-label-value="Remove __tag__"', $content);
        $this->assertStringContainsString('placeholder="Add a tag…"', $content);

        $richTextLabels = json_decode(
            (string) $crawler->filter('[data-controller="lumine-rich-text"]')->attr('data-lumine-rich-text-labels-value'),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        self::assertSame('Bold', $richTextLabels['bold']);
        self::assertSame('Numbered list', $richTextLabels['insertOrderedList']);
    }

    public function testStimulusFormLabelsRenderFrenchTranslations(): void
    {
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', 'fr');
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/article/new');
        $this->assertResponseIsSuccessful();

        $content = (string) $this->client->getResponse()->getContent();

        $this->assertStringContainsString('data-lumine-tags-remove-label-value="Supprimer __tag__"', $content);
        $this->assertStringContainsString('placeholder="Ajouter un tag…"', $content);

        $richTextLabels = json_decode(
            (string) $crawler->filter('[data-controller="lumine-rich-text"]')->attr('data-lumine-rich-text-labels-value'),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        self::assertSame('Gras', $richTextLabels['bold']);
        self::assertSame('Liste numérotée', $richTextLabels['insertOrderedList']);
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', '');
    }

    public function testDarkModeConfigFalseRendersDefaultDarkFalseInScript(): void
    {
        // Config has dark_mode: false — the layout must embed `defaultDark = false`
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('var defaultDark = false;', $content);
        $this->assertStringNotContainsString('var defaultDark = true;', $content);
    }

    public function testBodyExposesLumineStimulusControllerAttributes(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
        // body carries lumine-modal-action, lumine-confirm-modal, lumine-layout
        $this->assertSelectorExists('body[data-controller]');
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('lumine-modal-action', $content);
        $this->assertStringContainsString('lumine-layout', $content);
        $this->assertStringContainsString('lumine-confirm-modal', $content);
        // importmap must declare the Stimulus runtime
        // Verified by asserting the importmap script tag is present
        $this->assertSelectorExists('script[type="importmap"]');
        $this->assertStringContainsString('@hotwired/turbo', $content);
        $modalDialogClass = $this->client->getCrawler()
            ->filter('dialog[data-lumine-modal-action-target="dialog"]')
            ->attr('class');
        $this->assertStringContainsString('m-auto', (string) $modalDialogClass);
    }

    public function testArticleShowBySlug(): void
    {
        $slug = 'my-slug-show';
        $this->createArticleWithSlug('Slug Show Article', $slug);
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article/{$slug}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Slug Show Article');
    }

    public function testArticleEditBySlug(): void
    {
        $slug = 'my-slug-edit';
        $this->createArticleWithSlug('Slug Edit Article', $slug);
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article/{$slug}/edit");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testArticleDeleteBySlug(): void
    {
        $slug = 'my-slug-delete';
        $article = $this->createArticleWithSlug('Slug Delete Article', $slug);
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article');

        $token = 'test_delete_slug_token';
        $session = $this->client->getRequest()->getSession();
        $session->set('_csrf/delete.article.' . $slug, $token);
        $session->save();

        $this->client->request('POST', "/admin/article/{$slug}/delete", [
            '_token' => $token,
        ]);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $found = $this->em->getRepository(Article::class)->find($article->getId());
        $this->assertNotNull($found);
        $this->assertNotNull($found->getDeletedAt());
    }

    public function testArticleRestoreBySlug(): void
    {
        $slug = 'my-slug-restore';
        $article = $this->createArticleWithSlug('Slug Restore Article', $slug);
        $article->setDeletedAt(new \DateTimeImmutable());
        $this->em->flush();
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article');

        $token = 'test_restore_slug_token';
        $session = $this->client->getRequest()->getSession();
        $session->set('_csrf/restore.article.' . $slug, $token);
        $session->save();

        $this->client->request('POST', "/admin/article/{$slug}/restore", [
            '_token' => $token,
        ]);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $found = $this->em->getRepository(Article::class)->find($article->getId());
        $this->assertNotNull($found);
        $this->assertNull($found->getDeletedAt());
    }

// --- BKL-060: deletedAt fallback (no SoftDeletableInterface) ---

    public function testFallbackDeletedAtSoftDeleteSetsDeletedAt(): void
    {
        $note = $this->createNote('Note test soft-delete');
        $id = $note->getId();
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/note/{$id}/edit");
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/note');

        $this->em->clear();
        $found = $this->em->find(Note::class, $id);
        $this->assertNotNull($found, 'Entity must still exist after soft delete');
        $this->assertNotNull($found->getDeletedAt(), 'deletedAt must be set after soft delete');
    }

    public function testFallbackDeletedAtExcludedByDefault(): void
    {
        $note = $this->createNote('Note exclusion test');
        $note->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/note');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextNotContains('body', 'Note exclusion test');
    }

    public function testFallbackDeletedAtActiveNoteIsShown(): void
    {
        $this->createNote('Note active visible');

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/note');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Note active visible');
    }

    public function testFallbackDeletedAtRestoreResetsDeletedAt(): void
    {
        $note = $this->createNote('Note to restore');
        $note->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();
        $id = $note->getId();

        $this->client->loginUser($this->createAdminUser());
        // Establish session with a GET request
        $this->client->request('GET', '/admin/note');

        // Inject a CSRF token directly into the session with the expected key
        $session = $this->client->getRequest()->getSession();
        $token = 'test_note_restore_csrf_token';
        $session->set('_csrf/restore.note.' . $id, $token);
        $session->save();

        $this->client->request('POST', "/admin/note/{$id}/restore", [
            '_token' => $token,
        ]);
        $this->assertResponseRedirects('/admin/note');

        $this->em->clear();
        $found = $this->em->find(Note::class, $id);
        $this->assertNotNull($found);
        $this->assertNull($found->getDeletedAt(), 'deletedAt must be null after restore');
    }

    public function testFallbackDeletedAtShowDeletedTogglePresent(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/note');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-show-deleted]');
    }

    public function testFallbackDeletedAtShowDeletedRevealsDeletedNote(): void
    {
        $note = $this->createNote('Note show-deleted reveal');
        $note->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/note?showDeleted=1');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Note show-deleted reveal');
    }

// --- BKL-062: Permission gaps bulk/modal/relation ---

    // BUG-05: BulkDelete resource-level canDelete() gate

    public function testBulkDeleteBlockedByCanDeleteResourceLevel(): void
    {
        $product = $this->createProduct('Locked Bulk Product');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('POST', '/admin/product-bulk-locked/bulk/bulk_delete', [
            '_token' => 'role-check-before-csrf',
            'ids' => [(string) $product->getId()],
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testBulkDeleteSkipsEntitiesRefusedByCanDeleteRecord(): void
    {
        $protected = $this->createProduct('Protected BKL062');
        $normal = $this->createProduct('Normal BKL062');

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product-bulk-restricted');
        $this->assertResponseIsSuccessful();

        $token = $crawler->filter('form[action*="/bulk/bulk_delete"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/admin/product-bulk-restricted/bulk/bulk_delete', [
            '_token' => $token,
            'ids' => [(string) $protected->getId(), (string) $normal->getId()],
        ]);
        $this->assertResponseRedirects();

        $this->em->clear();
        $this->assertNotNull($this->em->getRepository(Product::class)->find($protected->getId()), 'Protected product must not be deleted');
        $this->assertNull($this->em->getRepository(Product::class)->find($normal->getId()), 'Normal product must be deleted');
    }

    // BUG-06: Relation routes canEditRecord($parent) gate

    public function testRelationNewBlockedWhenParentCanEditRecordDenied(): void
    {
        $article = $this->createArticle('Restricted Parent Article');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article-restricted-parent/{$article->getId()}/relation/comments/new");
        $this->assertResponseStatusCodeSame(403);
    }

    public function testRelationEditBlockedByCanEditRecordOnParent(): void
    {
        $article = $this->createArticle('Restricted Parent Article Edit');
        $comment = $this->createComment($article, 'Author BKL062', 'Content BKL062');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/article-restricted-parent/{$article->getId()}/relation/comments/{$comment->getId()}/edit");
        $this->assertResponseStatusCodeSame(403);
    }

    public function testRelationDeleteBlockedByCanEditRecordOnParent(): void
    {
        $article = $this->createArticle('Restricted Parent Article Delete');
        $comment = $this->createComment($article, 'Author BKL062 Del', 'Content BKL062 Del');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('POST', "/admin/article-restricted-parent/{$article->getId()}/relation/comments/{$comment->getId()}/delete", [
            '_token' => 'role-check-before-csrf',
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    // BUG-07: Modal action canEditRecord($entity) gate

    public function testModalActionFormBlockedByCanEditRecord(): void
    {
        $product = $this->createProduct('Modal Blocked Product');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/permissionBlocked");
        $this->assertResponseStatusCodeSame(403);
    }

    public function testModalActionSubmitBlockedByCanEditRecord(): void
    {
        $product = $this->createProduct('Modal Submit Blocked Product');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('POST', "/admin/product-modal/{$product->getId()}/modal/permissionBlocked", [
            'form' => ['name' => 'New Name'],
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    // --- BKL-098: Modal action enrichments ---

    public function testModalActionSlideOverFlagIsTrue(): void
    {
        $action = ModalAction::make('x')->slideOver();
        $this->assertTrue($action->isSlideOver());
    }

    public function testModalActionCenteredFlagIsFalse(): void
    {
        $action = ModalAction::make('x');
        $this->assertFalse($action->isSlideOver());
    }

    public function testModalActionHeaderMetadataGetters(): void
    {
        $action = ModalAction::make('x')
            ->setModalIcon('truck')
            ->setModalColor('green')
            ->setModalHeading('Ship order')
            ->setModalDescription('Mark as shipped');

        $this->assertSame('truck', $action->getModalIcon());
        $this->assertSame('green', $action->getModalColor());
        $this->assertSame('Ship order', $action->getModalHeading());
        $this->assertSame('Mark as shipped', $action->getModalDescription());
    }

    public function testSecondaryActionDispatchesSeparateHandler(): void
    {
        $product = $this->createProduct('Secondary Action Product');
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/shipAndNotify");
        $this->assertResponseIsSuccessful();

        $token = $crawler->filter('input[name="form[_token]"]')->attr('value');

        $this->client->request('POST', "/admin/product-modal/{$product->getId()}/modal/shipAndNotify", [
            'form' => ['name' => 'MyProduct', '_token' => $token],
            '_secondary_action' => 'notifyOnly',
        ]);
        $this->assertResponseRedirects('/admin/product-modal');

        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertNotNull($updated);
        $this->assertStringStartsWith('notified:', $updated->getName());
    }

    public function testPrimaryActionDispatchedWhenSecondaryIsEmpty(): void
    {
        $product = $this->createProduct('Primary Action Product');
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/shipAndNotify");
        $this->assertResponseIsSuccessful();

        $token = $crawler->filter('input[name="form[_token]"]')->attr('value');

        $this->client->request('POST', "/admin/product-modal/{$product->getId()}/modal/shipAndNotify", [
            'form' => ['name' => 'MyProduct', '_token' => $token],
            '_secondary_action' => '',
        ]);
        $this->assertResponseRedirects('/admin/product-modal');

        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertNotNull($updated);
        $this->assertStringStartsWith('shipped:', $updated->getName());
    }

    public function testSecondaryActionDomainExceptionReturns422(): void
    {
        $product = $this->createProduct('Fail Secondary Product');
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/failSecondary");
        $this->assertResponseIsSuccessful();

        $token = $crawler->filter('input[name="form[_token]"]')->attr('value');

        $this->client->request('POST', "/admin/product-modal/{$product->getId()}/modal/failSecondary", [
            'form' => ['name' => 'test', '_token' => $token],
            '_secondary_action' => 'throwLogic',
        ]);
        $this->assertResponseStatusCodeSame(422);
    }

    public function testSlideOverModalFormRendered(): void
    {
        $product = $this->createProduct('Slide Over Product');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/slideOverRename");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testModalActionCsrfInvalidReturnsFormError(): void
    {
        $product = $this->createProduct('CSRF Test Product');
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', "/admin/product-modal/{$product->getId()}/modal/rename");
        $this->assertResponseIsSuccessful();

        $this->client->request('POST', "/admin/product-modal/{$product->getId()}/modal/rename", [
            'form' => ['name' => 'Tampered Name', '_token' => 'invalid_token'],
        ]);
        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorExists('[data-form-error]');
    }

// --- BKL-059: Default resource metadata fallbacks ---

    // --- BKL-084: Configurable post-submit redirections ---

    public function testProductCreateRedirectsToEditWhenSaveAndContinue(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Save and continue editing')->form([
            'form[name]'    => 'Continue Edit Product',
            'form[price]'   => '10.00',
            'form[inStock]' => '1',
        ]);
        $this->client->submit($form);

        $this->em->clear();
        $product = $this->em->getRepository(Product::class)->findOneBy(['name' => 'Continue Edit Product']);
        $this->assertNotNull($product);
        $this->assertResponseRedirects('/admin/product/' . $product->getId() . '/edit');
    }

    public function testProductCreateRedirectsToNewWhenSaveAndNew(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Save and create another')->form([
            'form[name]'    => 'Save And New Product',
            'form[price]'   => '5.00',
            'form[inStock]' => '1',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/product/new');
    }

    public function testProductUpdateRedirectsToEditWhenSaveAndContinue(): void
    {
        $product = $this->createProduct('Edit Continue Product');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/' . $product->getId() . '/edit');

        $form = $crawler->selectButton('Save and continue editing')->form([
            'form[name]'  => 'Edit Continue Product Updated',
            'form[price]' => '20.00',
        ]);
        $values = $form->getPhpValues();
        $values['_redirect'] = 'edit';

        $this->client->request('POST', '/admin/product/' . $product->getId() . '/edit', $values);
        $this->assertResponseRedirects('/admin/product/' . $product->getId() . '/edit');
    }

    public function testProductUpdateRedirectsToNewWhenSaveAndNew(): void
    {
        $product = $this->createProduct('Save New From Edit Product');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/' . $product->getId() . '/edit');

        $form = $crawler->selectButton('Save and create another')->form([
            'form[name]'  => 'Save New From Edit Product',
            'form[price]' => '30.00',
        ]);
        $values = $form->getPhpValues();
        $values['_redirect'] = 'new';

        $this->client->request('POST', '/admin/product/' . $product->getId() . '/edit', $values);
        $this->assertResponseRedirects('/admin/product/new');
    }

    public function testArticleEditRedirectsToShowWhenSaveAndShow(): void
    {
        $article = $this->createArticleWithSlug('Show Redirect Article', 'show-redirect-article');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article/show-redirect-article/edit');

        $form = $crawler->selectButton('Save and view')->form(['form[title]' => 'Show Redirect Article Updated']);
        $values = $form->getPhpValues();
        $values['_redirect'] = 'show';

        $this->client->request('POST', '/admin/article/show-redirect-article/edit', $values);
        $this->assertResponseRedirects('/admin/article/show-redirect-article');
    }

    public function testProductEditShowRedirectFallsBackToListWhenShowNotConfigured(): void
    {
        // product-featured has only EditAction (no ShowAction) — show token must fall back to list
        $product = $this->createProduct('Show Fallback Product');
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product-featured/' . $product->getId() . '/edit');
        $token = $crawler->filter('input[name="form[_token]"]')->attr('value');

        $this->client->request('POST', '/admin/product-featured/' . $product->getId() . '/edit', [
            'form' => [
                'name'   => 'Show Fallback Product',
                '_token' => $token,
            ],
            '_redirect' => 'show',
        ]);
        $this->assertResponseRedirects('/admin/product-featured');
    }

    public function testDefaultResourceMetadataFallbacks(): void
    {
        $resource = new CommentResource();

        $this->assertSame('Comments', $resource->getLabel());
        $this->assertSame('comment', $resource->getSlug());
        $this->assertSame('squares-2x2', $resource->getIcon());
        $this->assertSame(0, $resource->getOrder());

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/comment');
        $this->assertResponseIsSuccessful();
    }

    // --- Dashboard shared filters (BKL-087) ---

    public function testDashboardRendersFilterBar(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="df[start_date]"]');
    }

    public function testDashboardFiltersArePassedToWidgetCallables(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin?df[order_status]=delivered');
        $this->assertResponseIsSuccessful();
    }

    public function testMultipleWidgetsConsumeTheSameFilter(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin?df[order_status]=pending');
        $this->assertResponseIsSuccessful();
    }

    public function testDashboardWithoutFiltersStillLoads(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
    }

    public function testTabBarRendersWhenTabsConfigured(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article?tab=published');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-tab-bar]');
        $this->assertSelectorExists('[data-live-tab-param="published"]');
    }

    public function testTabBarNotRenderedWhenNoTabsConfigured(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[data-lumine-tab-bar]');
    }

    public function testSwitchTabFiltersRows(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $a = $this->createArticle('Tab Published Article');
        $a->setStatus(ArticleStatus::Published);
        $this->em->flush();
        $this->createArticle('Tab Draft Article');
        $this->client->request('GET', '/admin/article?tab=published');
        $this->assertResponseIsSuccessful();
        self::assertStringContainsString('Tab Published Article', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('Tab Draft Article', (string) $this->client->getResponse()->getContent());
    }

    public function testTabPersistsInUrl(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article?tab=published');
        $this->assertResponseIsSuccessful();
        self::assertStringContainsString('tab=published', (string) $this->client->getResponse()->getContent());
    }

    // --- Force delete (BKL-112) ---

    public function testForceDeletePermanentlyRemovesEntity(): void
    {
        $article = $this->createArticle('Force Delete Me');
        $article->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();
        $id = $article->getId();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article');

        $session = $this->client->getRequest()->getSession();
        $token = 'test_force_delete_csrf_token';
        $session->set('_csrf/force_delete.article.' . $id, $token);
        $session->save();

        $this->client->request('POST', "/admin/article/{$id}/force-delete", [
            '_token' => $token,
        ]);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $this->assertNull($this->em->getRepository(Article::class)->find($id));
    }

    public function testForceDeleteOnNonDeletedEntityReturns404(): void
    {
        $article = $this->createArticle('Not Soft Deleted Article');
        $id = $article->getId();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/article');

        $session = $this->client->getRequest()->getSession();
        $token = 'test_force_delete_non_deleted_token';
        $session->set('_csrf/force_delete.article.' . $id, $token);
        $session->save();

        $this->client->request('POST', "/admin/article/{$id}/force-delete", [
            '_token' => $token,
        ]);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testForceDeleteOnNonSoftDeletableResourceReturns404(): void
    {
        $product = $this->createProduct('Non Soft Deletable Product');
        $id = $product->getId();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/product');

        $session = $this->client->getRequest()->getSession();
        $token = 'test_force_delete_product_token';
        $session->set('_csrf/force_delete.product.' . $id, $token);
        $session->save();

        $this->client->request('POST', "/admin/product/{$id}/force-delete", [
            '_token' => $token,
        ]);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testForceDeleteWithInvalidCsrfReturns403(): void
    {
        $article = $this->createArticle('Force Delete Invalid CSRF');
        $article->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();
        $id = $article->getId();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('POST', "/admin/article/{$id}/force-delete", [
            '_token' => 'invalid-token',
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testForceDeleteRequiresLogin(): void
    {
        $article = $this->createArticle('Force Delete Unauthenticated');
        $article->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();
        $id = $article->getId();

        $this->client->request('POST', "/admin/article/{$id}/force-delete", [
            '_token' => 'any',
        ]);
        $this->assertResponseRedirects();
    }

    public function testBulkForceDeleteRemovesEntities(): void
    {
        $a1 = $this->createArticle('Bulk Force Delete 1');
        $a1->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $a2 = $this->createArticle('Bulk Force Delete 2');
        $a2->setDeletedAt(new \DateTimeImmutable('-2 days'));
        $this->em->flush();
        $id1 = $a1->getId();
        $id2 = $a2->getId();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/article?showDeleted=1');
        $this->assertResponseIsSuccessful();

        $token = $crawler->filter('form[action*="/bulk/bulk_force_delete"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/admin/article/bulk/bulk_force_delete', [
            '_token' => $token,
            'ids' => [(string) $id1, (string) $id2],
        ]);
        $this->assertResponseRedirects('/admin/article');

        $this->em->clear();
        $this->assertNull($this->em->getRepository(Article::class)->find($id1));
        $this->assertNull($this->em->getRepository(Article::class)->find($id2));
    }

    public function testBulkForceDeleteWithInvalidCsrfReturns403(): void
    {
        $article = $this->createArticle('Bulk Force Delete Bad CSRF');
        $article->setDeletedAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('POST', '/admin/article/bulk/bulk_force_delete', [
            '_token' => 'bad_token',
            'ids' => [(string) $article->getId()],
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    // --- Prev/next navigation (BKL-160) ---

    public function testShowPrevNextNavigation(): void
    {
        $p1 = $this->createProduct('Nav Product A');
        $p2 = $this->createProduct('Nav Product B');
        $p3 = $this->createProduct('Nav Product C');

        $this->client->loginUser($this->createAdminUser('Nav Admin', 'nav-show@test.com'));

        // Middle record: both prev and next should be links
        $crawler = $this->client->request('GET', "/admin/product/{$p2->getId()}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[aria-label="Previous"]');
        $this->assertSelectorExists('a[aria-label="Next"]');

        // First record in default sort (DESC by id = p3 first): p3 has no prev, but has next
        $crawler = $this->client->request('GET', "/admin/product/{$p3->getId()}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('a[aria-label="Previous"]');
        $this->assertSelectorExists('a[aria-label="Next"]');

        // Last record in default sort (p1): has prev, no next
        $crawler = $this->client->request('GET', "/admin/product/{$p1->getId()}");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[aria-label="Previous"]');
        $this->assertSelectorNotExists('a[aria-label="Next"]');
    }

    public function testEditPrevNextNavigation(): void
    {
        $p1 = $this->createProduct('Edit Nav A');
        $p2 = $this->createProduct('Edit Nav B');
        $p3 = $this->createProduct('Edit Nav C');

        $this->client->loginUser($this->createAdminUser('Edit Nav Admin', 'nav-edit@test.com'));

        // Middle record: both links present
        $crawler = $this->client->request('GET', "/admin/product/{$p2->getId()}/edit");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[aria-label="Previous"]');
        $this->assertSelectorExists('a[aria-label="Next"]');

        // First record (p3 in DESC sort): no prev
        $crawler = $this->client->request('GET', "/admin/product/{$p3->getId()}/edit");
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('a[aria-label="Previous"]');
        $this->assertSelectorExists('a[aria-label="Next"]');
    }

    // --- Copyable columns (BKL-114) ---

    public function testCopyableEmailColumnRendersClipboardController(): void
    {
        $this->createAdminUser('Clipboard User', 'clipboard@test.com');
        $this->client->loginUser($this->createAdminUser('Admin', 'admin-clipboard@test.com'));
        $this->client->request('GET', '/admin/user');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, '[data-controller="lumine-clipboard"][data-lumine-clipboard-text-value="clipboard@test.com"]');
    }

    // --- BKL-119: Header placement actions ---

    public function testHeaderImportButtonVisibleWithHeaderPlacement(): void
    {
        $superAdmin = $this->createAdminUser('Super', 'super-header-import@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $this->client->loginUser($superAdmin);
        $this->client->request('GET', '/admin/user');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('header a[href*="/user/import"]');
    }

    public function testListImportButtonHiddenWithHeaderPlacement(): void
    {
        $superAdmin = $this->createAdminUser('Super', 'super-list-import@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $this->client->loginUser($superAdmin);
        $this->client->request('GET', '/admin/user');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('main a[href*="/user/import"]');
    }

    public function testHeaderExportButtonVisibleWithHeaderPlacement(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/tag');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('header a[href*="/tag/export"]');
    }

    // --- BKL-162: Breadcrumb on secondary pages ---

    public function testRelationFormBreadcrumbShowsEntityLabel(): void
    {
        $article = $this->createArticle('Breadcrumb Entity Label Article');
        $this->client->loginUser($this->createAdminUser('BreadcrumbAdmin', 'breadcrumb-rel-form@test.com'));

        $this->client->request('GET', "/admin/article/{$article->getId()}/relation/comments/new");
        $this->assertResponseIsSuccessful();
        self::assertStringContainsString('Breadcrumb Entity Label Article', (string) $this->client->getResponse()->getContent());
    }

    public function testRelationListBreadcrumbShowsEntityLabel(): void
    {
        $article = $this->createArticle('Breadcrumb List Entity Label');
        $this->createComment($article, 'TestAuthor', 'Test comment');
        $this->client->loginUser($this->createAdminUser('BreadcrumbListAdmin', 'breadcrumb-rel-list@test.com'));

        $this->client->request('GET', "/admin/article/{$article->getId()}/relation/comments");
        $this->assertResponseIsSuccessful();
        self::assertStringContainsString('Breadcrumb List Entity Label', (string) $this->client->getResponse()->getContent());
    }

    public function testRelationEditBreadcrumbShowsEntityLabel(): void
    {
        $article = $this->createArticle('Breadcrumb Edit Entity Label');
        $comment = $this->createComment($article, 'EditAuthor', 'Edit comment');
        $this->client->loginUser($this->createAdminUser('BreadcrumbEditAdmin', 'breadcrumb-rel-edit@test.com'));

        $this->client->request('GET', "/admin/article/{$article->getId()}/relation/comments/{$comment->getId()}/edit");
        $this->assertResponseIsSuccessful();
        self::assertStringContainsString('Breadcrumb Edit Entity Label', (string) $this->client->getResponse()->getContent());
    }

    // --- Dirty form (BKL-185) ---

    public function testEditFormHasDirtyFormController(): void
    {
        $product = $this->createProduct('Dirty Form Product');
        $this->client->loginUser($this->createAdminUser('DirtyAdmin', 'dirty@test.com'));

        $this->client->request('GET', "/admin/product/{$product->getId()}/edit");

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('lumine-dirty-form', $content);
        self::assertStringContainsString('data-lumine-dirty-form-target="submit"', $content);
    }

    public function testEditFormSubmitButtonsAreDisabledInitially(): void
    {
        $product = $this->createProduct('Disabled Submit Product');
        $this->client->loginUser($this->createAdminUser('DirtyAdmin2', 'dirty2@test.com'));

        $crawler = $this->client->request('GET', "/admin/product/{$product->getId()}/edit");

        $this->assertResponseIsSuccessful();
        // All submit buttons with the dirty-form target must have disabled attribute
        $submitButtons = $crawler->filter('[data-lumine-dirty-form-target="submit"]');
        self::assertGreaterThan(0, $submitButtons->count());
        foreach ($submitButtons as $btn) {
            self::assertTrue($btn->hasAttribute('disabled'), 'Submit button should be initially disabled on edit form');
        }
    }

    public function testNewFormDoesNotHaveDirtyFormController(): void
    {
        $this->client->loginUser($this->createAdminUser('DirtyNewAdmin', 'dirty-new@test.com'));

        $this->client->request('GET', '/admin/product/new');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('lumine-dirty-form', $content);
    }

}
