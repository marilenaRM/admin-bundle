<?php

declare(strict_types=1);

namespace App\DataFixtures;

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

        $manager->flush();
    }
}
