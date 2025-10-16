<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class SecurityController extends AbstractController
{
    #[Route(path: '/', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        $user = $this->getUser();
        if ($user && in_array('ROLE_MODERATOR', $user->getRoles())) {
            $this->addFlash('error', 'Moderators must sign in through the moderator panel.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/login.html.twig', ['last_username' => $lastUsername, 'error' => $error]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    // src/Controller/SecurityController.php

#[Route(path: '/login/moderator', name: 'app_login_moderator', methods: ['POST'])]
    public function loginModerator(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager, TokenStorageInterface $tokenStorage, SessionInterface $session): Response
    {
        $username = $request->request->get('username');
        $password = $request->request->get('password');
        $user = $entityManager->getRepository(User::class)->findOneBy(['username' => $username]);

        if ($user && $passwordHasher->isPasswordValid($user, $password)) {
            if (in_array('ROLE_MODERATOR', $user->getRoles())) {
                $token = new UsernamePasswordToken($user, 'main', $user->getRoles());
                $tokenStorage->setToken($token);
                $session->set('_security_main', serialize($token));
                return $this->redirectToRoute('app_home');
            } else {
                $this->addFlash('error', 'Invalid moderator credentials.');
                return $this->redirectToRoute('app_login');
            }
        } else {
            $this->addFlash('error', 'Invalid credentials for moderator.');
            return $this->redirectToRoute('app_login');
        }
    }
}
