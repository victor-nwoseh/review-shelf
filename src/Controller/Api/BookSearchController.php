<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Service\External\GoogleBooks\GoogleBooksService;
use App\Service\External\GoogleBooks\Exception\GoogleBooksException;

class BookSearchController extends AbstractController
{
    #[Route('/api/books/search', name: 'api_book_search', methods: ['GET'])]
    public function search(Request $request, GoogleBooksService $service): JsonResponse
    {
        $query = $request->query->get('q');
        if (empty($query)) {
            return $this->json(['error' => 'Search query cannot be empty'], 400);
        }

        try {
            $response = $service->searchBooks($query);
            
            if (!isset($response['items']) || !is_array($response['items'])) {
                return $this->json([]);
            }

            $books = array_map(function($item) {
                return [
                    'id' => $item['id'] ?? null,
                    'title' => $item['volumeInfo']['title'] ?? null,
                    'author' => isset($item['volumeInfo']['authors'][0]) ? $item['volumeInfo']['authors'][0] : null,
                    'thumbnail' => isset($item['volumeInfo']['imageLinks']['thumbnail']) ? 
                        $item['volumeInfo']['imageLinks']['thumbnail'] : null,
                    'pageCount' => $item['volumeInfo']['pageCount'] ?? null,
                    'description' => isset($item['volumeInfo']['description']) ? 
                        strip_tags($item['volumeInfo']['description']) : null,
                    'genre' => isset($item['volumeInfo']['categories'][0]) ? 
                        $item['volumeInfo']['categories'][0] : null
                ];
            }, $response['items']);

            return $this->json($books);
        } catch (GoogleBooksException $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    #[Route('/api/books/{googleId}/details', name: 'api_book_details', methods: ['GET'])]
    public function details(string $googleId, GoogleBooksService $service): JsonResponse
    {
        try {
            $book = $service->getBookDetails($googleId);
            return $this->json([
                'id' => $book->getId(),
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'description' => $book->getDescription(),
                'thumbnail' => $book->getThumbnail(),
                'pageCount' => $book->getPageCount(),
                'genre' => $book->getGenre()
            ]);
        } catch (GoogleBooksException $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }
} 