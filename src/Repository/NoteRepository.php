<?php

namespace App\Repository;

use App\Entity\Note;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class NoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Note::class);
    }

    public function findAllWithSearchAndSort(?string $search = null, ?string $sort = 'createdAt', ?string $order = 'desc'): array
    {
        $qb = $this->createQueryBuilder('n');

        if ($search) {
            $qb->andWhere('n.title LIKE :search OR n.content LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        if ($sort === 'createdAt') {
            $qb->orderBy('n.createdAt', $order === 'desc' ? 'DESC' : 'ASC');
        }

        return $qb->getQuery()->getResult();
    }
}
