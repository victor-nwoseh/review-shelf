<?php

namespace App\Service\External\OpenLibrary;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use App\Service\External\OpenLibrary\dto\OpenLibraryBookDetails;
use App\Service\External\OpenLibrary\Exception\OpenLibraryException;
use App\Entity\Book;

class OpenLibraryService
{
    private Client $client;
    private string $baseUrl;

    public function __construct(
        Client $client,
        ParameterBagInterface $params
    ) {
        $this->client = $client;
        $this->baseUrl = $params->get('app.open_library.base_url');
    }

    /**
     * Get author details from OpenLibrary
     *
     * @param Book $book The book entity containing author information
     * @return OpenLibraryBookDetails Author details from OpenLibrary
     * @throws OpenLibraryException If there's an error fetching author details
     */
    public function getAuthorDetails(Book $book): OpenLibraryBookDetails
    {
        try {
            // First, search for the author to get their key
            $searchResponse = $this->client->get($this->baseUrl . '/search/authors.json', [
                'query' => [
                    'q' => $book->getAuthor()
                ]
            ]);

            $searchData = json_decode($searchResponse->getBody()->getContents(), true);

            if (empty($searchData['docs'])) {
                throw new OpenLibraryException('Author not found in OpenLibrary');
            }

            // Get the first author's key
            $authorKey = $searchData['docs'][0]['key'];

            // Fetch detailed author information
            $authorResponse = $this->client->get($this->baseUrl . '/authors/' . $authorKey . '.json');
            $authorData = json_decode($authorResponse->getBody()->getContents(), true);

            if (!$authorData) {
                throw new OpenLibraryException('Failed to fetch author details');
            }

            // Fetch author's works
            $worksResponse = $this->client->get($this->baseUrl . '/authors/' . $authorKey . '/works.json');
            $worksData = json_decode($worksResponse->getBody()->getContents(), true);

            // Create and populate the DTO
            $authorDetails = new OpenLibraryBookDetails();
            $authorDetails->setAuthorName($authorData['name'] ?? $book->getAuthor());
            $authorDetails->setBio($authorData['bio']['value'] ?? $authorData['bio'] ?? '');

            // Process works data
            $works = [];
            if (!empty($worksData['entries'])) {
                foreach ($worksData['entries'] as $work) {
                    $works[] = [
                        'title' => $work['title'] ?? 'Untitled Work'
                    ];
                }
            }
            $authorDetails->setOtherWorks($works);

            return $authorDetails;

        } catch (GuzzleException $e) {
            throw new OpenLibraryException('Failed to communicate with OpenLibrary: ' . $e->getMessage());
        } catch (\JsonException $e) {
            throw new OpenLibraryException('Failed to parse OpenLibrary response: ' . $e->getMessage());
        }
    }
} 