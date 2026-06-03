<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use App\Entity\Media;
use App\Entity\MediaType;
use App\Entity\Category;
use App\Entity\Product;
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
        foreach (['Nouveau', 'Promo', 'Pro', 'Gaming', 'Bureautique'] as $name) {
            $tag = new Tag();
            $tag->setName($name);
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
            $manager->persist($product);
        }

        $articles = [
            [
                'title' => 'Lancement de notre nouveau catalogue 2025',
                'content' => 'Découvrez notre sélection de produits high-tech pour cette année. Des laptops ultra-performants aux périphériques gaming, nous avons tout ce qu\'il vous faut pour équiper votre bureau ou votre setup gaming.',
                'status' => ArticleStatus::Published,
                'priority' => 'high',
                'featured' => true,
                'viewCount' => 1_452,
                'publishedAt' => new \DateTimeImmutable('2025-01-15'),
                'keywords' => ['catalogue', '2025', 'high-tech', 'nouveautés'],
            ],
            [
                'title' => 'Guide d\'achat : choisir son casque audio',
                'content' => 'Entre réduction de bruit active, qualité sonore et autonomie, notre guide vous aide à trouver le casque audio idéal selon votre usage quotidien.',
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => false,
                'viewCount' => 873,
                'publishedAt' => new \DateTimeImmutable('2025-02-03'),
                'keywords' => ['audio', 'casque', 'guide', 'comparatif'],
            ],
            [
                'title' => 'Promo printemps : -20% sur les périphériques',
                'content' => 'Du 1er au 30 avril, profitez de 20% de réduction sur toute notre gamme de périphériques : souris, claviers, webcams et hubs USB.',
                'status' => ArticleStatus::Archived,
                'priority' => 'high',
                'featured' => false,
                'viewCount' => 2_301,
                'publishedAt' => new \DateTimeImmutable('2025-04-01'),
                'keywords' => ['promo', 'périphériques', 'réduction'],
            ],
            [
                'title' => 'Conseils ergonomie au bureau',
                'content' => null,
                'status' => ArticleStatus::Draft,
                'priority' => 'low',
                'featured' => false,
                'viewCount' => 0,
                'publishedAt' => null,
                'keywords' => ['ergonomie', 'bureau', 'santé'],
            ],
            [
                'title' => 'Nouveauté : Hub USB-C 10 ports disponible',
                'content' => 'Notre nouveau hub USB-C 10 ports arrive en stock. Compatible Thunderbolt 4, il offre HDMI 8K, USB 3.2, SD et MicroSD, et charge jusqu\'à 100 W.',
                'status' => ArticleStatus::Published,
                'priority' => 'medium',
                'featured' => true,
                'viewCount' => 619,
                'publishedAt' => new \DateTimeImmutable('2025-05-20'),
                'keywords' => ['USB-C', 'hub', 'Thunderbolt', 'accessoires'],
            ],
        ];

        foreach ($articles as $data) {
            $article = new Article();
            $article->setTitle($data['title']);
            $article->setContent($data['content']);
            $article->setStatus($data['status']);
            $article->setPriority($data['priority']);
            $article->setFeatured($data['featured']);
            $article->setViewCount($data['viewCount']);
            $article->setPublishedAt($data['publishedAt']);
            $article->setKeywords($data['keywords']);
            $manager->persist($article);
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

        $manager->flush();
    }
}
