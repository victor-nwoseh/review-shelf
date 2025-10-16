<?php

namespace App\Controller\Api;

use App\Attribute\RateLimited;
use App\Controller\AbstractApiController;
use App\Entity\Book;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use JMS\Serializer\SerializerInterface;
use JMS\Serializer\SerializationContext;
use Psr\Log\LoggerInterface;
use OpenApi\Annotations as OA;
use Nelmio\ApiDocBundle\Annotation\Model;
use Nelmio\ApiDocBundle\Annotation\Security;

/**
 * @OA\Tag(name="Books")
 */
#[Route('/api/v1')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[RateLimited('api_books')]
class BookController extends AbstractApiController
{
    private const CACHE_MAX_AGE = 3600; // 1 hour

    public function __construct(
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
        SerializerInterface $serializer
    ) {
        parent::__construct($serializer);
    }

    /**
     * Check API health status
     * 
     * @OA\Get(
     *     path="/api/v1/health",
     *     summary="Check API health status",
     *     tags={"Health"},
     *     @OA\Response(
     *         response=200,
     *         description="API is healthy",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="ok")
     *         )
     *     )
     * )
     */
    #[Route('/health', methods: ['GET'])]
    public function health(): Response
    {
        return $this->jsonResponse(['status' => 'ok']);
    }

    /**
     * List all books with pagination
     * 
     * @OA\Get(
     *     path="/api/v1/books",
     *     summary="Get a paginated list of books",
     *     tags={"Books"},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Number of items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="sort",
     *         in="query",
     *         description="Sort field",
     *         required=false,
     *         @OA\Schema(type="string", enum={"title", "author", "genre"})
     *     ),
     *     @OA\Parameter(
     *         name="direction",
     *         in="query",
     *         description="Sort direction",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"}, default="asc")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Returns a paginated list of books",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref=@Model(type=Book::class, groups={"list"}))),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="current_page", type="integer"),
     *                 @OA\Property(property="per_page", type="integer"),
     *                 @OA\Property(property="total_items", type="integer"),
     *                 @OA\Property(property="total_pages", type="integer")
     *             ),
     *             @OA\Property(property="links", type="object",
     *                 @OA\Property(property="self", type="string"),
     *                 @OA\Property(property="first", type="string"),
     *                 @OA\Property(property="last", type="string"),
     *                 @OA\Property(property="prev", type="string", nullable=true),
     *                 @OA\Property(property="next", type="string", nullable=true)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - JWT Token not found or invalid"
     *     )
     * )
     * @Security(name="Bearer")
     */
    #[Route('/books', methods: ['GET'])]
    public function list(Request $request): Response
    {
        // Get pagination parameters
        $page = max(1, $request->query->getInt('page', 1));
        $limit = max(1, min(50, $request->query->getInt('limit', 10))); // Cap at 50 items per page
        $sort = $request->query->get('sort');
        $direction = strtolower($request->query->get('direction', 'asc'));

        // Get filter parameters
        $criteria = [
            'title' => $request->query->get('title'),
            'author' => $request->query->get('author'),
            'genre' => $request->query->get('genre')
        ];

        // Validate direction
        if (!in_array($direction, ['asc', 'desc'])) {
            $direction = 'asc';
        }

        // Get filtered, paginated and sorted results
        $repository = $this->entityManager->getRepository(Book::class);
        
        // Apply filters first
        $filteredBooks = $repository->findBooksBySearchCriteria($criteria);
        
        // Calculate pagination
        $totalItems = count($filteredBooks);
        $totalPages = ceil($totalItems / $limit);
        $offset = ($page - 1) * $limit;
        $items = array_slice($filteredBooks, $offset, $limit);

        // Build response with HATEOAS links
        $response = [
            'data' => $items,
            'meta' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total_items' => $totalItems,
                'total_pages' => $totalPages
            ],
            'links' => [
                'self' => sprintf('/api/v1/books?page=%d&limit=%d', $page, $limit),
                'first' => sprintf('/api/v1/books?page=1&limit=%d', $limit),
                'last' => sprintf('/api/v1/books?page=%d&limit=%d', $totalPages, $limit),
                'prev' => $page > 1 ? sprintf('/api/v1/books?page=%d&limit=%d', $page - 1, $limit) : null,
                'next' => $page < $totalPages ? sprintf('/api/v1/books?page=%d&limit=%d', $page + 1, $limit) : null
            ]
        ];

        // Add filter and sort parameters to links
        $queryParams = [];
        if ($sort) {
            $queryParams[] = sprintf('sort=%s&direction=%s', $sort, $direction);
        }
        if ($criteria['author']) {
            $queryParams[] = sprintf('author=%s', urlencode($criteria['author']));
        }
        if ($criteria['title']) {
            $queryParams[] = sprintf('title=%s', urlencode($criteria['title']));
        }
        if ($criteria['genre']) {
            $queryParams[] = sprintf('genre=%s', urlencode($criteria['genre']));
        }
        
        if (!empty($queryParams)) {
            $queryString = '&' . implode('&', $queryParams);
            foreach ($response['links'] as &$link) {
                if ($link !== null) {
                    $link .= $queryString;
                }
            }
        }

        $context = SerializationContext::create()
            ->setGroups(['list'])
            ->enableMaxDepthChecks();
        
        $apiResponse = $this->jsonResponse($response, Response::HTTP_OK, [], $context);
        $apiResponse->setPublic();
        $apiResponse->setMaxAge(self::CACHE_MAX_AGE);
        $apiResponse->headers->addCacheControlDirective('must-revalidate', true);
        
        return $apiResponse;
    }

    /**
     * Get a specific book by ID
     * 
     * @OA\Get(
     *     path="/api/v1/books/{id}",
     *     summary="Get a specific book",
     *     tags={"Books"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of book to return",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Returns the requested book",
     *         @OA\JsonContent(ref=@Model(type=Book::class, groups={"detail"}))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Book not found"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - JWT Token not found or invalid"
     *     ),
     *     @OA\Response(
     *         response=304,
     *         description="Not Modified - Book hasn't changed since last request"
     *     )
     * )
     * @Security(name="Bearer")
     */
    #[Route('/books/{id}', methods: ['GET'])]
    public function get(Request $request, int $id): Response
    {
        $book = $this->entityManager->getRepository(Book::class)->find($id);
        if (!$book) {
            return $this->jsonResponse(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        $context = SerializationContext::create()
            ->setGroups(['detail'])
            ->enableMaxDepthChecks();
        
        // Serialize the book to generate ETag
        $bookJson = $this->serializer->serialize($book, 'json', clone $context);
        $eTag = '"' . hash('sha256', $bookJson) . '"';

        // Log the ETag comparison
        $this->logger->info('ETag comparison', [
            'generated_etag' => $eTag,
            'request_etag' => $request->headers->get('If-None-Match'),
            'headers' => $request->headers->all(),
        ]);

        // Check if the client sent an If-None-Match header
        if ($request->headers->has('If-None-Match') && $request->headers->get('If-None-Match') === $eTag) {
            $this->logger->info('ETag match - returning 304');
            return new Response(null, Response::HTTP_NOT_MODIFIED);
        }
        
        $response = $this->jsonResponse($book, Response::HTTP_OK, [], clone $context);
        $response->setPublic();
        $response->setMaxAge(self::CACHE_MAX_AGE);
        $response->headers->addCacheControlDirective('must-revalidate', true);
        $response->setEtag($eTag);
        
        return $response;
    }
} 