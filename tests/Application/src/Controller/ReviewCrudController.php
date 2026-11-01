<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Application\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Entity\Review;

/** @extends AbstractCrudController<Review> */
final class ReviewCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Review::class;
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(EntityFilter::new('author'))->add(EntityFilter::new('book'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('text');
        yield AssociationField::new('book');
    }
}
