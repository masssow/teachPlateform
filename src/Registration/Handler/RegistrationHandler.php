<?php

namespace App\Registration\Handler;

use App\Entity\User;
use App\Enum\UserType;
use App\Entity\StudentProfile;
use App\Entity\TeacherProfile;
use App\Sanitizer\HtmlFieldSanitizer;
use Doctrine\ORM\EntityManagerInterface;
use App\Registration\DTO\RegistrationRequest;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RegistrationHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private HtmlFieldSanitizer $sanitizer
    ) {}

    public function register(RegistrationRequest $dto): User
    {
        // Anti-bot simple
        if (!empty($dto->_hp)) {
            throw new \RuntimeException('Invalid submission.');
        }
        if ($dto->_t0 && (time() - (int) $dto->_t0) < 2) {
            throw new \RuntimeException('Too fast.');
        }

        // ---- USER ----
        $user = (new User())
            ->setType($dto->type)
            ->setEmail(strtolower(trim((string) $dto->email)))
            ->setFirstName(trim((string) $dto->firstname))
            ->setLastName(trim((string) $dto->lastname))
            ->setCreatedAt(new \DateTimeImmutable());

        $user->setPassword(
            $this->hasher->hashPassword($user, (string) $dto->plainPassword)
        );

        // ---- PROF (Teacher) ----
        if ($dto->type === UserType::TEACHER) {
            $tp = (new TeacherProfile())
                ->setBio($this->sanitizer->sanitize((string) ($dto->teacherBio ?? '')))
                ->setKycStatus('PENDING')
                ->setCreatedAt(new \DateTimeImmutable());

            // "Arabe, Français" -> ['Arabe','Français']
            if (!empty($dto->teacherLanguages)) {
                $langs = array_values(array_filter(array_map(
                    static fn($s) => trim((string) $s),
                    is_array($dto->teacherLanguages)
                        ? $dto->teacherLanguages
                        : explode(',', (string) $dto->teacherLanguages)
                ), static fn($v) => $v !== ''));
                $tp->setLanguages($langs);
            }

            if ($dto->teacherPricePerHour !== null && $dto->teacherPricePerHour !== '') {
                $tp->setPricePerHour((float) $dto->teacherPricePerHour);
            }

            // Lier les deux côtés (déclenche aussi $tp->setUser($user) via le setter de User)
            $user->setTeacherProfile($tp);
        }

        // ---- ÉLÈVE / PARENT ----
        if ($dto->type === UserType::STUDENT || $dto->type === UserType::PARENT) {
            $sp = (new StudentProfile())
                ->setLevel($dto->studentLevel ?? null)
                ->setAge($dto->studentAge ?? null);

            // Lier les deux côtés
            $user->setStudentProfile($sp);
        }

        // Grâce aux cascades sur User->teacherProfile / studentProfile, ceci suffit :
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
