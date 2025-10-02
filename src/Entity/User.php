<?php

namespace App\Entity;

use App\Enum\UserType;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    /**
     * @var list<string>
     */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255)]
    private ?string $firstName = null;

    #[ORM\Column(length: 255)]
    private ?string $lastName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $country = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?bool $isVerified = null;

    #[ORM\Column(enumType: UserType::class)]
    private UserType $type = UserType::STUDENT;



    /**
     * @var Collection<int, Booking>
     */
    #[ORM\OneToMany(targetEntity: Booking::class, mappedBy: 'student')]
    private Collection $bookings;

    // --- NEW: relations bi-directionnelles vers les profils ---
    #[ORM\OneToOne(mappedBy: 'user', targetEntity: TeacherProfile::class, cascade: ['persist', 'remove'])]
    private ?TeacherProfile $teacherProfile = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: StudentProfile::class, cascade: ['persist', 'remove'])]
    private ?StudentProfile $studentProfile = null;

    public function __construct()
    {
        $this->bookings = new ArrayCollection();
    }

    // ---------- Getters/Setters de base ----------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }
    public function setEmail(string $email): static
    {
        $this->email = $email;
        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';
        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;
        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }
    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }

    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', (string) $this->password);
        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, sera supprimé en Symfony 8
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }
    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;
        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }
    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;
        return $this;
    }

    public function getFullName(): string
    {
        return trim(($this->firstName ?? '') . ' ' . ($this->lastName ?? ''));
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }
    public function setCountry(?string $country): static
    {
        $this->country = $country;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function isVerified(): ?bool
    {
        return $this->isVerified;
    }
    public function setIsVerified(?bool $isVerified): static
    {
        $this->isVerified = $isVerified;
        return $this;
    }

    // ---------- Type d’utilisateur + helpers ----------

    public function getType(): UserType
    {
        return $this->type;
    }

    public function setType(UserType $type): static
    {
        $this->type = $type;
        $this->roles = match ($type) {
            UserType::TEACHER => ['ROLE_TEACHER'],
            UserType::STUDENT => ['ROLE_STUDENT'],
            UserType::PARENT  => ['ROLE_PARENT'],
            UserType::ADMIN   => ['ROLE_ADMIN'],
        };
        return $this;
    }

    public function isTeacher(): bool
    {
        return $this->type === UserType::TEACHER;
    }
    public function isStudent(): bool
    {
        return $this->type === UserType::STUDENT;
    }
    public function isParent(): bool
    {
        return $this->type === UserType::PARENT;
    }
    public function isAdmin(): bool
    {
        return $this->type === UserType::ADMIN;
    }

    // ---------- Relations existantes ----------

    /**
     * @return Collection<int, Booking>
     */
    public function getBookings(): Collection
    {
        return $this->bookings;
    }

    public function addBooking(Booking $booking): static
    {
        if (!$this->bookings->contains($booking)) {
            $this->bookings->add($booking);
            $booking->setStudent($this);
        }
        return $this;
    }

    public function removeBooking(Booking $booking): static
    {
        if ($this->bookings->removeElement($booking)) {
            if ($booking->getStudent() === $this) {
                $booking->setStudent(null);
            }
        }
        return $this;
    }

    // ---------- NEW: Profils Teacher/Student (bi-directionnels) ----------

    public function getTeacherProfile(): ?TeacherProfile
    {
        return $this->teacherProfile;
    }

    public function setTeacherProfile(?TeacherProfile $teacherProfile): static
    {
        if ($this->teacherProfile && $this->teacherProfile !== $teacherProfile) {
            $this->teacherProfile->setUser(null);
        }
        $this->teacherProfile = $teacherProfile;

        if ($teacherProfile && $teacherProfile->getUser() !== $this) {
            $teacherProfile->setUser($this);
        }

        return $this;
    }

    public function getStudentProfile(): ?StudentProfile
    {
        return $this->studentProfile;
    }

    public function setStudentProfile(?StudentProfile $studentProfile): static
    {
        if ($this->studentProfile && $this->studentProfile !== $studentProfile) {
            $this->studentProfile->setUser(null);
        }
        $this->studentProfile = $studentProfile;

        if ($studentProfile && $studentProfile->getUser() !== $this) {
            $studentProfile->setUser($this);
        }

        return $this;
    }

    // ---------- Lifecycle ----------

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        if (null === $this->createdAt) {
            $this->createdAt = new \DateTimeImmutable();
        }
        if (empty($this->roles)) {
            $this->setType($this->type ?? UserType::STUDENT);
        }
        if ($this->isVerified === null) {
            $this->isVerified = false;
        }
    }
}
