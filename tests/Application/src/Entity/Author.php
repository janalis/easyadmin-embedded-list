<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Application\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/** An author: its books are a mapped collection, its reviews a computed one. */
#[ORM\Entity]
class Author
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    /** @var Collection<int, Book> */
    #[ORM\OneToMany(targetEntity: Book::class, mappedBy: 'author', cascade: ['remove'])]
    public Collection $books;

    public function __construct(
        #[ORM\Column]
        public string $name = '',
    ) {
        $this->books = new ArrayCollection();
    }

    /**
     * The reviews of the author's books: Doctrine does not map them on the author.
     *
     * @var list<Review>
     */
    public array $reviews {
        get {
            $reviews = [];
            foreach ($this->books as $book) {
                foreach ($book->reviews as $review) {
                    $reviews[] = $review;
                }
            }

            return $reviews;
        }
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
