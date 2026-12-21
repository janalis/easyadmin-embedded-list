<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Form\Type;

use Doctrine\ORM\PersistentCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Registry\AdminControllerRegistryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Janalis\EasyAdminEmbeddedList\Field\EmbeddedListField;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Renders an empty placeholder carrying the URL of the list: the target CRUD controller's index, filtered on the
 * edited entity. `embedded-list.js` fetches it into the form.
 *
 * A Doctrine collection gives the target controller and filter from its mapping: the filter is the association
 * on the target side. A collection Doctrine does not map takes both from the field's options, and the edited
 * entity from the parent form. The edited entity needs a single identifier, read from `getId()` or a public `id`
 * property; without one (a new entity), nothing is rendered.
 *
 * The placeholder also carries the delete token of the target controller: EasyAdmin checks a delete against
 * `ea-delete-<crud-controller-fqcn>`, and the confirmation form a row's delete posts is the page's, whose token
 * is the edited entity's controller's. It is minted here, while the page's session is open, not in the fragment,
 * which has released it.
 */
final class EmbeddedListType extends AbstractType
{
    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly AdminControllerRegistryInterface $controllerRegistry,
        private readonly string $fragmentHeader,
        private readonly bool $inlineActions,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager = null,
    ) {}

    public function getBlockPrefix(): string
    {
        return 'embedded_list';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            EmbeddedListField::OPTION_CONTROLLER => null,
            EmbeddedListField::OPTION_FILTER_FIELD => null,
            'inline_actions' => $this->inlineActions,
        ]);
        $resolver->setAllowedTypes(EmbeddedListField::OPTION_CONTROLLER, ['null', 'string']);
        $resolver->setAllowedTypes(EmbeddedListField::OPTION_FILTER_FIELD, ['null', 'string']);
        $resolver->setAllowedTypes('inline_actions', 'bool');
    }

    /**
     * @param array<array-key, mixed> $options
     */
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['embedded_list_header'] = $this->fragmentHeader;
        $view->vars['embedded_list_inline_actions'] = $options['inline_actions'];
        $view->vars['embedded_list_url'] = null;
        $view->vars['embedded_list_delete_token'] = null;

        $target = $this->target($form->getData(), $form, $options);
        $id = null === $target ? null : self::identifierOf($target['owner']);
        if (null === $target || null === $id) {
            return;
        }

        $view->vars['embedded_list_url'] = $this->url($target, $id);
        $view->vars['embedded_list_delete_token'] = $this->csrfTokenManager
            ?->getToken('ea-delete-' . $target['controller'])
            ->getValue();
    }

    /**
     * @param array{owner: object, controller: string, filter: string} $target
     */
    private function url(array $target, string $id): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($target['controller'])
            ->setAction(Action::INDEX)
            ->set("filters[{$target['filter']}][comparison]", '=')
            ->set("filters[{$target['filter']}][value]", $id)
            ->generateUrl();
    }

    /**
     * The edited entity, the CRUD controller of the listed entities and its filter on the edited entity.
     *
     * @param array<array-key, mixed> $options
     *
     * @return array{owner: object, controller: string, filter: string}|null
     */
    private function target(mixed $data, FormInterface $form, array $options): ?array
    {
        if ($data instanceof PersistentCollection) {
            // Only an inverse side carries mappedBy, and only an owning side inversedBy.
            $mapping = get_object_vars($data->getMapping());

            return self::complete(
                $data->getOwner(),
                $this->controllerRegistry->findCrudControllerByEntity($data->getTypeClass()->getName()),
                // @infection-ignore-all: a mapping carries one of the two, so their order does not matter.
                $mapping['mappedBy'] ?? $mapping['inversedBy'] ?? null,
            );
        }

        return self::complete(
            $form->getParent()?->getData(),
            $options[EmbeddedListField::OPTION_CONTROLLER],
            $options[EmbeddedListField::OPTION_FILTER_FIELD],
        );
    }

    /**
     * @return array{owner: object, controller: string, filter: string}|null
     */
    private static function complete(mixed $owner, mixed $controller, mixed $filter): ?array
    {
        if (!\is_object($owner) || !\is_string($controller) || !\is_string($filter)) {
            return null;
        }

        return ['owner' => $owner, 'controller' => $controller, 'filter' => $filter];
    }

    /**
     * The identifier from `getId()`, or from a public `id` property: an entity written with asymmetric visibility
     * or property hooks has no getter. Null when there is none, or when it is not a scalar or Stringable.
     */
    private static function identifierOf(object $entity): ?string
    {
        return self::string(method_exists($entity, 'getId') ? $entity->getId() : self::publicId($entity));
    }

    private static function publicId(object $entity): mixed
    {
        $reflection = new \ReflectionObject($entity);
        if (!$reflection->hasProperty('id')) {
            return null;
        }
        $property = $reflection->getProperty('id');

        return $property->isPublic() && $property->isInitialized($entity) ? $property->getValue($entity) : null;
    }

    private static function string(mixed $id): ?string
    {
        return \is_scalar($id) || $id instanceof \Stringable ? (string) $id : null;
    }
}
