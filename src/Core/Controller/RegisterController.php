<?php

namespace App\Core\Controller;

use App\Core\RequestValidator\UserRegisterRequest;
use App\Core\Service\UserCreator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RegisterController extends AbstractController
{
    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function register(
        Request $request, 
        ValidatorInterface $validator,
        UserCreator $creator
    ): JsonResponse 
    {
        $data = json_decode($request->getContent(), true);

        $dto = new UserRegisterRequest();
        $dto->email = $data['email'] ?? null;
        $dto->password = $data['password'] ?? null;

        $errors = $validator->validate($dto);
        if (count($errors) > 0) {
            return $this->json(['errors' => (string)$errors], 400);
        }

        try {
            $user = $creator->create($dto->email, $dto->password);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }

        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail()
        ], 201);
    }
}
