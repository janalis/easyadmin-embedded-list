<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Field\Configurator;

use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use Janalis\EasyAdminEmbeddedList\Field\EmbeddedListField;

/**
 * Gives an EmbeddedListField the configured template and columns, unless the field sets its own.
 *
 * It runs before EasyAdmin's CommonPreConfigurator, so that the `required` option it sets keeps EasyAdmin from
 * guessing it: a list is read-only, and the guess loads the metadata of the target entity, which fails for an
 * association to an entity with a composite key.
 */
final readonly class EmbeddedListConfigurator implements FieldConfiguratorInterface
{
    /** Above CommonPreConfigurator's 9999. */
    public const int PRIORITY = 10_000;

    public function __construct(
        private string $template,
        private string $columns,
    ) {}

    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        return EmbeddedListField::class === $field->getFieldFqcn();
    }

    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        $field->setFormTypeOptionIfNotSet('required', false);
        if (null === $field->getTemplatePath()) {
            $field->setTemplatePath($this->template);
        }
        if ('' === $field->getDefaultColumns()) {
            $field->setDefaultColumns(false === $field->getLabel() ? 'col-12' : $this->columns);
        }
    }
}
