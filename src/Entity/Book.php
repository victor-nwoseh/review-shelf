<?php

namespace App\Entity;

use App\Repository\BookRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use JMS\Serializer\Annotation as Serializer;

#[ORM\Entity(repositoryClass: BookRepository::class)]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Serializer\Groups(['list', 'detail'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Serializer\Groups(['list', 'detail'])]
    private ?string $bookTitle = null;

    #[ORM\Column(length: 255)]
    #[Serializer\Groups(['list', 'detail'])]
    private ?string $author = null;

    #[ORM\Column]
    #[Serializer\Groups(['detail'])]
    private ?int $numberOfPages = null;

    #[ORM\Column(type: "text")]
    #[Serializer\Groups(['detail'])]
    private ?string $summary = null;

    #[ORM\Column(length: 255)]
    #[Serializer\Groups(['list', 'detail'])]
    private ?string $genre = null;

    #[ORM\Column(length: 255)]
    #[Serializer\Groups(['detail'])]
    private ?string $reviewerName = null;

    #[ORM\Column(type: "text", nullable: true)]
    #[Serializer\Groups(['detail'])]
    private ?string $reviewText = null;

    #[ORM\OneToMany(mappedBy: 'book', targetEntity: Review::class, cascade: ['persist', 'remove'])]
    #[Serializer\Groups(['detail'])]
    #[Serializer\MaxDepth(1)]
    private Collection $reviews;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 1, max: 5)]
    #[Serializer\Groups(['list', 'detail'])]
    private ?int $starRating = null;

    #[ORM\Column(nullable: true)]
    private ?string $googleBooksId = null;

    #[ORM\Column(type: "json", nullable: true)]
    private ?array $googleBooksMetadata = null;

    public function __construct()
    {
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBookTitle(): ?string
    {
        return $this->bookTitle;
    }

    public function setBookTitle(string $bookTitle): static
    {
        $this->bookTitle = $bookTitle;

        return $this;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function setAuthor(string $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getNumberOfPages(): ?int
    {
        return $this->numberOfPages;
    }

    public function setNumberOfPages(int $numberOfPages): static
    {
        $this->numberOfPages = $numberOfPages;

        return $this;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function setSummary(string $summary): static
    {
        $this->summary = $summary;

        return $this;
    }

    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(string $genre): static
    {
        $this->genre = $genre;

        return $this;
    }

    public function getReviewerName(): ?string
    {
        return $this->reviewerName;
    }

    public function setReviewerName(string $reviewerName): self
    {
        if ($this->reviewerName === null) {
            $this->reviewerName = $reviewerName;
        }
        return $this;
    }

    public function getReviewText(): ?string
    {
        return $this->reviewText;
    }

    public function setReviewText(string $reviewText): static
    {
        $this->reviewText = $reviewText;

        return $this;
    }

    public function getStarRating(): ?int
    {
        return $this->starRating;
    }

    public function setStarRating(int $starRating): static
    {
        $this->starRating = $starRating;

        return $this;
    }

    public function getReviews(): Collection
    {
        return $this->reviews;
    }
}
