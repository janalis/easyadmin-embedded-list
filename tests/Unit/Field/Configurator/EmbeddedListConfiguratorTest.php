<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\Field\Configurator;

use Doctrine\ORM\Mapping\ClassMetadata;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Janalis\EasyAdminEmbeddedList\Field\Configurator\EmbeddedListConfigurator;
use Janalis\EasyAdminEmbeddedList\Field\EmbeddedListField;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EmbeddedListConfigurator::class)]
#[UsesClass(EmbeddedListField::class)]
final class EmbeddedListConfiguratorTest extends TestCase
{
    public function testItConfiguresEmbeddedListsOnly(): void
    {
        $list = EmbeddedListField::new('books')->getAsDto();
        $text = TextField::new('name')->getAsDto();
        // EasyAdmin's FieldCollection sets the class of each field.
        $list->setFieldFqcn(EmbeddedListField::class);
        $text->setFieldFqcn(TextField::class);

        self::assertTrue(self::configurator()->supports($list, self::entity()));
        self::assertFalse(self::configurator()->supports($text, self::entity()));
    }

    public function testItRunsBeforeEasyAdminGuessesTheRequiredOption(): void
    {
        self::assertGreaterThan(9999, EmbeddedListConfigurator::PRIORITY);
    }

    public function testALabelledListGetsTheConfiguredTemplateColumnsAndIsNotRequired(): void
    {
        $field = $this->configure(EmbeddedListField::new('books', 'Books')->getAsDto());

        self::assertSame('@App/count.html.twig', $field->getTemplatePath());
        self::assertSame('col-6', $field->getDefaultColumns());
        self::assertFalse($field->getFormTypeOption('required'));
    }

    public function testAnUnlabelledListSpansTheRow(): void
    {
        self::assertSame('col-12', $this->configure(EmbeddedListField::new('books')->getAsDto())->getDefaultColumns());
    }

    public function testWhatTheFieldSetsItselfIsKept(): void
    {
        $field = EmbeddedListField::new('books', 'Books')
            ->setTemplatePath('@App/own.html.twig')
            ->setFormTypeOption('required', true)
            ->getAsDto();
        $field->setDefaultColumns('col-3');

        $this->configure($field);

        self::assertSame('@App/own.html.twig', $field->getTemplatePath());
        self::assertSame('col-3', $field->getDefaultColumns());
        self::assertTrue($field->getFormTypeOption('required'));
    }

    private static function configurator(): EmbeddedListConfigurator
    {
        return new EmbeddedListConfigurator('@App/count.html.twig', 'col-6');
    }

    private static function entity(): EntityDto
    {
        return new EntityDto(\stdClass::class, new ClassMetadata(\stdClass::class));
    }

    private function configure(FieldDto $field): FieldDto
    {
        self::configurator()->configure($field, self::entity(), AdminContext::forTesting());

        return $field;
    }
}
