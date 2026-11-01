<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Application\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/** A book, with a getter for its identifier. */
#[ORM\Entity]
class Book
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    /** @var Collection<int, Review> */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'book', cascade: ['remove'])]
    public Collection $reviews;

    public function __construct(
        #[ORM\Column]
        public string $title = '',
        #[ORM\ManyToOne(inversedBy: 'books')]
        #[ORM\JoinColumn(nullable: false)]
        public ?Author $author = null,
    ) {
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return $this->title;
    }
}
