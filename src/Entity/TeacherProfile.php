<?php

namespace App\Entity;

use App\Repository\TeacherProfileRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: TeacherProfileRepository::class)]
#[Vich\Uploadable]
class TeacherProfile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Propriétaire de la relation (FK sur teacher_profile.user_id)
    #[ORM\OneToOne(inversedBy: 'teacherProfile')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $bio = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $languages = [];

    #[ORM\Column(type: Types::ARRAY, nullable: true)]
    private ?array $subjects = null;

    #[ORM\Column(nullable: true)]
    private ?int $pricePerHour = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $kycStatus = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $kycDocuments = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    // (Optionnel / à supprimer si non utilisé)
    #[ORM\ManyToOne(inversedBy: 'bookingAsTeacher')]
    private ?Booking $booking = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageName = null;

    #[Vich\UploadableField(mapping: 'teacherProfile', fileNameProperty: 'imageName')]
    private ?File $imageFile = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, AvailabilitySlot>
     */
    #[ORM\OneToMany(mappedBy: 'teacher', targetEntity: AvailabilitySlot::class)]
    private Collection $availabilitySlots;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $timezone = null;

    public function __construct()
    {
        $this->availabilitySlots = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $this->bio = $bio;
        return $this;
    }

    public function getLanguages(): ?array
    {
        return $this->languages;
    }

    public function setLanguages(?array $languages): static
    {
        $this->languages = $languages;
        return $this;
    }

    public function getSubjects(): ?array
    {
        return $this->subjects;
    }

    public function setSubjects(?array $subjects): static
    {
        $this->subjects = $subjects;
        return $this;
    }

    public function getPricePerHour(): ?int
    {
        return $this->pricePerHour;
    }

    public function setPricePerHour(?int $pricePerHour): static
    {
        $this->pricePerHour = $pricePerHour;
        return $this;
    }

    public function getKycStatus(): ?string
    {
        return $this->kycStatus;
    }

    public function setKycStatus(?string $kycStatus): static
    {
        $this->kycStatus = $kycStatus;
        return $this;
    }

    public function getKycDocuments(): ?string
    {
        return $this->kycDocuments;
    }

    public function setKycDocuments(?string $kycDocuments): static
    {
        $this->kycDocuments = $kycDocuments;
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

    public function getBooking(): ?Booking
    {
        return $this->booking;
    }

    public function setBooking(?Booking $booking): static
    {
        $this->booking = $booking;
        return $this;
    }

    public function getImageName(): ?string
    {
        return $this->imageName;
    }

    public function setImageName(?string $imageName): static
    {
        $this->imageName = $imageName;
        return $this;
    }

    public function setImageFile(?File $imageFile = null): void
    {
        $this->imageFile = $imageFile;

        if (null !== $imageFile) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    /** @return Collection<int, AvailabilitySlot> */
    public function getAvailabilitySlots(): Collection
    {
        return $this->availabilitySlots;
    }

    public function addAvailabilitySlot(AvailabilitySlot $slot): static
    {
        if (!$this->availabilitySlots->contains($slot)) {
            $this->availabilitySlots->add($slot);
            $slot->setTeacher($this); // <-- utilise setTeacher()
        }
        return $this;
    }

    public function removeAvailabilitySlot(AvailabilitySlot $slot): static
    {
        if ($this->availabilitySlots->removeElement($slot)) {
            if ($slot->getTeacher() === $this) {
                $slot->setTeacher(null);
            }
        }
        return $this;
    }

    public function getTimezone(): ?string
    {
        return $this->timezone;
    }

    public function setTimezone(?string $timezone): static
    {
        $this->timezone = $timezone;
        return $this;
    }
}
