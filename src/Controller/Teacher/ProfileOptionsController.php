<?php

namespace App\Controller\Teacher;

use App\Domain\Profile\AllowedProfileCatalogInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/teacher', name: 'teacher_')]
#[IsGranted('ROLE_TEACHER')]
final class ProfileOptionsController extends AbstractController
{
    public function __construct(private AllowedProfileCatalogInterface $allowed) {}

    #[Route('/profile/meta', name: 'profile_meta', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return $this->json(
            [
                'languages' => $this->allowed->languages(),  // [{code,label}]
                'timezones' => $this->allowed->timezones(),  // [{id,label,offsetMinutes}]
            ],
            200,
            ['Cache-Control' => 'public, max-age=3600']
        );
    }
}
