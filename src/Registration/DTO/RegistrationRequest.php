<?php

namespace App\Registration\DTO;

use App\Enum\UserType;
use Symfony\Component\Validator\Constraints as Assert;

class RegistrationRequest
{
    #[Assert\NotBlank] #[Assert\Email] public string $email = '';
    #[Assert\NotBlank] #[Assert\Length(min: 8)] public string $plainPassword = '';
    #[Assert\NotBlank] public string $firstname = '';
    #[Assert\NotBlank] public string $lastname = '';
    public ?string $phone = null;

    #[Assert\NotNull] public UserType $type = UserType::STUDENT;

    // Champs prof
    public ?string $teacherBio = null;
    public ?int $teacherPricePerHour = null;
    public ?string $teacherLanguages = null;
    public ?string $teacherCountry = null;

    // Champs élève
    public ?string $studentLevel = null;
    public ?int $studentAge = null;

    // Anti-spam
    public ?string $_hp = null;   // honeypot
    public ?int $_t0 = null;      // timestamp de départ
}
