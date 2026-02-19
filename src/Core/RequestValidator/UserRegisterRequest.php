<?php

namespace App\Core\RequestValidator;

use Symfony\Component\Validator\Constraints as Assert;

class UserRegisterRequest
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email;

    #[Assert\NotBlank]
    #[Assert\Length(min: 3)]
    public string $password;
}
