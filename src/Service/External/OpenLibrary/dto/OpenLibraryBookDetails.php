<?php

namespace App\Service\External\OpenLibrary\dto;

class OpenLibraryBookDetails
{
    private string $authorName;
    private string $bio;
    private array $otherWorks;

    public function getAuthorName(): string
    {
        return $this->authorName;
    }

    public function setAuthorName(string $authorName): self
    {
        $this->authorName = $authorName;
        return $this;
    }

    public function getBio(): string
    {
        return $this->bio;
    }

    public function setBio(string $bio): self
    {
        $this->bio = $bio;
        return $this;
    }

    public function getOtherWorks(): array
    {
        return $this->otherWorks;
    }

    public function setOtherWorks(array $otherWorks): self
    {
        $this->otherWorks = $otherWorks;
        return $this;
    }
} 