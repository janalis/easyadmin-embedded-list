<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Application\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Janalis\EasyAdminEmbeddedList\Field\EmbeddedListField;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Entity\Author;

/** @extends AbstractCrudController<Author> */
final class AuthorCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Author::class;
    }

    /** The edit page deletes its author too: a cancelled Delete must not run with a list's confirmed one. */
    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_EDIT, Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name');
        yield EmbeddedListField::new('books', 'Books');
        yield EmbeddedListField::new('reviews', 'Reviews')->setEmbeddedController(
            ReviewCrudController::class,
            'author',
        )->setVirtual(true);
    }
}
