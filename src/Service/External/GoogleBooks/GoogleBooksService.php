<?php

namespace App\Service\External\GoogleBooks;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use App\Service\External\GoogleBooks\dto\GoogleBookDetails;
use App\Service\External\GoogleBooks\Exception\GoogleBooksException;

class GoogleBooksService
{
    private const API_BASE_URL = 'https://www.googleapis.com/books/v1';

    public function __construct(
        private readonly ClientInterface $client,
        private readonly string $apiKey
    ) {
    }

    public function searchBooks(string $query): array
    {
        try {
            $response = $this->client->request(
                'GET',
                self::API_BASE_URL . '/volumes',
                [
                    'query' => [
                        'q' => $query,
                        'key' => $this->apiKey,
                    ]
                ]
            );

            return json_decode($response->getBody()->getContents(), true);
        } catch (GuzzleException $e) {
            throw new \RuntimeException('Failed to fetch books from Google Books API: ' . $e->getMessage());
        }
    }

    public function getBookDetails(string $googleId): GoogleBookDetails
    {
        try {
            $response = $this->client->request(
                'GET',
                self::API_BASE_URL . "/volumes/{$googleId}",
                [
                    'query' => [
                        'key' => $this->apiKey,
                    ]
                ]
            );

            $data = json_decode($response->getBody()->getContents(), true);
            $book = new GoogleBookDetails();
            $book->setId($data['id'] ?? null)
                 ->setTitle($data['volumeInfo']['title'] ?? null)
                 ->setAuthor(isset($data['volumeInfo']['authors'][0]) ? $data['volumeInfo']['authors'][0] : null)
                 ->setDescription($this->sanitizeDescription($data['volumeInfo']['description'] ?? null))
                 ->setThumbnail($data['volumeInfo']['imageLinks']['thumbnail'] ?? null)
                 ->setPageCount($data['volumeInfo']['pageCount'] ?? null)
                 ->setGenre(isset($data['volumeInfo']['categories'][0]) ? $this->mapGenre($data['volumeInfo']['categories'][0]) : null);

            return $book;
        } catch (GuzzleException $e) {
            throw new GoogleBooksException('Failed to get book details: ' . $e->getMessage());
        }
    }

    private function sanitizeDescription(?string $description): ?string
    {
        if ($description === null) {
            return null;
        }

        // Remove HTML tags
        $description = strip_tags($description);
        // Convert HTML entities to their corresponding characters
        $description = html_entity_decode($description);
        // Normalize whitespace
        $description = preg_replace('/\s+/', ' ', $description);
        return trim($description);
    }

    private function mapGenre(?string $googleCategory): ?string
    {
        if ($googleCategory === null) {
            return null;
        }

        // Map Google Books categories to your application's genres
        $genreMap = [
            'Fiction' => ['Fiction', 'Novel', 'Literature'],
            'Non-Fiction' => ['Non-Fiction', 'Biography', 'History', 'Science'],
            'Mystery' => ['Mystery', 'Detective', 'Crime', 'Thriller'],
            'Science Fiction' => ['Science Fiction', 'Sci-Fi', 'Fantasy'],
            'Romance' => ['Romance', 'Love Stories'],
            'Fantasy' => ['Fantasy', 'Magic', 'Dragons'],
            'Thriller' => ['Thriller', 'Suspense', 'Horror'],
            'Historical Fiction' => ['Historical Fiction', 'Historical'],
            'Biography' => ['Biography', 'Autobiography', 'Memoir'],
            'Horror' => ['Horror', 'Ghost Stories', 'Supernatural']
        ];

        // Normalize the category
        $category = strtolower(trim($googleCategory));

        // Find matching genre
        foreach ($genreMap as $genre => $categories) {
            foreach ($categories as $cat) {
                if (str_contains(strtolower($category), strtolower($cat))) {
                    return $genre;
                }
            }
        }

        // Default to Fiction if no match found
        return 'Fiction';
    }
} 