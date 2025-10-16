<?php

namespace App\Controller;

use App\Entity\Book;
use App\Form\BookType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\BookRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use FOS\RestBundle\Controller\Annotations as Rest;
use App\Service\External\OpenLibrary\OpenLibraryService;
use App\Service\External\OpenLibrary\Exception\OpenLibraryException;

#[Route('/book')]
class BookController extends AbstractController
{
    private BookRepository $bookRepository;
    private OpenLibraryService $openLibraryService;

    public function __construct(
        BookRepository $bookRepository,
        OpenLibraryService $openLibraryService
    ) {
        $this->bookRepository = $bookRepository;
        $this->openLibraryService = $openLibraryService;
    }

    #[Route('/', name: 'book_index', methods: ['GET'])]
    public function index(BookRepository $bookRepository): Response
    {
        $books = $bookRepository->findAll();
        $genres = $bookRepository->findDistinctGenres();

        return $this->render('book/index.html.twig', [
            'books' => $books,
            'genres' => $genres,
        ]);
    }

    #[Route('/new', name: 'book_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $book = new Book();
        $book->setReviewerName($this->getUser()->getUsername());

        $form = $this->createForm(BookType::class, $book);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($book);
            $entityManager->flush();

            return $this->redirectToRoute('book_index');
        }

        return $this->render('book/new.html.twig', [
            'book' => $book,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/search', name: 'book_search', methods: ['GET'])]
    public function search(Request $request, BookRepository $bookRepository): Response
    {
        $criteria = [
            'title' => $request->query->get('title'),
            'author' => $request->query->get('author'),
            'genre' => $request->query->get('genre'),
        ];
        $books = $bookRepository->findBooksBySearchCriteria($criteria);
        $genres = $bookRepository->findDistinctGenres();

        return $this->render('book/index.html.twig', [
            'books' => $books,
            'genres' => $genres,
        ]);
    }

    #[Route('/{id}', name: 'book_show', methods: ['GET'])]
    public function show(Book $book): Response
    {
        try {
            $authorDetails = $this->openLibraryService->getAuthorDetails($book);
            
            return $this->render('book/show.html.twig', [
                'book' => $book,
                'authorDetails' => $authorDetails
            ]);
        } catch (OpenLibraryException $e) {
            // Log the error but don't let it break the page
            // Fall back to showing the page without author details
            return $this->render('book/show.html.twig', [
                'book' => $book,
                'authorDetails' => null
            ]);
        }
    }

    #[Route('/{id}/edit', name: 'book_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Book $book, EntityManagerInterface $entityManager): Response
    {
        $book->setReviewerName($this->getUser()->getUsername());

        // if ($book->getReviewerName() !== $this->getUser()->getUsername()) {
        //     $this->addFlash('error', 'You cannot edit this book as you did not create it.');
        //     return $this->redirectToRoute('book_index');
        // }

        $form = $this->createForm(BookType::class, $book);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            return $this->redirectToRoute('book_index');
        }

        return $this->render('book/edit.html.twig', [
            'book' => $book,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'book_delete', methods: ['POST'])]
    public function delete(Request $request, Book $book, EntityManagerInterface $entityManager): Response
    {
        // Check if the logged-in user is the reviewer of the book
        // if ($book->getReviewerName() !== $this->getUser()->getUsername()) {
        //     $this->addFlash('error', 'You cannot delete this book as you did not create it.');
        //     return $this->redirectToRoute('book_index');
        // }

        if ($this->isCsrfTokenValid('delete'.$book->getId(), $request->request->get('_token'))) {
            $entityManager->remove($book);
            $entityManager->flush();
        }

        return $this->redirectToRoute('book_index');
    }

    /**
     * Retrieves a collection of Books
     * 
     * @Rest\Get(name="list")
     * 
     * @return JsonResponse
     */
    public function getBooks(): JsonResponse
    {
        $books = $this->bookRepository->findAll();
        
        return $this->jsonResponse([
            'books' => $books,
            'total' => count($books)
        ]);
    }

    /**
     * Retrieves a Book by id
     * 
     * @Rest\Get("/{id}", name="get")
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function getBook(int $id): JsonResponse
    {
        $book = $this->bookRepository->find($id);
        
        if (!$book) {
            return $this->jsonResponse([
                'message' => 'Book not found'
            ], Response::HTTP_NOT_FOUND);
        }
        
        return $this->jsonResponse($book);
    }
}
