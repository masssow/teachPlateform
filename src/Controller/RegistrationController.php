<?php

namespace App\Controller;

use App\Enum\UserType;
use App\Registration\DTO\RegistrationRequest;
use App\Form\Registration\RegistrationFormType;
use App\Registration\Handler\RegistrationHandler;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register_choice', methods: ['GET'])]
    public function choice(): Response
    {
        return $this->render('security/register_choice.html.twig');
    }

    #[Route(
        '/register/{type}',
        name: 'app_register',
        requirements: ['type' => 'teacher|student|parent'],
        methods: ['GET', 'POST']
    )]
    public function register(
        string $type,
        Request $request,
        RegistrationHandler $handler,
        RateLimiterFactory $registrationLimiter
    ): Response {
        $typeEnum = match ($type) {
            'teacher' => UserType::TEACHER,
            'student' => UserType::STUDENT,
            'parent'  => UserType::PARENT
        };

        $dto = new RegistrationRequest();
        $dto->type = $typeEnum;
        $dto->_t0  = time();

        $form = $this->createForm(RegistrationFormType::class, $dto, [
            'user_type' => $typeEnum,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $limiter = $registrationLimiter->create($request->getClientIp() ?? 'anon');
            if (!$limiter->consume(1)->isAccepted()) {
                $this->addFlash('error', 'Trop de tentatives, réessayez plus tard.');
                return $this->redirectToRoute('app_register', ['type' => $typeEnum->value]);
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $handler->register($dto);
                $this->addFlash('success', 'Compte créé avec succès. Vous pouvez maintenant vous connecter.');
                return $this->redirectToRoute('app_login');
            } catch (\Throwable $e) {
                // Log si besoin: $this->container->get('logger')->error($e->getMessage());
                $this->addFlash('error', 'Une erreur est survenue lors de la création du compte.');
                return $this->redirectToRoute('app_register', ['type' => $typeEnum->value]);
            }
        }

        return $this->render('security/register.html.twig', [
            'form' => $form->createView(),
            'type' => $typeEnum->value,
        ]);
    }
}
