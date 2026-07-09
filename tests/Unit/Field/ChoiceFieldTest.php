<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\ChoiceField;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

final class ChoiceFieldTest extends TestCase
{
    private ChoiceField $field;

    protected function setUp(): void
    {
        $this->field = ChoiceField::make('status')
            ->setChoices(['Active' => 'active', 'Inactive' => 'inactive']);
    }

    public function testGetFormType(): void
    {
        self::assertSame(ChoiceType::class, $this->field->getFormType());
    }

    public function testGetFormOptionsDefaults(): void
    {
        $options = $this->field->getFormOptions();

        self::assertSame(['Active' => 'active', 'Inactive' => 'inactive'], $options['choices']);
        self::assertFalse($options['expanded']);
        self::assertFalse($options['multiple']);
        self::assertFalse($options['required']);
    }

    public function testExpanded(): void
    {
        $this->field->expanded();

        self::assertTrue($this->field->getFormOptions()['expanded']);
    }

    public function testExpandedCanBeDisabled(): void
    {
        $this->field->expanded()->expanded(false);

        self::assertFalse($this->field->getFormOptions()['expanded']);
    }

    public function testMultiple(): void
    {
        $this->field->multiple();

        self::assertTrue($this->field->getFormOptions()['multiple']);
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $expected): void
    {
        self::assertSame($expected, $this->field->renderValue($value));
    }

    public static function renderValueProvider(): array
    {
        return [
            'null' => [null, '<span class="text-gray-400">—</span>'],
            'empty string' => ['', '<span class="text-gray-400">—</span>'],
            'known value returns label' => ['active', 'Active'],
            'known value inactive' => ['inactive', 'Inactive'],
            'unknown value passes through' => ['unknown', 'unknown'],
        ];
    }

    public function testRenderValueEscapesXss(): void
    {
        $field = ChoiceField::make('x')->setChoices(['<b>Bold</b>' => 'bold']);

        self::assertSame('&lt;b&gt;Bold&lt;/b&gt;', $field->renderValue('bold'));
    }

    public function testRenderValueWithMultipleArrayReturnsLabels(): void
    {
        $field = ChoiceField::make('roles')
            ->setChoices(['Admin' => 'admin', 'User' => 'user', 'Viewer' => 'viewer'])
            ->multiple();

        self::assertSame('Admin, User', $field->renderValue(['admin', 'user']));
    }

    public function testRenderValueWithMultipleEmptyArrayReturnsDash(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            $this->field->renderValue([]),
        );
    }

    public function testRenderValueWithMultipleUnknownValuesFallThrough(): void
    {
        $field = ChoiceField::make('x')->setChoices(['Active' => 'active'])->multiple();

        // known value 'active' → label 'Active'; unknown value falls back to raw value
        self::assertSame('Active, unknown', $field->renderValue(['active', 'unknown']));
    }

    public function testBadgeSingleValueRendersSpan(): void
    {
        $html = $this->field->badge()->renderValue('active');
        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('Active', $html);
    }

    public function testBadgeMultipleValuesRendersMultipleSpans(): void
    {
        $field = ChoiceField::make('roles')
            ->setChoices(['Admin' => 'admin', 'User' => 'user'])
            ->multiple()
            ->badge();
        $html = $field->renderValue(['admin', 'user']);
        self::assertSame(2, substr_count($html, '<span class="badge'));
        self::assertStringContainsString('Admin', $html);
        self::assertStringContainsString('User', $html);
    }

    public function testBadgeColorMapOnChoiceField(): void
    {
        $field = ChoiceField::make('status')
            ->setChoices(['Active' => 'active'])
            ->badge()
            ->colors(['active' => 'green']);
        $html = $field->renderValue('active');
        self::assertSame('<span class="badge badge-green">Active</span>', $html);
    }
}
