<?php

namespace App\Controller\Api;

use App\Controller\AbstractApiController;
use App\Dto\ReviewDto;
use App\Entity\Book;
use App\Entity\Review;
use App\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use JMS\Serializer\SerializerInterface;
use JMS\Serializer\SerializationContext;
use Exception;

#[Route('/api/v1')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class ReviewController extends AbstractApiController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
        private LoggerInterface $apiLogger,
        SerializerInterface $serializer
    ) {
        parent::__construct($serializer);
    }

    #[Route('/books/{bookId}/reviews', methods: ['GET'])]
    public function list(Request $request, int $bookId): Response
    {
        try {
            $book = $this->entityManager->getRepository(Book::class)->find($bookId);
            if (!$book) {
                $this->apiLogger->info('Book not found', ['bookId' => $bookId]);
                throw ApiException::notFound('Book not found');
            }

            // Get pagination parameters
            $page = max(1, $request->query->getInt('page', 1));
            $limit = max(1, min(50, $request->query->getInt('limit', 10))); // Cap at 50 items per page

            $reviews = $this->entityManager->getRepository(Review::class)->findBy(
                ['book' => $book],
                [],
                $limit,
                ($page - 1) * $limit
            );

            // Get total count for pagination
            $totalItems = $this->entityManager->getRepository(Review::class)->count(['book' => $book]);
            $totalPages = ceil($totalItems / $limit);

            $response = [
                'data' => $reviews,
                'meta' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total_items' => $totalItems,
                    'total_pages' => $totalPages
                ],
                'links' => [
                    'self' => sprintf('/api/v1/books/%d/reviews?page=%d&limit=%d', $bookId, $page, $limit),
                    'first' => sprintf('/api/v1/books/%d/reviews?page=1&limit=%d', $bookId, $limit),
                    'last' => sprintf('/api/v1/books/%d/reviews?page=%d&limit=%d', $bookId, $totalPages, $limit),
                    'prev' => $page > 1 ? sprintf('/api/v1/books/%d/reviews?page=%d&limit=%d', $bookId, $page - 1, $limit) : null,
                    'next' => $page < $totalPages ? sprintf('/api/v1/books/%d/reviews?page=%d&limit=%d', $bookId, $page + 1, $limit) : null
                ]
            ];

            $this->apiLogger->info('Retrieved reviews for book', [
                'bookId' => $bookId,
                'page' => $page,
                'limit' => $limit,
                'total' => $totalItems
            ]);

            $context = SerializationContext::create()
                ->setGroups(['list'])
                ->enableMaxDepthChecks();
            return $this->jsonResponse($response, Response::HTTP_OK, [], $context);
        } catch (Exception $e) {
            $this->apiLogger->error('Error retrieving reviews', [
                'bookId' => $bookId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    #[Route('/books/{bookId}/reviews/{reviewId}', methods: ['GET'])]
    public function get(int $bookId, int $reviewId): Response
    {
        try {
            $review = $this->entityManager->getRepository(Review::class)->findOneBy([
                'id' => $reviewId,
                'book' => $bookId
            ]);

            if (!$review) {
                $this->apiLogger->info('Review not found', [
                    'bookId' => $bookId,
                    'reviewId' => $reviewId
                ]);
                throw ApiException::notFound('Review not found');
            }

            $this->apiLogger->info('Retrieved review', [
                'bookId' => $bookId,
                'reviewId' => $reviewId
            ]);

            $context = SerializationContext::create()
                ->setGroups(['detail'])
                ->enableMaxDepthChecks();
            return $this->jsonResponse($review, Response::HTTP_OK, [], $context);
        } catch (Exception $e) {
            $this->apiLogger->error('Error retrieving review', [
                'bookId' => $bookId,
                'reviewId' => $reviewId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    #[Route('/books/{bookId}/reviews', methods: ['POST'])]
    public function create(Request $request, int $bookId): Response
    {
        try {
            $book = $this->entityManager->getRepository(Book::class)->find($bookId);
            if (!$book) {
                $this->apiLogger->info('Book not found for review creation', ['bookId' => $bookId]);
                throw ApiException::notFound('Book not found');
            }

            /** @var ReviewDto $reviewDto */
            $reviewDto = $this->serializer->deserialize($request->getContent(), ReviewDto::class, 'json');

            $violations = $this->validator->validate($reviewDto);
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[$violation->getPropertyPath()] = $violation->getMessage();
                }
                $this->apiLogger->info('Review validation failed', [
                    'bookId' => $bookId,
                    'errors' => $errors
                ]);
                throw ApiException::badRequest('Validation failed', $errors);
            }

            $review = new Review();
            $review->setBook($book);
            $review->setReviewer($this->getUser());
            $review->setReviewText($reviewDto->getContent());
            $review->setStarRating($reviewDto->getRating());

            $this->entityManager->persist($review);
            $this->entityManager->flush();

            $this->apiLogger->info('Review created', [
                'bookId' => $bookId,
                'reviewId' => $review->getId()
            ]);

            $context = SerializationContext::create()
                ->setGroups(['detail'])
                ->enableMaxDepthChecks();
            return $this->jsonResponse($review, Response::HTTP_CREATED, [], $context);
        } catch (Exception $e) {
            $this->apiLogger->error('Error creating review', [
                'bookId' => $bookId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    #[Route('/books/{bookId}/reviews/{reviewId}', methods: ['PUT'])]
    public function update(Request $request, int $bookId, int $reviewId): Response
    {
        try {
            $review = $this->entityManager->getRepository(Review::class)->findOneBy([
                'id' => $reviewId,
                'book' => $bookId
            ]);

            if (!$review) {
                $this->apiLogger->info('Review not found for update', [
                    'bookId' => $bookId,
                    'reviewId' => $reviewId
                ]);
                throw ApiException::notFound('Review not found');
            }

            /** @var ReviewDto $reviewDto */
            $reviewDto = $this->serializer->deserialize($request->getContent(), ReviewDto::class, 'json');

            $violations = $this->validator->validate($reviewDto);
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[$violation->getPropertyPath()] = $violation->getMessage();
                }
                $this->apiLogger->info('Review update validation failed', [
                    'bookId' => $bookId,
                    'reviewId' => $reviewId,
                    'errors' => $errors
                ]);
                throw ApiException::badRequest('Validation failed', $errors);
            }

            $review->setReviewText($reviewDto->getContent());
            $review->setStarRating($reviewDto->getRating());

            $this->entityManager->flush();

            $this->apiLogger->info('Review updated', [
                'bookId' => $bookId,
                'reviewId' => $reviewId
            ]);

            $context = SerializationContext::create()
                ->setGroups(['detail'])
                ->enableMaxDepthChecks();
            return $this->jsonResponse($review, Response::HTTP_OK, [], $context);
        } catch (Exception $e) {
            $this->apiLogger->error('Error updating review', [
                'bookId' => $bookId,
                'reviewId' => $reviewId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    #[Route('/books/{bookId}/reviews/{reviewId}', methods: ['DELETE'])]
    public function delete(int $bookId, int $reviewId): Response
    {
        try {
            $book = $this->entityManager->getRepository(Book::class)->find($bookId);
            if (!$book) {
                $this->apiLogger->info('Book not found for review deletion', ['bookId' => $bookId]);
                throw ApiException::notFound('Book not found');
            }

            $review = $this->entityManager->getRepository(Review::class)->findOneBy([
                'id' => $reviewId,
                'book' => $book
            ]);

            if (!$review) {
                $this->apiLogger->info('Review not found for deletion', [
                    'bookId' => $bookId,
                    'reviewId' => $reviewId
                ]);
                throw ApiException::notFound('Review not found');
            }

            $this->entityManager->remove($review);
            $this->entityManager->flush();

            $this->apiLogger->info('Review deleted', [
                'bookId' => $bookId,
                'reviewId' => $reviewId
            ]);

            return new Response(null, Response::HTTP_NO_CONTENT);
        } catch (Exception $e) {
            $this->apiLogger->error('Error deleting review', [
                'bookId' => $bookId,
                'reviewId' => $reviewId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
} 