<?php

namespace App\Core\DataFixtures;

use App\Core\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    private $hasher;

    public function __construct(UserPasswordHasherInterface $hasher)
    {
        $this->hasher = $hasher;
    }

    public function load(ObjectManager $manager): void
    {
        $existingUser = $manager->getRepository(User::class)->findOneBy(['email' => 'admin@example.com']);
        
        if ($existingUser) {
            echo "User admin@example.com already exists. Skipping...\n";
            return;
        }

        $user = new User();
        $user->setEmail('admin@example.com');
        $user->setRoles(['ROLE_ADMIN']);

        $hashed = $this->hasher->hashPassword($user, 'test123');
        $user->setPassword($hashed);

        $manager->persist($user);
        $manager->flush();
        
        echo "User admin@example.com created successfully.\n";
    }
}