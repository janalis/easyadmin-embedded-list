<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\Field;

use Janalis\EasyAdminEmbeddedList\Field\EmbeddedListField;
use Janalis\EasyAdminEmbeddedList\Form\Type\EmbeddedListType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\TranslatableMessage;

#[CoversClass(EmbeddedListField::class)]
final class EmbeddedListFieldTest extends TestCase
{
    public function testItIsAListPlaceholderWithItsThemeAndScript(): void
    {
        $field = EmbeddedListField::new('books', 'Books')->getAsDto();

        self::assertSame('books', $field->getProperty());
        self::assertSame('Books', $field->getLabel());
        self::assertSame(EmbeddedListType::class, $field->getFormType());
        self::assertSame([EmbeddedListField::FORM_THEME], $field->getFormThemes());
        self::assertSame('field-embedded-list', $field->getCssClass());
        $scripts = $field->getAssets()->getJsAssets();
        self::assertCount(1, $scripts);
        $script = array_values($scripts)[0];
        self::assertSame(EmbeddedListField::ASSET, $script->getValue());
        self::assertSame(['type' => 'module'], $script->getHtmlAttributes());
        self::assertNull($field->getTemplatePath());
        self::assertSame([], $field->getFormTypeOptions());
    }

    public function testItIsUnlabelledByDefault(): void
    {
        self::assertFalse(EmbeddedListField::new('books')->getAsDto()->getLabel());
        $label = new TranslatableMessage('books');
        self::assertSame($label, EmbeddedListField::new('books', $label)->getAsDto()->getLabel());
    }

    public function testAComputedCollectionNamesItsCrudControllerAndFilter(): void
    {
        $field = EmbeddedListField::new('reviews')
            ->setFormTypeOption('attr.class', 'kept')
            ->setEmbeddedController('App\Controller\ReviewCrudController', 'author')
            ->getAsDto();

        self::assertSame(
            'App\Controller\ReviewCrudController',
            $field->getFormTypeOption(EmbeddedListField::OPTION_CONTROLLER),
        );
        self::assertSame('author', $field->getFormTypeOption(EmbeddedListField::OPTION_FILTER_FIELD));
        self::assertSame('kept', $field->getFormTypeOption('attr.class'));
    }
}
