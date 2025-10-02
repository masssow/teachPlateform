<?php

namespace App\Repository;

use App\Entity\TeacherProfile;
use App\Entity\AvailabilitySlot;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use DateTimeImmutable;


/**
 * @extends ServiceEntityRepository<AvailabilitySlot>
 */
class AvailabilitySlotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AvailabilitySlot::class);
    }

    /**
     * Retourne true s'il existe un créneau qui chevauche [startUtc, endUtc] pour ce prof.
     * Condition d’overlap: (startAt < :end) AND (endAt > :start)
     */
    public function existsOverlap(TeacherProfile $teacher, \DateTimeImmutable $startUtc, \DateTimeImmutable $endUtc): bool
    {
        $qb = $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.teacher = :t')
            ->andWhere('s.startAt < :end')
            ->andWhere('s.endAt   > :start')
            ->setParameter('t', $teacher)
            ->setParameter('start', $startUtc)
            ->setParameter('end', $endUtc);

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * (Optionnel) Récupérer les slots d’un prof dans une fenêtre de temps.
     */
    public function findForTeacherInRange(TeacherProfile $teacher, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.teacher = :t')
            ->andWhere('s.startAt >= :from')
            ->andWhere('s.endAt   <= :to')
            ->setParameter('t', $teacher)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('s.startAt', 'ASC')
            ->getQuery()->getResult();
    }
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('a.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    public function findForTeacherProfileByStatus(TeacherProfile $t, string $status, int $limit = 10): array
    {
        return $this->createQueryBuilder('b')
            ->innerJoin('b.slot', 's')
            ->where('s.teacher = :t')
            ->andWhere('b.status = :s')
            ->setParameter('t', $t)
            ->setParameter('s', $status)
            ->orderBy('b.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }

    public function findAllForTeacher(TeacherProfile $teacher, int $limit = 200, string $order = 'ASC'): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.teacher = :t')
            ->setParameter('t', $teacher)
            ->orderBy('s.startAt', $order)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findUpcomingForTeacher(TeacherProfile $teacher, DateTimeImmutable $fromUtc, int $limit = 200): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.teacher = :t')
            ->andWhere('s.endAt >= :from')
            ->setParameter('t', $teacher)
            ->setParameter('from', $fromUtc)
            ->orderBy('s.startAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
    //    public function findOneBySomeField($value): ?AvailabilitySlot
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
