<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\EventListener;

use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\I18nContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Context\AdminContextInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Registry\TemplateRegistry;
use Janalis\EasyAdminEmbeddedList\EventListener\FragmentListener;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

#[CoversClass(FragmentListener::class)]
final class FragmentListenerTest extends TestCase
{
    private const string LAYOUT = '@Lists/layout.html.twig';

    private TemplateRegistry $templates;

    protected function setUp(): void
    {
        $this->templates = TemplateRegistry::new();
        $this->templates->setTemplate('crud/index', '@App/index.html.twig');
    }

    public function testAnIndexFragmentRendersThroughTheFragmentIndexInTheFragmentLayoutWithoutFiltersOrBatchActions(): void
    {
        $parameters = self::index();

        $this->listen($parameters);

        self::assertSame(self::LAYOUT, $this->templates->get('layout'));
        self::assertSame(FragmentListener::INDEX_TEMPLATE, $parameters->get('templatePath'));
        self::assertSame('@App/index.html.twig', $parameters->get(FragmentListener::PARENT_VARIABLE));
        self::assertSame([], $parameters->get('filters'));
        self::assertSame([], $parameters->get('batch_actions'));
        self::assertSame(['entities'], $parameters->get('entities'));
    }

    public function testAnIndexFragmentKeepsItsFiltersAndBatchActionsWhenConfigured(): void
    {
        $parameters = self::index();

        $this->listen($parameters, filters: true, batchActions: true);

        self::assertSame(['filter'], $parameters->get('filters'));
        self::assertSame(['batch'], $parameters->get('batch_actions'));
    }

    public function testAnIndexWithATemplatePathOfItsOwnOnlyLosesTheLayout(): void
    {
        $parameters = self::index();
        $parameters->set('templatePath', 'custom.html.twig');

        $this->listen($parameters);

        self::assertSame(self::LAYOUT, $this->templates->get('layout'));
        self::assertSame('custom.html.twig', $parameters->get('templatePath'));
        self::assertSame(['filter'], $parameters->get('filters'));
        self::assertFalse($parameters->has(FragmentListener::PARENT_VARIABLE));
    }

    public function testAnotherActionOnlyLosesTheLayout(): void
    {
        $parameters = KeyValueStore::new(['templateName' => 'crud/detail', 'filters' => ['filter']]);

        $this->listen($parameters);

        self::assertSame(self::LAYOUT, $this->templates->get('layout'));
        self::assertFalse($parameters->has('templatePath'));
        self::assertSame(['filter'], $parameters->get('filters'));
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function otherHeaders(): iterable
    {
        yield 'no header' => [null];
        yield 'another value' => ['0'];
    }

    #[DataProvider('otherHeaders')]
    public function testARequestWithoutTheHeaderIsLeftAlone(?string $value): void
    {
        $parameters = self::index();
        $layout = $this->templates->get('layout');

        $this->listen($parameters, header: $value);

        self::assertSame($layout, $this->templates->get('layout'));
        self::assertFalse($parameters->has('templatePath'));
        self::assertSame(['filter'], $parameters->get('filters'));
    }

    public function testAResultOtherThanAKeyValueStoreIsLeftAlone(): void
    {
        $layout = $this->templates->get('layout');

        $event = $this->listen(['templateName' => 'crud/index']);

        self::assertSame($layout, $this->templates->get('layout'));
        self::assertSame(['templateName' => 'crud/index'], $event->getControllerResult());
    }

    public function testARequestOutsideEasyAdminIsLeftAlone(): void
    {
        $parameters = self::index();

        $this->listen($parameters, context: null);

        self::assertFalse($parameters->has('templatePath'));
    }

    public function testAContextOfAnotherImplementationIsLeftAlone(): void
    {
        $parameters = self::index();

        $this->listen($parameters, context: $this->createStub(AdminContextInterface::class));

        self::assertFalse($parameters->has('templatePath'));
    }

    private static function index(): KeyValueStore
    {
        return KeyValueStore::new([
            'templateName' => 'crud/index',
            'entities' => ['entities'],
            'filters' => ['filter'],
            'batch_actions' => ['batch'],
        ]);
    }

    private function listen(
        mixed $result,
        ?string $header = '1',
        bool $filters = false,
        bool $batchActions = false,
        AdminContextInterface|false|null $context = false,
    ): ViewEvent {
        $context = false === $context
            ? AdminContext::forTesting(i18nContext: I18nContext::forTesting(templateRegistry: $this->templates))
            : $context;
        $provider = $this->createStub(AdminContextProviderInterface::class);
        $provider->method('getContext')->willReturn($context);
        $request = Request::create('/admin/post');
        if (null !== $header) {
            $request->headers->set('X-List', $header);
        }
        $kernel = $this->createStub(HttpKernelInterface::class);
        $event = new ViewEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, $result);

        new FragmentListener($provider, 'X-List', self::LAYOUT, $filters, $batchActions)($event);

        return $event;
    }
}
