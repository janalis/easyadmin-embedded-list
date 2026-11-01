<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Application\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Review
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    public function __construct(
        #[ORM\Column]
        public string $text = '',
        #[ORM\ManyToOne(inversedBy: 'reviews')]
        #[ORM\JoinColumn(nullable: false)]
        public ?Book $book = null,
        #[ORM\ManyToOne]
        public ?Author $author = null,
    ) {}

    public function __toString(): string
    {
        return $this->text;
    }
}
