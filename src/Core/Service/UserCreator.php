<?php

namespace App\Core\Service;

use App\Core\Factory\UserFactory;
use App\Core\Repository\UserRepository;
use App\Core\Entity\User;

class UserCreator
{
    public function __construct(
        private UserRepository $repository,
        private UserFactory $factory
    ) {}

    public function create(string $email, string $password): User
    {
        if ($this->repository->existsByEmail($email)) {
            throw new \DomainException("Email already taken");
        }

        $user = $this->factory->create($email, $password);
        $this->repository->save($user);

        return $user;
    }
}
