<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\EventListener;

use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Registry\TemplateRegistry;
use Symfony\Component\HttpKernel\Event\ViewEvent;

/**
 * Renders a CRUD action asked for as a fragment (the configured header set to 1) without the dashboard chrome.
 *
 * It runs before EasyAdmin's CrudResponseListener, which renders the action, and changes what it renders:
 * - the layout becomes the fragment layout, which outputs only the `main` block;
 * - an index renders through `crud/index.html.twig` of this bundle, which extends the configured index and leaves
 *   out the action-confirmation modal: its `<form>` would nest inside the edit form around the list, close it
 *   early and orphan its CSRF token. The list's confirmations use the modal of the page instead;
 * - an index loses its filters and batch actions unless configured otherwise: their modals and scripts are bound
 *   once, when the page loads, so they would not work in a list fetched later.
 */
final readonly class FragmentListener
{
    /** Above CrudResponseListener's 0. */
    public const int PRIORITY = 8;

    public const string INDEX_TEMPLATE = '@EasyAdminEmbeddedList/crud/index.html.twig';

    /** Template variable holding the index the fragment index extends. */
    public const string PARENT_VARIABLE = 'embedded_list_parent';

    public function __construct(
        private AdminContextProviderInterface $adminContextProvider,
        private string $header,
        private string $layout,
        private bool $filters,
        private bool $batchActions,
    ) {}

    public function __invoke(ViewEvent $event): void
    {
        $parameters = self::store($event->getControllerResult());
        if (null === $parameters || '1' !== $event->getRequest()->headers->get($this->header)) {
            return;
        }
        $context = $this->adminContextProvider->getContext();
        if (!$context instanceof AdminContext) {
            return;
        }

        self::templateRegistry($context)->setTemplate('layout', $this->layout);
        if ('crud/index' !== $parameters->get('templateName') || $parameters->has('templatePath')) {
            return;
        }

        $parameters->set(self::PARENT_VARIABLE, $context->getTemplatePath('crud/index'));
        $parameters->set('templatePath', self::INDEX_TEMPLATE);
        if (!$this->filters) {
            $parameters->set('filters', []);
        }
        if (!$this->batchActions) {
            $parameters->set('batch_actions', []);
        }
    }

    private static function store(mixed $result): ?KeyValueStore
    {
        return $result instanceof KeyValueStore ? $result : null;
    }

    /**
     * EasyAdmin fills the template registry when it creates the admin context, from the dashboard and CRUD
     * controllers' configureCrud(), and exposes no way to change it for one request: it is read from the
     * context's private I18nContext. A ReflectionException, and the tests that boot EasyAdmin, say when that
     * changes.
     */
    private static function templateRegistry(AdminContext $context): TemplateRegistry
    {
        $registry = self::read(self::read($context, 'i18nContext'), 'templateRegistry');
        \assert($registry instanceof TemplateRegistry);

        return $registry;
    }

    private static function read(object $object, string $property): object
    {
        return self::object(new \ReflectionProperty($object, $property)->getValue($object));
    }

    private static function object(mixed $value): object
    {
        \assert(\is_object($value));

        return $value;
    }
}
