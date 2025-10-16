<?php

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

//    /**
//     * @return Book[] Returns an array of Book objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('b.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Book
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }

    public function findBooksBySearchCriteria($criteria)
    {
        $qb = $this->createQueryBuilder('b');

        if (!empty($criteria['title'])) {
            $qb->andWhere('b.bookTitle LIKE :title')
               ->setParameter('title', '%' . $criteria['title'] . '%');
        }
        if (!empty($criteria['author'])) {
            $qb->andWhere('LOWER(b.author) LIKE LOWER(:author)')
               ->setParameter('author', '%' . $criteria['author'] . '%');
        }
        if (!empty($criteria['genre'])) {
            $qb->andWhere('b.genre = :genre')
               ->setParameter('genre', $criteria['genre']);
        }
       
        return $qb->getQuery()->getResult();
    }

    public function findDistinctGenres()
    {
        $result = $this->createQueryBuilder('b')
            ->select('b.genre')
            ->distinct(true)
            ->getQuery()
            ->getArrayResult();

        return array_column($result, 'genre');
    }

    public function findPaginatedAndSorted(int $page, int $limit, ?string $sort = null, string $direction = 'ASC'): array
    {
        $qb = $this->createQueryBuilder('b');

        // Apply sorting if specified
        if ($sort) {
            // Map frontend field names to entity properties
            $sortFieldMap = [
                'title' => 'b.bookTitle',
                'author' => 'b.author',
                'genre' => 'b.genre',
                'rating' => 'b.starRating'
            ];

            $sortField = $sortFieldMap[$sort] ?? 'b.id';
            $qb->orderBy($sortField, strtoupper($direction));
        }

        // Calculate offset
        $firstResult = ($page - 1) * $limit;

        // Get total items before applying pagination
        $countQuery = clone $qb;
        $totalItems = $countQuery->select('COUNT(b.id)')
            ->getQuery()
            ->getSingleScalarResult();

        // Apply pagination
        $qb->setFirstResult($firstResult)
           ->setMaxResults($limit);

        return [
            'items' => $qb->getQuery()->getResult(),
            'total_items' => $totalItems,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($totalItems / $limit)
        ];
    }
}
