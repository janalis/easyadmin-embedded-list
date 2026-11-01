<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Application\Command;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Entity\Author;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Entity\Book;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Entity\Review;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Recreates the schema with two authors: Ada with five books (two pages), Grace with one. */
#[AsCommand('app:setup')]
final class SetupCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    /** Also called directly by the functional tests, before each one. */
    public function setUp(): void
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
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->setUp();

        return self::SUCCESS;
    }
}
