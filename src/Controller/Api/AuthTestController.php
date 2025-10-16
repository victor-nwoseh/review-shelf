<?php

namespace App\Controller\Api;

use App\Controller\AbstractApiController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use JMS\Serializer\SerializerInterface;
use JMS\Serializer\SerializationContext;

#[Route('/api')]
class AuthTestController extends AbstractApiController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        SerializerInterface $serializer
    ) {
        parent::__construct($serializer);
    }

    #[Route('/auth-test', methods: ['POST'])]
    public function testAuth(Request $request, UserPasswordHasherInterface $passwordHasher)
    {
        $data = json_decode($request->getContent(), true);
        $username = $data['username'] ?? null;
        $password = $data['password'] ?? null;

        if (!$username || !$password) {
            return $this->jsonResponse([
                'error' => 'Username and password are required'
            ], 400);
        }

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['username' => $username]);

        if (!$user) {
            return $this->jsonResponse([
                'error' => 'User not found',
                'username' => $username
            ], 404);
        }

        $isValid = $passwordHasher->isPasswordValid($user, $password);

        return $this->jsonResponse([
            'user_found' => true,
            'password_valid' => $isValid,
            'stored_hash' => $user->getPassword(),
            'provided_password' => $password,
            'username' => $username
        ]);
    }
} 