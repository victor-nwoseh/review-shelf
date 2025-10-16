<?php

namespace App\DataFixtures;

use App\Entity\Book;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class BookFixture extends Fixture
{
    private $titles = [
        'The Silent Echo', 'Beyond the Horizon', 'Midnight Tales',
        'The Lost Key', 'Shadows of Tomorrow', 'The Last Page',
        'Whispers in the Dark', 'The Hidden Truth', 'Forever More',
        'The Final Chapter'
    ];
    
    private $authors = [
        'John Smith', 'Emma Wilson', 'Michael Brown',
        'Sarah Johnson', 'David Miller', 'Lisa Anderson',
        'James Williams', 'Jennifer Davis', 'Robert Taylor',
        'Maria Garcia'
    ];
    
    private $genres = [
        'Fiction', 'Non-Fiction', 'Mystery', 'Science Fiction',
        'Romance', 'Fantasy', 'Thriller', 'Historical Fiction',
        'Biography', 'Horror'
    ];

    public function load(ObjectManager $manager): void
    {
        for ($i = 1; $i <= 50; $i++) {
            $book = new Book();
            $book->setBookTitle($this->titles[array_rand($this->titles)] . ' ' . $i);
            $book->setAuthor($this->authors[array_rand($this->authors)]);
            $book->setNumberOfPages(rand(100, 1000));
            $book->setSummary("This is a compelling story about " . strtolower($this->genres[array_rand($this->genres)]) . " that will keep you engaged until the last page.");
            $book->setGenre($this->genres[array_rand($this->genres)]);
            $book->setReviewerName("Initial Reviewer");
            $book->setReviewText("Initial review for the book.");
            $book->setStarRating(rand(1, 5));
            
            $manager->persist($book);
            $this->addReference("book_$i", $book, Book::class);
        }
        
        $manager->flush();
    }
} 