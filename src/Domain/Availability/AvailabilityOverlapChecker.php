<?php
// src/Domain/Availability/AvailabilityOverlapChecker.php
namespace App\Domain\Availability;

use App\Entity\TeacherProfile;
use App\Entity\AvailabilitySlot;
use Doctrine\ORM\EntityManagerInterface;

final class AvailabilityOverlapChecker
{
    public function __construct(private EntityManagerInterface $em) {}

    public function hasOverlap(TeacherProfile $teacher, \DateTimeImmutable $startUtc, \DateTimeImmutable $endUtc): bool
    {
        // requête simple: existe un slot du même prof pour lequel
        // (start < $endUtc) AND (end > $startUtc)
        $qb = $this->em->createQueryBuilder()
            ->select('COUNT(s.id)')
            ->from(AvailabilitySlot::class, 's')   // <-- utilise la classe plutôt que 'App:AvailabilitySlot'
            ->where('s.teacher = :t')
            ->andWhere('s.startAt < :end')
            ->andWhere('s.endAt   > :start')
            ->setParameter('t', $teacher)
            ->setParameter('start', $startUtc)
            ->setParameter('end', $endUtc);

        return (int)$qb->getQuery()->getSingleScalarResult() > 0;
    }
}
