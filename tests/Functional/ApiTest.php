<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class ApiTest extends WebTestCase
{
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testGetBooksList(): void
    {
        $this->client->request('GET', '/api/books');

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        $this->assertJson($response->getContent());
        $this->assertTrue($response->headers->has('Cache-Control'));
        $this->assertStringContainsString('max-age=3600', $response->headers->get('Cache-Control'));
    }

    public function testGetSingleBook(): void
    {
        // First, get the list to find a valid ID
        $this->client->request('GET', '/api/books');
        $books = json_decode($this->client->getResponse()->getContent(), true);
        
        // Assuming we have at least one book and it's in a 'books' array
        if (!empty($books['books'])) {
            $bookId = $books['books'][0]['id'];
            
            // Test getting a single book
            $this->client->request('GET', "/api/books/{$bookId}");
            
            $response = $this->client->getResponse();
            $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
            $this->assertJson($response->getContent());
            $this->assertTrue($response->headers->has('ETag'));
            $this->assertTrue($response->headers->has('Cache-Control'));
        }
    }

    public function testGetNonExistentBook(): void
    {
        $this->client->request('GET', '/api/books/99999');
        
        $this->assertEquals(
            Response::HTTP_NOT_FOUND,
            $this->client->getResponse()->getStatusCode()
        );
    }

    public function testETagSupport(): void
    {
        // First, get a book to get its ETag
        $this->client->request('GET', '/api/books/1');
        $response = $this->client->getResponse();
        
        if ($response->getStatusCode() === Response::HTTP_OK) {
            $etag = $response->headers->get('ETag');
            
            // Make a second request with If-None-Match header
            $this->client->request('GET', '/api/books/1', [], [], [
                'HTTP_IF_NONE_MATCH' => $etag
            ]);
            
            $this->assertEquals(
                Response::HTTP_NOT_MODIFIED,
                $this->client->getResponse()->getStatusCode()
            );
        }
    }

    public function testCreateBook(): void
    {
        $bookData = [
            'title' => 'Test Book',
            'author' => 'Test Author',
            'isbn' => '1234567890123',
            'description' => 'Test Description'
        ];

        $this->client->request(
            'POST',
            '/api/books',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($bookData)
        );

        $this->assertEquals(
            Response::HTTP_CREATED,
            $this->client->getResponse()->getStatusCode()
        );
    }

    public function testUpdateBook(): void
    {
        $updateData = [
            'title' => 'Updated Book Title',
            'description' => 'Updated Description'
        ];

        $this->client->request(
            'PUT',
            '/api/books/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($updateData)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
    }

    public function testDeleteBook(): void
    {
        $this->client->request('DELETE', '/api/books/1');
        
        $this->assertEquals(
            Response::HTTP_NO_CONTENT,
            $this->client->getResponse()->getStatusCode()
        );
    }

    public function testGetReviews(): void
    {
        $this->client->request('GET', '/api/books/1/reviews');
        
        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        $this->assertJson($response->getContent());
    }

    public function testCreateReview(): void
    {
        $reviewData = [
            'rating' => 5,
            'comment' => 'Great book!',
            'reviewer_name' => 'Test Reviewer'
        ];

        $this->client->request(
            'POST',
            '/api/books/1/reviews',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($reviewData)
        );

        $this->assertEquals(
            Response::HTTP_CREATED,
            $this->client->getResponse()->getStatusCode()
        );
    }

    public function testCreateInvalidReview(): void
    {
        $invalidReviewData = [
            'rating' => 6, // Invalid rating > 5
            'comment' => 'Test'
        ];

        $this->client->request(
            'POST',
            '/api/books/1/reviews',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($invalidReviewData)
        );

        $this->assertEquals(
            Response::HTTP_BAD_REQUEST,
            $this->client->getResponse()->getStatusCode()
        );
    }

    public function testDeleteReview(): void
    {
        $this->client->request('DELETE', '/api/reviews/1');
        
        $this->assertEquals(
            Response::HTTP_NO_CONTENT,
            $this->client->getResponse()->getStatusCode()
        );
    }
} 