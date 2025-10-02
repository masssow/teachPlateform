<?php

namespace App\Repository;

use App\Entity\TeacherProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TeacherProfile>
 */
class TeacherProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TeacherProfile::class);
    }

    //    /**
    //     * @return TeacherProfile[] Returns an array of TeacherProfile objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('t.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    public function findWithFiltersAndAvailability(array $filters): array
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.availabilitySlots', 's')->addSelect('s')
            ->leftJoin('t.user', 'u')->addSelect('u');

        if (!empty($filters['subject'])) {
            $qb->andWhere(':subject MEMBER OF t.subjects')
                ->setParameter('subject', $filters['subject']);
        }

        if (!empty($filters['language'])) {
            $qb->andWhere(':language MEMBER OF t.languages')
                ->setParameter('language', $filters['language']);
        }

        if (!empty($filters['q'])) {
            $qb->andWhere('LOWER(u.firstName) LIKE :q OR LOWER(u.lastName) LIKE :q')
                ->setParameter('q', '%' . strtolower($filters['q']) . '%');
        }

        return $qb->getQuery()->getResult();
    }


    public function findWithAvailability(int $id): ?TeacherProfile
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.availabilitySlots', 's')->addSelect('s')
            ->leftJoin('t.user', 'u')->addSelect('u')
            ->andWhere('t.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findPublicTeachersForList(): array
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.user', 'u')->addSelect('u')
            ->orderBy('t.createdAt', 'DESC')
            ->getQuery()->getResult();
    }
}