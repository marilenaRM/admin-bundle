<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use App\Entity\Comment;
use App\Entity\Department;
use App\Entity\Employee;
use App\Entity\LeaveRequest;
use App\Entity\LeaveStatus;
use App\Entity\Note;
use App\Entity\Media;
use App\Entity\MediaType;
use App\Entity\Category;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\OrderStatus;
use App\Entity\Product;
use App\Entity\Quote;
use App\Entity\Setting;
use App\Entity\Tag;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
    ) {}

    public function load(ObjectManager $manager): void
    {
        $admin = new User();
        $admin->setName('Administrateur');
        $admin->setEmail('admin@example.com');
        $admin->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin'));
        $admin->setIsActive(true);
        $manager->persist($admin);

        $users = [
            ['Alice Dupont', 'alice@example.com', true],
            ['Bob Martin', 'bob@example.com', true],
            ['Carol Smith', 'carol@example.com', false],
        ];
        foreach ($users as [$name, $email, $active]) {
            $user = new User();
            $user->setName($name);
            $user->setEmail($email);
            $user->setRoles(['ROLE_USER']);
            $user->setPassword($this->hasher->hashPassword($user, 'password'));
            $user->setIsActive($active);
            $manager->persist($user);
        }

        $categories = [];
        foreach (['Informatique', 'Périphériques', 'Audio'] as $name) {
            $cat = new Category();
            $cat->setName($name);
            $manager->persist($cat);
            $categories[$name] = $cat;
        }

        $tags = [];
        $tagPosition = 1;
        foreach (['Nouveau', 'Promo', 'Pro', 'Gaming', 'Bureautique'] as $name) {
            $tag = new Tag();
            $tag->setName($name);
            $tag->setPosition($tagPosition++);
            $manager->persist($tag);
            $tags[$name] = $tag;
        }

        $products = [
            ['Laptop Pro 15"', '1299.99', 'Ultrabook haute performance, i7, 16 Go RAM', true, 'Informatique', ['Pro', 'Gaming']],
            ['Souris ergonomique', '49.90', 'Souris sans fil verticale, anti-douleur', true, 'Périphériques', ['Pro', 'Bureautique']],
            ['Clavier mécanique', '129.00', 'Switches Cherry MX Red, rétroéclairage RGB', true, 'Périphériques', ['Gaming', 'Nouveau']],
            ['Moniteur 27" 4K', '449.00', 'Dalle IPS, 144 Hz, HDR400', false, 'Périphériques', ['Pro']],
            ['Webcam HD 1080p', '79.99', 'Autofocus, micro intégré, USB-C', true, null, ['Nouveau', 'Promo']],
            ['Hub USB-C 7 ports', '34.50', 'HDMI 4K, USB 3.0 x3, SD, microSD', true, 'Informatique', ['Bureautique']],
            ['Casque audio', '189.00', 'Réduction de bruit active, 30h autonomie', true, 'Audio', []],
        ];
        foreach ($products as [$name, $price, $description, $inStock, $category, $productTags]) {
            $product = new Product();
            $product->setName($name);
            $product->setPrice($price);
            $product->setDescription($description);
            $product->setInStock($inStock);
            if ($category !== null) {
                $product->setCategory($categories[$category]);
            }
            foreach ($productTags as $tagName) {
                $product->addTag($tags[$tagName]);
            }
            if ($name === 'Webcam HD 1080p') {
                $product->applyDiscount(20);
            } elseif ($name === 'Casque audio') {
                $product->applyDiscount(15);
            }
            $manager->persist($product);
        }

        $articles = [
            // --- Published articles spread across the last 12 months (Jul 2025 – Jun 2026) ---
            [
                'title' => 'Lancement de notre nouveau catalogue 2025',
                'slug' => 'lancement-nouveau-catalogue-2025',
                'content' => 'Découvrez notre sélection de produits high-tech pour cette année.',
                'status' => ArticleStatus::Published,
                'priority' => 'high',
                'featured' => true,
                'viewCount' => 1_452,
                'publishedAt' => new \DateTimeImmutable('2025-07-05'),
                'keywords' => ['catalogue', '2025', 'high-tech'],
                'takeaways' => ['Nouveaux laptops professionnels'],
                'distributionChannels' => ['web', 'newsletter'],
            ],
            [
                'title' => 'Tendances tech de l\'été 2025',
                'slug' => 'tendances-tech-ete-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 540,
                'publishedAt' => new \DateTimeImmutable('2025-07-22'),
                'keywords' => ['tech', 'tendances'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Back to school : équiper son bureau',
                'slug' => 'back-to-school-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 310,
                'publishedAt' => new \DateTimeImmutable('2025-08-12'),
                'keywords' => ['rentree', 'bureau'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Guide d\'achat : choisir son casque audio',
                'slug' => 'guide-achat-casque-audio',
                'content' => 'Entre réduction de bruit active, qualité sonore et autonomie, notre guide vous aide à trouver le casque audio idéal selon votre usage quotidien.',
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 873,
                'publishedAt' => new \DateTimeImmutable('2025-08-28'),
                'keywords' => ['audio', 'casque', 'guide'],
                'takeaways' => ['Comparer autonomie et réduction de bruit'],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Nouveautés septembre : laptops et moniteurs',
                'slug' => 'nouveautes-septembre-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'high',
                'featured' => false,
                'viewCount' => 720,
                'publishedAt' => new \DateTimeImmutable('2025-09-10'),
                'keywords' => ['laptops', 'moniteurs'],
                'takeaways' => [],
                'distributionChannels' => ['web', 'newsletter'],
            ],
            [
                'title' => 'Comparatif souris gaming 2025',
                'slug' => 'comparatif-souris-gaming-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 430,
                'publishedAt' => new \DateTimeImmutable('2025-09-25'),
                'keywords' => ['gaming', 'souris'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Top 5 claviers mécaniques d\'octobre',
                'slug' => 'top-claviers-mecaniques-octobre-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 650,
                'publishedAt' => new \DateTimeImmutable('2025-10-08'),
                'keywords' => ['claviers', 'gaming'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Dossier : travailler à distance efficacement',
                'slug' => 'teletravail-efficace-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'high',
                'featured' => true,
                'viewCount' => 1_100,
                'publishedAt' => new \DateTimeImmutable('2025-10-20'),
                'keywords' => ['teletravail', 'productivite'],
                'takeaways' => [],
                'distributionChannels' => ['web', 'newsletter'],
            ],
            [
                'title' => 'Black Friday 2025 : nos meilleures offres',
                'slug' => 'black-friday-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'high',
                'featured' => true,
                'viewCount' => 2_500,
                'publishedAt' => new \DateTimeImmutable('2025-11-28'),
                'keywords' => ['promo', 'black-friday'],
                'takeaways' => [],
                'distributionChannels' => ['web', 'newsletter', 'social'],
            ],
            [
                'title' => 'Webcams pour visioconférence : comparatif',
                'slug' => 'comparatif-webcams-visio-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 370,
                'publishedAt' => new \DateTimeImmutable('2025-11-14'),
                'keywords' => ['webcam', 'visio'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Idées cadeaux high-tech pour Noël 2025',
                'slug' => 'cadeaux-noel-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'high',
                'featured' => true,
                'viewCount' => 1_850,
                'publishedAt' => new \DateTimeImmutable('2025-12-05'),
                'keywords' => ['noel', 'cadeaux'],
                'takeaways' => [],
                'distributionChannels' => ['web', 'newsletter', 'social'],
            ],
            [
                'title' => 'Bilan tech 2025 : les innovations qui ont marqué l\'année',
                'slug' => 'bilan-tech-2025',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 920,
                'publishedAt' => new \DateTimeImmutable('2025-12-22'),
                'keywords' => ['bilan', '2025'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Nouveauté : Hub USB-C 10 ports disponible',
                'slug' => 'nouveaute-hub-usb-c-10-ports',
                'content' => 'Notre nouveau hub USB-C 10 ports arrive en stock. Compatible Thunderbolt 4.',
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => true,
                'viewCount' => 619,
                'publishedAt' => new \DateTimeImmutable('2026-01-10'),
                'keywords' => ['USB-C', 'hub', 'Thunderbolt'],
                'takeaways' => ['Compatibilité Thunderbolt 4'],
                'distributionChannels' => ['web', 'social'],
            ],
            [
                'title' => 'Tendances CES 2026 : ce qu\'il faut retenir',
                'slug' => 'tendances-ces-2026',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'high',
                'featured' => false,
                'viewCount' => 1_200,
                'publishedAt' => new \DateTimeImmutable('2026-01-25'),
                'keywords' => ['CES', '2026', 'tech'],
                'takeaways' => [],
                'distributionChannels' => ['web', 'newsletter'],
            ],
            [
                'title' => 'Saint-Valentin : cadeaux tech pour les amoureux',
                'slug' => 'cadeaux-saint-valentin-2026',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 480,
                'publishedAt' => new \DateTimeImmutable('2026-02-10'),
                'keywords' => ['saint-valentin', 'cadeaux'],
                'takeaways' => [],
                'distributionChannels' => ['web', 'social'],
            ],
            [
                'title' => 'Moniteurs ultrawide : top 3 du moment',
                'slug' => 'top-moniteurs-ultrawide-2026',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 390,
                'publishedAt' => new \DateTimeImmutable('2026-02-24'),
                'keywords' => ['moniteurs', 'ultrawide'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Printemps 2026 : nouvelle gamme gaming',
                'slug' => 'nouvelle-gamme-gaming-2026',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'high',
                'featured' => false,
                'viewCount' => 810,
                'publishedAt' => new \DateTimeImmutable('2026-03-15'),
                'keywords' => ['gaming', 'nouveautes'],
                'takeaways' => [],
                'distributionChannels' => ['web', 'newsletter'],
            ],
            [
                'title' => 'Tutoriel : optimiser son setup home-office',
                'slug' => 'optimiser-home-office-2026',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 560,
                'publishedAt' => new \DateTimeImmutable('2026-04-08'),
                'keywords' => ['home-office', 'setup'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Tests audio : nos meilleurs picks d\'avril',
                'slug' => 'tests-audio-avril-2026',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 290,
                'publishedAt' => new \DateTimeImmutable('2026-04-22'),
                'keywords' => ['audio', 'tests'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Guide mai 2026 : choisir son hub USB-C',
                'slug' => 'guide-hub-usbc-mai-2026',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 340,
                'publishedAt' => new \DateTimeImmutable('2026-05-12'),
                'keywords' => ['USB-C', 'hub', 'guide'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Récap tech : les sorties du premier semestre 2026',
                'slug' => 'recap-tech-semestre1-2026',
                'content' => null,
                'status' => ArticleStatus::Published,
                'priority' => 'high',
                'featured' => false,
                'viewCount' => 670,
                'publishedAt' => new \DateTimeImmutable('2026-06-15'),
                'keywords' => ['recap', '2026'],
                'takeaways' => [],
                'distributionChannels' => ['web', 'newsletter'],
            ],
            // --- Draft articles (for PieChart diversity) ---
            [
                'title' => 'Conseils ergonomie au bureau',
                'slug' => 'conseils-ergonomie-bureau',
                'content' => null,
                'status' => ArticleStatus::Draft,
                'priority' => 'low',
                'featured' => false,
                'viewCount' => 0,
                'publishedAt' => null,
                'keywords' => ['ergonomie', 'bureau', 'sante'],
                'takeaways' => ['Positionner écran et clavier'],
                'distributionChannels' => ['web'],
            ],
            [
                'title' => 'Dossier : IA générative et productivité',
                'slug' => 'ia-generative-productivite',
                'content' => null,
                'status' => ArticleStatus::Draft,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 0,
                'publishedAt' => null,
                'keywords' => ['ia', 'productivite'],
                'takeaways' => [],
                'distributionChannels' => ['web'],
            ],
            // --- Archived articles (for PieChart diversity) ---
            [
                'title' => 'Promo printemps : -20% sur les périphériques',
                'slug' => 'promo-printemps-20-percent-peripheriques',
                'content' => 'Du 1er au 30 avril, profitez de 20% de réduction sur toute notre gamme de périphériques.',
                'status' => ArticleStatus::Archived,
                'priority' => 'high',
                'featured' => false,
                'viewCount' => 2_301,
                'publishedAt' => new \DateTimeImmutable('2025-04-01'),
                'keywords' => ['promo', 'peripheriques'],
                'takeaways' => ['Offre limitée au mois d\'avril'],
                'distributionChannels' => ['web', 'newsletter', 'social'],
            ],
        ];

        $firstArticle = null;
        foreach ($articles as $data) {
            $article = new Article();
            $article->setTitle($data['title']);
            $article->setSlug($data['slug'] ?? null);
            $article->setContent($data['content']);
            $article->setStatus($data['status']);
            $article->setPriority($data['priority']);
            $article->setFeatured($data['featured']);
            $article->setViewCount($data['viewCount']);
            $article->setPublishedAt($data['publishedAt']);
            $article->setKeywords($data['keywords']);
            $article->setTakeaways($data['takeaways']);
            $article->setDistributionChannels($data['distributionChannels']);
            $manager->persist($article);
            $firstArticle ??= $article;
        }

        $deletedArticle = new Article();
        $deletedArticle->setTitle('Article supprime (demo soft delete)');
        $deletedArticle->setSlug('article-supprime-demo');
        $deletedArticle->setContent(null);
        $deletedArticle->setStatus(ArticleStatus::Archived);
        $deletedArticle->setPriority('low');
        $deletedArticle->setFeatured(false);
        $deletedArticle->setViewCount(0);
        $deletedArticle->setPublishedAt(new \DateTimeImmutable('2025-02-15'));
        $deletedArticle->setKeywords(['demo', 'soft-delete']);
        $deletedArticle->setTakeaways([]);
        $deletedArticle->setDistributionChannels([]);
        $deletedArticle->setDeletedAt(new \DateTimeImmutable('2025-03-01'));
        $manager->persist($deletedArticle);

        $note1 = new Note();
        $note1->setTitle('Note de réunion');
        $note1->setContent('Points abordés lors de la réunion d\'équipe du lundi. Revue des sprints en cours et priorités de la semaine.');
        $manager->persist($note1);

        $note2 = new Note();
        $note2->setTitle('Note de suivi');
        $note2->setContent('Suivi des actions décidées lors de la dernière réunion. Vérifier l\'avancement des tickets ouverts.');
        $manager->persist($note2);

        $deletedNote = new Note();
        $deletedNote->setTitle('Note supprimée (demo BKL-060)');
        $deletedNote->setContent('Cette note démontre le fallback deletedAt sans SoftDeletableInterface.');
        $deletedNote->setDeletedAt(new \DateTimeImmutable('-2 days'));
        $manager->persist($deletedNote);

        foreach ([
            ['Alice', 'Super article, très instructif !'],
            ['Bob', 'Je recommande vivement cette lecture.'],
            ['Carol', 'Merci pour ce contenu de qualité.'],
        ] as [$author, $content]) {
            $comment = new Comment();
            $comment->setAuthor($author);
            $comment->setContent($content);
            $comment->setArticle($firstArticle);
            $manager->persist($comment);
        }

        $medias = [
            ['Logo entreprise',     MediaType::Image,    'logo.png',       'image/png',        45_000],
            ['Brochure produits',   MediaType::Document, null,              null,              null],
            ['Tutoriel vidéo',      MediaType::Video,    null,              null,              null],
            ['Photo produit 1',     MediaType::Image,    'prod1.jpg',       'image/jpeg',     128_000],
            ['Photo produit 2',     MediaType::Image,    'prod2.webp',      'image/webp',      96_000],
            ['Fiche technique PDF', MediaType::Document, null,              null,              null],
            ['Bannière site',       MediaType::Image,    'banner.jpg',      'image/jpeg',     320_000],
            ['Conditions générales',MediaType::Document, null,              null,              null],
            ['Démonstration produit',MediaType::Video,   null,              null,              null],
            ['Avatar utilisateur',  MediaType::Image,    'avatar.png',      'image/png',       22_000],
        ];

        foreach ($medias as [$name, $type, $filePath, $mimeType, $fileSize]) {
            $media = new Media();
            $media->setName($name);
            $media->setType($type);
            $media->setFilePath($filePath);
            $media->setMimeType($mimeType);
            $media->setFileSize($fileSize);
            $manager->persist($media);
        }

        $settings = new Setting();
        $settings->setBrandColor('#3b82f6');
        $settings->setItemsPerPage(20);
        $settings->setMetadata([
            'support_email' => 'support@example.com',
            'stock_alert_threshold' => 5,
            'default_locale' => 'fr',
        ]);
        $manager->persist($settings);

        $manager->flush();

        // Collect users (excluding admin) and products for orders
        $orderCustomers = [];
        foreach ($users as [$name, $email]) {
            $orderCustomers[] = $manager->getRepository(User::class)->findOneBy(['email' => $email]);
        }
        $orderCustomers[] = $admin;

        $allProducts = $manager->getRepository(Product::class)->findAll();

        $orderData = [
            ['2025-11-03', OrderStatus::Delivered, [0, 1]],
            ['2025-11-15', OrderStatus::Delivered, [2, 3, 4]],
            ['2025-12-01', OrderStatus::Delivered, [1, 5]],
            ['2025-12-10', OrderStatus::Shipped,   [0, 6]],
            ['2025-12-18', OrderStatus::Shipped,   [3, 4]],
            ['2026-01-05', OrderStatus::Confirmed, [2, 5, 6]],
            ['2026-01-14', OrderStatus::Confirmed, [0, 1, 2]],
            ['2026-01-22', OrderStatus::Confirmed, [4]],
            ['2026-02-03', OrderStatus::Pending,   [1, 3]],
            ['2026-02-10', OrderStatus::Pending,   [5, 6]],
            ['2026-02-15', OrderStatus::Pending,   [0, 2, 4]],
            ['2026-03-01', OrderStatus::Cancelled, [1, 2]],
            ['2026-03-08', OrderStatus::Cancelled, [3]],
            ['2026-03-15', OrderStatus::Delivered, [0, 1, 3, 5]],
            ['2026-04-01', OrderStatus::Shipped,   [2, 6]],
        ];

        foreach ($orderData as $i => [$date, $status, $productIndices]) {
            $customer = $orderCustomers[$i % count($orderCustomers)];

            $order = new Order();
            $order->setCustomer($customer);
            $order->setStatus($status);
            $order->setCreatedAt(new \DateTimeImmutable($date));
            $manager->persist($order);

            foreach ($productIndices as $j => $productIndex) {
                $product = $allProducts[$productIndex % count($allProducts)];
                $quantity = ($j % 3) + 1;

                $item = new OrderItem();
                $item->setOrder($order);
                $item->setProduct($product);
                $item->setQuantity($quantity);
                $item->setUnitPrice($product->getPrice());
                $manager->persist($item);
            }
        }

        $deletedOrder = new Order();
        $deletedOrder->setCustomer($orderCustomers[0]);
        $deletedOrder->setStatus(OrderStatus::Cancelled);
        $deletedOrder->setCreatedAt(new \DateTimeImmutable('2026-01-02'));
        $deletedOrder->setDeletedAt(new \DateTimeImmutable('-3 days'));
        $manager->persist($deletedOrder);

        $deletedItem = new OrderItem();
        $deletedItem->setOrder($deletedOrder);
        $deletedItem->setProduct($allProducts[0]);
        $deletedItem->setQuantity(1);
        $deletedItem->setUnitPrice($allProducts[0]->getPrice());
        $manager->persist($deletedItem);

        $manager->flush();

        // --- HR Demo ---
        $departments = [];
        $deptData = [
            ['Engineering',   'ENG',  'Software and infrastructure engineering team'],
            ['Product',       'PRD',  'Product management and design'],
            ['Marketing',     'MKT',  'Marketing and communications'],
            ['Sales',         'SAL',  'Sales and business development'],
            ['Finance',       'FIN',  'Finance, accounting and payroll'],
            ['HR',            'HRD',  'Human resources and talent acquisition'],
            ['Legal',         'LEG',  'Legal, compliance and contracts'],
            ['Operations',    'OPS',  'IT operations, facilities and logistics'],
        ];
        foreach ($deptData as [$name, $code, $desc]) {
            $dept = new Department();
            $dept->setName($name)->setCode($code)->setDescription($desc);
            $manager->persist($dept);
            $departments[$code] = $dept;
        }

        $employees = [];
        $employeeData = [
            ['Sophie',   'Lambert',   'sophie.lambert@example.com',   '2019-03-15', '72000.00', true,  'ENG'],
            ['Thomas',   'Renard',    'thomas.renard@example.com',    '2020-06-01', '68000.00', true,  'ENG'],
            ['Camille',  'Moreau',    'camille.moreau@example.com',   '2021-09-10', '65000.00', true,  'PRD'],
            ['Nicolas',  'Blanc',     'nicolas.blanc@example.com',    '2018-11-20', '80000.00', true,  'PRD'],
            ['Julie',    'Fontaine',  'julie.fontaine@example.com',   '2022-01-05', '58000.00', true,  'MKT'],
            ['Antoine',  'Girard',    'antoine.girard@example.com',   '2017-07-12', '75000.00', false, 'MKT'],
            ['Laura',    'Petit',     'laura.petit@example.com',      '2023-03-28', '55000.00', true,  'SAL'],
            ['Marc',     'Dubois',    'marc.dubois@example.com',      '2016-05-03', '90000.00', true,  'SAL'],
            ['Elise',    'Chevalier', 'elise.chevalier@example.com',  '2020-08-17', '62000.00', true,  'FIN'],
            ['Pierre',   'Leclerc',   'pierre.leclerc@example.com',   '2019-12-01', '70000.00', false, 'FIN'],
            ['Manon',    'Bernard',   'manon.bernard@example.com',    '2021-04-22', '60000.00', true,  'HRD'],
            ['Romain',   'Garnier',   'romain.garnier@example.com',   '2022-10-14', '64000.00', true,  'HRD'],
            ['Alice',    'Rousseau',  'alice.rousseau@example.com',   '2018-02-08', '78000.00', true,  'LEG'],
            ['Kevin',    'Dupont',    'kevin.dupont@example.com',     '2023-06-19', '53000.00', true,  'OPS'],
            ['Emma',     'Lefebvre',  'emma.lefebvre@example.com',    '2017-09-30', '66000.00', true,  'OPS'],
        ];
        foreach ($employeeData as [$fn, $ln, $email, $hire, $salary, $active, $deptCode]) {
            $emp = new Employee();
            $emp->setFirstName($fn)
                ->setLastName($ln)
                ->setEmail($email)
                ->setHireDate(new \DateTimeImmutable($hire))
                ->setSalary($salary)
                ->setIsActive($active)
                ->setDepartment($departments[$deptCode]);
            $manager->persist($emp);
            $employees[] = $emp;
        }

        $leaveData = [
            [0,  '2026-01-06', '2026-01-10', 'Vacances d\'hiver',                  LeaveStatus::Approved],
            [1,  '2026-02-17', '2026-02-21', 'Congé maladie',                       LeaveStatus::Approved],
            [2,  '2026-03-01', '2026-03-05', 'Formation professionnelle',            LeaveStatus::Pending],
            [3,  '2026-03-10', '2026-03-12', 'Événement familial',                   LeaveStatus::Pending],
            [4,  '2025-12-23', '2026-01-03', 'Congés de fin d\'année',               LeaveStatus::Approved],
            [5,  '2026-02-03', '2026-02-07', 'Congé sans solde',                     LeaveStatus::Rejected],
            [6,  '2026-04-07', '2026-04-11', 'Vacances de printemps',                LeaveStatus::Pending],
            [7,  '2026-01-19', '2026-01-23', 'Récupération heures supplémentaires',  LeaveStatus::Approved],
            [8,  '2026-03-23', '2026-03-27', 'Congé maternité partiel',              LeaveStatus::Approved],
            [9,  '2026-02-24', '2026-02-28', 'Accident de travail',                  LeaveStatus::Rejected],
            [10, '2026-05-04', '2026-05-08', 'Congé annuel',                         LeaveStatus::Pending],
            [11, '2026-01-26', '2026-01-30', 'Déménagement',                         LeaveStatus::Approved],
        ];
        foreach ($leaveData as [$empIdx, $start, $end, $reason, $status]) {
            $lr = new LeaveRequest();
            $lr->setEmployee($employees[$empIdx])
               ->setStartDate(new \DateTimeImmutable($start))
               ->setEndDate(new \DateTimeImmutable($end))
               ->setReason($reason)
               ->setStatus($status);
            $manager->persist($lr);
        }

        $salaryQuote = new Quote();
        $salaryQuote->setBillingType('salary')
            ->setMonthlySalary(3000.0)
            ->setDaysRequested(10)
            ->setTaxRate(20.0)
            ->setAmount(1500.0)
            ->setTotalAmount(1800.0);
        $manager->persist($salaryQuote);

        $hourlyQuote = new Quote();
        $hourlyQuote->setBillingType('hourly')
            ->setDailyRate(500.0)
            ->setDaysRequested(5)
            ->setTaxRate(20.0)
            ->setAmount(2500.0)
            ->setTotalAmount(3000.0);
        $manager->persist($hourlyQuote);

        $manager->flush();
    }
}
