<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Application\Command;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Entity\Author;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Entity\Book;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Entity\Review;
use Symfony\Component\Console\Attribute\AsCommand;

/** Recreates the schema with two authors: Ada with five books (two pages), Grace with one. */
#[AsCommand('app:setup')]
final readonly class SetupCommand
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function __invoke(): int
    {
        $tool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($metadata);
        $tool->createSchema($metadata);

        $ada = new Author('Ada');
        $grace = new Author('Grace');
        $this->entityManager->persist($ada);
        $this->entityManager->persist($grace);
        foreach (['Analytical Engine', 'Bernoulli Numbers', 'Calculus', 'Difference Engine', 'Euclid'] as $title) {
            $book = new Book($title, $ada);
            $this->entityManager->persist($book);
            $this->entityManager->persist(new Review('On ' . $title, $book, $ada));
        }
        $this->entityManager->persist(new Book('Compilers', $grace));
        $this->entityManager->flush();

        return 0;
    }
}
