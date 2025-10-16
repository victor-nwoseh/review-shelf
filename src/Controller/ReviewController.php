<?php

namespace App\Controller;

use App\Entity\Book;
use App\Entity\Review;
use App\Form\ReviewType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/review')]
class ReviewController extends AbstractController
{
    #[Route('/', name: 'review_index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $books = $entityManager->getRepository(Book::class)->findAll();

        return $this->render('review/index.html.twig', [
            'books' => $books
        ]);
    }

    #[Route('/new', name: 'review_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $review = new Review();
        $user = $this->getUser(); // Get the currently logged-in user
        $review->setReviewer($user); // Set the reviewer
        // Retrieve the book ID from the query parameter and find the book entity
        $bookId = $request->query->get('book_id');
        if ($bookId) {
            $book = $entityManager->getRepository(Book::class)->find($bookId);
            if ($book) {
                $review->setBook($book); // Set the book for the review
            }
        }
        $review->setReviewer($this->getUser());
        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($review);
            $entityManager->flush();
            return $this->redirectToRoute('review_index');
        }

        return $this->render('review/new.html.twig', [
            'review' => $review,
            'form' => $form->createView(),
        ]);
    }

    // #[Route('/{id}', name: 'review_show', methods: ['GET'])]
    // public function show(Review $review): Response
    // {
    //     return $this->render('review/show.html.twig', [
    //         'review' => $review,
    //         'reviewerName' => $review->getReviewer()->getUsername()
    //     ]);
    // }

    #[Route('/{id}/edit', name: 'review_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Review $review, EntityManagerInterface $entityManager): Response
    {
        if ($review->getReviewer() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot edit this review.');
        }

        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            return $this->redirectToRoute('review_index');
        }

        return $this->render('review/edit.html.twig', [
            'review' => $review,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'review_delete', methods: ['POST'])]
    public function delete(Request $request, Review $review, EntityManagerInterface $entityManager): Response
    {
        // if ($review->getReviewer() !== $this->getUser()) {
        //     throw $this->createAccessDeniedException('You cannot delete this review.');
        // }

        if ($this->isCsrfTokenValid('delete'.$review->getId(), $request->request->get('_token'))) {
            $entityManager->remove($review);
            $entityManager->flush();
        }

        return $this->redirectToRoute('review_index');
    }

    #[Route('/reviews/{book_id}', name: 'review_show', methods: ['GET'])]
    public function showReviews(int $book_id, EntityManagerInterface $entityManager): Response
    {
        $book = $entityManager->getRepository(Book::class)->find($book_id);
        if (!$book) {
            throw $this->createNotFoundException('No book found for id '.$book_id);
        }

        return $this->render('review/show.html.twig', [
            'book' => $book
        ]);
    }
}