<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\Form\Type;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\ManyToManyInverseSideMapping;
use Doctrine\ORM\Mapping\ManyToManyOwningSideMapping;
use Doctrine\ORM\Mapping\OneToManyAssociationMapping;
use Doctrine\ORM\PersistentCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Registry\AdminControllerRegistryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Janalis\EasyAdminEmbeddedList\Form\Type\EmbeddedListType;
use Janalis\EasyAdminEmbeddedList\Tests\Unit\Form\Type\Fixtures\Name;
use Janalis\EasyAdminEmbeddedList\Tests\Unit\Form\Type\Fixtures\WithGetter;
use Janalis\EasyAdminEmbeddedList\Tests\Unit\Form\Type\Fixtures\WithPrivateId;
use Janalis\EasyAdminEmbeddedList\Tests\Unit\Form\Type\Fixtures\WithProperty;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[CoversClass(EmbeddedListType::class)]
final class EmbeddedListTypeTest extends TestCase
{
    private const string CONTROLLER = 'App\Controller\BookCrudController';

    /** @var list<string> The calls made on the URL generator, in order. */
    private array $calls = [];

    public function testItsBlockIsEmbeddedList(): void
    {
        self::assertSame('embedded_list', $this->type()->getBlockPrefix());
    }

    public function testItsOptionsDefaultToNoTargetAndTheConfiguredInlineActions(): void
    {
        $resolver = new OptionsResolver();
        $this->type(inlineActions: false)->configureOptions($resolver);

        self::assertSame(
            ['embedded_controller' => null, 'embedded_filter_field' => null, 'inline_actions' => false],
            $resolver->resolve(),
        );
        self::assertSame(
            ['embedded_controller' => self::CONTROLLER, 'embedded_filter_field' => 'author', 'inline_actions' => true],
            $resolver->resolve([
                'embedded_controller' => self::CONTROLLER,
                'embedded_filter_field' => 'author',
                'inline_actions' => true,
            ]),
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidOptions(): iterable
    {
        yield 'a controller that is not a string' => [['embedded_controller' => 1]];
        yield 'a filter that is not a string' => [['embedded_filter_field' => false]];
        yield 'inline actions that are not a boolean' => [['inline_actions' => 'yes']];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('invalidOptions')]
    public function testItRejectsOptionsOfAnotherType(array $options): void
    {
        $resolver = new OptionsResolver();
        $this->type()->configureOptions($resolver);

        $this->expectException(InvalidOptionsException::class);
        $resolver->resolve($options);
    }

    public function testTheViewCarriesTheHeaderAndWhetherActionsRunInPlace(): void
    {
        $view = $this->view($this->form(new ArrayCollection()), [], 'X-List');
        self::assertSame('X-List', $view->vars['embedded_list_header']);
        self::assertTrue($view->vars['embedded_list_inline_actions']);

        $view = $this->view($this->form(new ArrayCollection()), ['inline_actions' => false]);
        self::assertFalse($view->vars['embedded_list_inline_actions']);
    }

    /** EasyAdmin checks a delete against `ea-delete-<crud-controller-fqcn>`: the listed entities' controller. */
    public function testTheViewCarriesTheDeleteTokenOfTheListedEntitiesController(): void
    {
        $manager = $this->createMock(CsrfTokenManagerInterface::class);
        $manager
            ->expects(self::once())
            ->method('getToken')
            ->with('ea-delete-' . self::CONTROLLER)
            ->willReturn(new CsrfToken('ea-delete-' . self::CONTROLLER, 'book-token'));
        $mapping = new OneToManyAssociationMapping('books', WithGetter::class, Name::class);
        $mapping->mappedBy = 'author';

        $view = $this->view($this->form($this->collection($mapping, new WithGetter(81))), csrfTokenManager: $manager);

        self::assertSame('book-token', $view->vars['embedded_list_delete_token']);
    }

    public function testWithoutAListOrATokenManagerTheViewCarriesNoDeleteToken(): void
    {
        $manager = $this->createMock(CsrfTokenManagerInterface::class);
        $manager->expects(self::never())->method('getToken');
        $view = $this->view($this->form(new ArrayCollection()), csrfTokenManager: $manager);
        self::assertNull($view->vars['embedded_list_url']);
        self::assertNull($view->vars['embedded_list_delete_token']);

        $mapping = new OneToManyAssociationMapping('books', WithGetter::class, Name::class);
        $mapping->mappedBy = 'author';
        $view = $this->view($this->form($this->collection($mapping, new WithGetter(81))));
        self::assertSame('url:author=81', $view->vars['embedded_list_url']);
        self::assertNull($view->vars['embedded_list_delete_token']);
    }

    public function testAnInverseSideFiltersOnTheAssociationItIsMappedBy(): void
    {
        $mapping = new ManyToManyInverseSideMapping('books', WithGetter::class, Name::class);
        $mapping->mappedBy = 'authors';

        self::assertSame('url:authors=81', $this->url($this->form($this->collection($mapping, new WithGetter(81)))));
        self::assertSame(
            [
                'unsetAll',
                'setController:' . self::CONTROLLER,
                'setAction:' . Action::INDEX,
                'set:filters[authors][comparison]==',
                'set:filters[authors][value]=81',
                'generateUrl',
            ],
            $this->calls,
        );
    }

    public function testAnOwningSideFiltersOnTheAssociationItIsInversedBy(): void
    {
        $mapping = new ManyToManyOwningSideMapping('books', WithGetter::class, Name::class);
        $mapping->inversedBy = 'authors';

        self::assertSame('url:authors=81', $this->url($this->form($this->collection($mapping, new WithGetter(81)))));
    }

    public function testAMappedCollectionWithoutACrudControllerHasNoList(): void
    {
        $mapping = new OneToManyAssociationMapping('books', WithGetter::class, Name::class);
        $mapping->mappedBy = 'author';

        self::assertNull($this->url($this->form($this->collection($mapping, new WithGetter(81))), controller: null));
    }

    public function testAMappedCollectionIgnoresTheOptions(): void
    {
        $mapping = new OneToManyAssociationMapping('books', WithGetter::class, Name::class);
        $mapping->mappedBy = 'author';
        $form = $this->form($this->collection($mapping, new WithGetter(81)), parent: new WithGetter(5));

        self::assertSame('url:author=81', $this->url($form, [
            'embedded_filter_field' => 'other',
            'embedded_controller' => 'Other',
        ]));
        self::assertContains('setController:' . self::CONTROLLER, $this->calls);
    }

    /**
     * @return iterable<string, array{object, ?string}>
     */
    public static function owners(): iterable
    {
        yield 'an integer from a getter' => [new WithGetter(42), 'url:author=42'];
        yield 'a string from a getter' => [new WithGetter('ab-12'), 'url:author=ab-12'];
        yield 'a Stringable from a getter' => [new WithGetter(new Name('uuid')), 'url:author=uuid'];
        yield 'null from a getter' => [new WithGetter(null), null];
        yield 'an array from a getter' => [new WithGetter([1, 2]), null];
        yield 'an object from a getter' => [new WithGetter(new \stdClass()), null];
        yield 'a public property' => [new WithProperty(42), 'url:author=42'];
        yield 'a public property set to zero' => [new WithProperty(0), 'url:author=0'];
        yield 'a public property not set yet' => [new WithProperty(), null];
        yield 'a private property' => [new WithPrivateId(), null];
        yield 'no identifier' => [new \stdClass(), null];
    }

    #[DataProvider('owners')]
    public function testAComputedCollectionTakesItsTargetFromTheOptionsAndItsOwnerFromTheParentForm(
        object $owner,
        ?string $url,
    ): void {
        $form = $this->form(null, parent: $owner);

        self::assertSame($url, $this->url($form, [
            'embedded_controller' => 'App\Controller\ReviewCrudController',
            'embedded_filter_field' => 'author',
        ]));
        if (null !== $url) {
            self::assertContains('setController:App\Controller\ReviewCrudController', $this->calls);
        }
    }

    /**
     * @return iterable<string, array{array<string, ?string>, ?object, bool}>
     */
    public static function incompleteTargets(): iterable
    {
        $complete = ['embedded_controller' => self::CONTROLLER, 'embedded_filter_field' => 'author'];
        yield 'no controller' => [['embedded_controller' => null] + $complete, new WithGetter(1), true];
        yield 'no filter' => [['embedded_filter_field' => null] + $complete, new WithGetter(1), true];
        yield 'no parent form' => [$complete, null, false];
        yield 'a parent form without an object' => [$complete, null, true];
    }

    /**
     * @param array<string, ?string> $options
     */
    #[DataProvider('incompleteTargets')]
    public function testAComputedCollectionWithAnIncompleteTargetHasNoList(
        array $options,
        ?object $owner,
        bool $hasParent,
    ): void {
        $form = $this->form(new ArrayCollection(), parent: $owner, hasParent: $hasParent);

        self::assertNull($this->url($form, $options));
        self::assertSame([], $this->calls);
    }

    private function type(
        string $header = 'X-EA-Fragment',
        bool $inlineActions = true,
        ?string $controller = self::CONTROLLER,
        ?CsrfTokenManagerInterface $csrfTokenManager = null,
    ): EmbeddedListType {
        $registry = $this->createStub(AdminControllerRegistryInterface::class);
        $registry
            ->method('findCrudControllerByEntity')
            ->willReturnCallback(static fn(string $entity): ?string => Name::class === $entity ? $controller : null);

        return new EmbeddedListType($this->generator(), $registry, $header, $inlineActions, $csrfTokenManager);
    }

    /**
     * A URL generator that records its calls and generates `url:<filter>=<value>` from the filter it was given.
     */
    private function generator(): AdminUrlGeneratorInterface
    {
        $generator = $this->createStub(AdminUrlGeneratorInterface::class);
        $parameters = [];
        $generator
            ->method('unsetAll')
            ->willReturnCallback(function () use ($generator, &$parameters): AdminUrlGeneratorInterface {
                $this->calls[] = 'unsetAll';
                $parameters = [];

                return $generator;
            });
        $generator
            ->method('setController')
            ->willReturnCallback(function (string $fqcn) use ($generator): AdminUrlGeneratorInterface {
                $this->calls[] = 'setController:' . $fqcn;

                return $generator;
            });
        $generator
            ->method('setAction')
            ->willReturnCallback(function (string $action) use ($generator): AdminUrlGeneratorInterface {
                $this->calls[] = 'setAction:' . $action;

                return $generator;
            });
        $generator
            ->method('set')
            ->willReturnCallback(function (string $name, mixed $value) use (
                $generator,
                &$parameters,
            ): AdminUrlGeneratorInterface {
                self::assertIsString($value);
                $this->calls[] = 'set:' . $name . '=' . $value;
                $parameters[$name] = $value;

                return $generator;
            });
        $generator
            ->method('generateUrl')
            ->willReturnCallback(function () use (&$parameters): string {
                $this->calls[] = 'generateUrl';
                foreach ($parameters as $name => $value) {
                    $match = [];
                    if (1 === preg_match('/^filters\[(.+)\]\[value\]$/', $name, $match)) {
                        return 'url:' . $match[1] . '=' . $value;
                    }
                }

                return 'url:';
            });

        return $generator;
    }

    /**
     * @return PersistentCollection<int, object>
     */
    private function collection(
        ManyToManyInverseSideMapping|ManyToManyOwningSideMapping|OneToManyAssociationMapping $mapping,
        object $owner,
    ): PersistentCollection {
        $metadata = $this->createStub(ClassMetadata::class);
        $metadata->method('getName')->willReturn(Name::class);
        $collection = new PersistentCollection(null, $metadata, new ArrayCollection());
        $collection->setOwner($owner, $mapping);

        return $collection;
    }

    private function form(mixed $data, ?object $parent = null, bool $hasParent = true): FormInterface
    {
        $form = $this->createStub(FormInterface::class);
        $form->method('getData')->willReturn($data);
        if ($hasParent) {
            $parentForm = $this->createStub(FormInterface::class);
            $parentForm->method('getData')->willReturn($parent);
            $form->method('getParent')->willReturn($parentForm);
        }

        return $form;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function view(
        FormInterface $form,
        array $options = [],
        string $header = 'X-EA-Fragment',
        ?string $controller = self::CONTROLLER,
        ?CsrfTokenManagerInterface $csrfTokenManager = null,
    ): FormView {
        $type = $this->type($header, controller: $controller, csrfTokenManager: $csrfTokenManager);
        $resolver = new OptionsResolver();
        $type->configureOptions($resolver);
        $view = new FormView();
        // Doctrine's mappings raise a warning on a property of the other side: debug kernels make it an error.
        set_error_handler(static function (int $severity, string $message): never {
            throw new \ErrorException($message, 0, $severity);
        });
        try {
            $type->buildView($view, $form, $resolver->resolve($options));
        } finally {
            restore_error_handler();
        }

        return $view;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function url(FormInterface $form, array $options = [], ?string $controller = self::CONTROLLER): ?string
    {
        return self::nullableString($this->view($form, $options, controller: $controller)->vars['embedded_list_url']);
    }

    private static function nullableString(mixed $value): ?string
    {
        self::assertTrue(null === $value || \is_string($value));

        return $value;
    }
}
