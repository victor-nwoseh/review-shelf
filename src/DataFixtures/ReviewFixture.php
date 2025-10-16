<?php

namespace App\DataFixtures;

use App\Entity\Review;
use App\Entity\Book;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ReviewFixture extends Fixture implements DependentFixtureInterface
{
    private $reviewTexts = [
        "An absolute masterpiece that kept me engaged throughout.",
        "Couldn't put it down! The character development was exceptional.",
        "A compelling narrative with unexpected twists.",
        "Well-written but the pacing could be better.",
        "The author's attention to detail is remarkable.",
        "A fresh perspective on a classic genre.",
        "Thoroughly enjoyed the storytelling style.",
        "The plot was intriguing but the ending felt rushed.",
        "A must-read for fans of the genre.",
        "Beautifully crafted with memorable characters."
    ];

    public function load(ObjectManager $manager): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $review = new Review();
            
            // Randomly assign a book (1-50)
            $bookId = rand(1, 50);
            $review->setBook($this->getReference("book_$bookId", Book::class));
            
            // Randomly assign a user (1-10)
            $userId = rand(1, 10);
            $review->setReviewer($this->getReference("user_$userId", User::class));
            
            $review->setReviewText($this->reviewTexts[array_rand($this->reviewTexts)]);
            $review->setStarRating(rand(1, 5));
            
            $manager->persist($review);
        }
        
        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            UserFixture::class,
            BookFixture::class,
        ];
    }
} 