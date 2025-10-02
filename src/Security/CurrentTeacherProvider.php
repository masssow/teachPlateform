<?php
// src/Security/CurrentTeacherProvider.php
namespace App\Security;

use App\Entity\User;
use App\Entity\TeacherProfile;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class CurrentTeacherProvider
{
    public function __construct(private Security $security) {}

    public function requireTeacherProfile(): TeacherProfile
    {
        $user = $this->security->getUser();
        if (!$user) {
            throw new AccessDeniedException('Vous devez être connecté.');
        }
        if (!in_array('ROLE_TEACHER', $user->getRoles(), true)) {
            throw new AccessDeniedException('Espace réservé aux professeurs.');
        }
        if (!$user instanceof User) {
            throw new AccessDeniedException('Vous devez être connecté.');
        }

        $profile = $user->getTeacherProfile();
        if (!$profile) {
            // Selon ton flux, soit on bloque, soit on redirige vers un onboarding.
            throw new BadRequestException('Profil professeur introuvable.');
        }
        return $profile;
    }
}
