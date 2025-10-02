<?php

namespace App\Entity;

use App\Repository\BookingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    private ?User $student = null;

    // ⬇️ ICI: on enlève inversedBy pour éviter le conflit avec User#bookings (qui référence "student")
    #[ORM\ManyToOne(targetEntity: User::class)]
    private ?User $teacher = null;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    private ?AvailabilitySlot $slot = null;

    #[ORM\Column(length: 255)]
    private ?string $status = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $PaidAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $StripeSessionId = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $visioLink = null;

    #[ORM\Column(length: 255)]
    private ?string $visioProvider = null;

    /**
     * @var Collection<int, TeacherProfile>
     */
    #[ORM\OneToMany(targetEntity: TeacherProfile::class, mappedBy: 'booking')]
    private Collection $bookingAsTeacher;

    public function __construct()
    {
        $this->bookingAsTeacher = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStudent(): ?User
    {
        return $this->student;
    }

    public function setStudent(?User $student): static
    {
        $this->student = $student;

        return $this;
    }

    public function getTeacher(): ?User
    {
        return $this->teacher;
    }

    public function setTeacher(?User $teacher): static
    {
        $this->teacher = $teacher;

        return $this;
    }

    public function getSlot(): ?AvailabilitySlot
    {
        return $this->slot;
    }

    public function setSlot(?AvailabilitySlot $slot): static
    {
        $this->slot = $slot;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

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

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->PaidAt;
    }

    public function setPaidAt(?\DateTimeImmutable $PaidAt): static
    {
        $this->PaidAt = $PaidAt;

        return $this;
    }

    public function getStripeSessionId(): ?int
    {
        return $this->StripeSessionId;
    }

    public function setStripeSessionId(?int $StripeSessionId): static
    {
        $this->StripeSessionId = $StripeSessionId;

        return $this;
    }

    public function getVisionLink(): ?string
    {
        return $this->visioLink;
    }

    public function setVisioLink(?string $visioLink): static
    {
        $this->visioLink = $visioLink;

        return $this;
    }

    public function getVisioProvider(): ?string
    {
        return $this->visioProvider;
    }

    public function setVisioProvider(string $visioProvider): static
    {
        $this->visioProvider = $visioProvider;

        return $this;
    }

    /**
     * @return Collection<int, TeacherProfile>
     */
    public function getBookingAsTeacher(): Collection
    {
        return $this->bookingAsTeacher;
    }

    public function addBookingAsTeacher(TeacherProfile $bookingAsTeacher): static
    {
        if (!$this->bookingAsTeacher->contains($bookingAsTeacher)) {
            $this->bookingAsTeacher->add($bookingAsTeacher);
            $bookingAsTeacher->setBooking($this);
        }

        return $this;
    }

    public function removeBookingAsTeacher(TeacherProfile $bookingAsTeacher): static
    {
        if ($this->bookingAsTeacher->removeElement($bookingAsTeacher)) {
            // set the owning side to null (unless already changed)
            if ($bookingAsTeacher->getBooking() === $this) {
                $bookingAsTeacher->setBooking(null);
            }
        }

        return $this;
    }
}
