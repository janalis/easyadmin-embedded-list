<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Field;

use EasyCorp\Bundle\EasyAdminBundle\Config\Asset;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\FieldTrait;
use Janalis\EasyAdminEmbeddedList\Form\Type\EmbeddedListType;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * A collection shown as the target entity's own CRUD index, filtered on the entity being edited.
 *
 * In a form, the list is fetched into the page by `embedded-list.js`, paginated, sorted and searched in place.
 * On index and detail pages, the field shows the size of the collection. The template, the columns and the
 * fragment options default to the bundle configuration ({@see EmbeddedListConfigurator}).
 */
final class EmbeddedListField implements FieldInterface
{
    use FieldTrait;

    /** Target CRUD controller of a collection Doctrine does not map (a computed getter). */
    public const string OPTION_CONTROLLER = 'embedded_controller';

    /** Filter of the target CRUD controller that narrows its list to the edited entity, for the same case. */
    public const string OPTION_FILTER_FIELD = 'embedded_filter_field';

    public const string ASSET = '@janalis/easyadmin-embedded-list/embedded-list.js';

    public const string FORM_THEME = '@EasyAdminEmbeddedList/form_theme.html.twig';

    public static function new(string $propertyName, TranslatableInterface|string|bool|null $label = false): self
    {
        return new self()
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setFormType(EmbeddedListType::class)
            ->addFormTheme(self::FORM_THEME)
            ->addCssClass('field-embedded-list')
            ->addJsFiles(Asset::new(self::ASSET)->htmlAttr('type', 'module'));
    }

    /**
     * Lists a collection Doctrine does not map: the CRUD controller of its entities, and the filter of that
     * controller that takes the edited entity's identifier.
     *
     * @param class-string $controllerFqcn
     */
    public function setEmbeddedController(string $controllerFqcn, string $filterField): self
    {
        return $this->setFormTypeOption(self::OPTION_CONTROLLER, $controllerFqcn)->setFormTypeOption(
            self::OPTION_FILTER_FIELD,
            $filterField,
        );
    }
}
