<?php

namespace App\Tests\Controller;

use App\Controller\Api\BookController;
use App\Entity\Book;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class BookControllerTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private SerializerInterface $serializer;
    private EntityRepository $bookRepository;
    private BookController $controller;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->serializer = $this->createMock(SerializerInterface::class);
        $this->bookRepository = $this->createMock(EntityRepository::class);
        
        $this->entityManager->expects($this->any())
            ->method('getRepository')
            ->with(Book::class)
            ->willReturn($this->bookRepository);

        $this->controller = new BookController($this->entityManager, $this->serializer);
    }

    public function testListReturnsAllBooks(): void
    {
        // Arrange
        $books = [
            $this->createMock(Book::class),
            $this->createMock(Book::class)
        ];

        $this->bookRepository->expects($this->once())
            ->method('findAll')
            ->willReturn($books);

        $this->serializer->expects($this->once())
            ->method('serialize')
            ->willReturn(json_encode(['books' => []]));

        // Act
        $response = $this->controller->list();

        // Assert
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        $this->assertTrue($response->headers->hasCacheControlDirective('public'));
        $this->assertEquals(3600, $response->getMaxAge());
        $this->assertTrue($response->headers->hasCacheControlDirective('must-revalidate'));
    }

    public function testGetReturnsBookWhenFound(): void
    {
        // Arrange
        $book = $this->createMock(Book::class);
        $bookId = 1;
        $request = new Request();

        $this->bookRepository->expects($this->once())
            ->method('find')
            ->with($bookId)
            ->willReturn($book);

        $serializedBook = '{"id":1,"title":"Test Book"}';
        $expectedETag = '"' . hash('sha256', $serializedBook) . '"';

        $this->serializer->expects($this->exactly(2))
            ->method('serialize')
            ->willReturn($serializedBook);

        // Act
        $response = $this->controller->get($request, $bookId);

        // Assert
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        $this->assertTrue($response->headers->hasCacheControlDirective('public'));
        $this->assertEquals(3600, $response->getMaxAge());
        $this->assertTrue($response->headers->hasCacheControlDirective('must-revalidate'));
        $this->assertEquals($expectedETag, $response->getEtag());
    }

    public function testGetReturnsNotFoundWhenBookDoesNotExist(): void
    {
        // Arrange
        $bookId = 999;
        $request = new Request();

        $this->bookRepository->expects($this->once())
            ->method('find')
            ->with($bookId)
            ->willReturn(null);

        // Act
        $response = $this->controller->get($request, $bookId);

        // Assert
        $this->assertEquals(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function testGetReturnsNotModifiedWhenETagMatches(): void
    {
        // Arrange
        $book = $this->createMock(Book::class);
        $bookId = 1;
        $serializedBook = '{"id":1,"title":"Test Book"}';
        $eTag = '"' . hash('sha256', $serializedBook) . '"';

        $request = new Request();
        $request->headers->set('If-None-Match', $eTag);

        $this->bookRepository->expects($this->once())
            ->method('find')
            ->with($bookId)
            ->willReturn($book);

        $this->serializer->expects($this->once())
            ->method('serialize')
            ->willReturn($serializedBook);

        // Act
        $response = $this->controller->get($request, $bookId);

        // Assert
        $this->assertEquals(Response::HTTP_NOT_MODIFIED, $response->getStatusCode());
    }
} 