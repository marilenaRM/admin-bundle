<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Symfony\Component\Form\Extension\Core\Type\EnumType;

enum EnumFieldTestStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Pending = 'pending';
}

enum EnumFieldTestStatusWithLabel: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::Inactive => 'Inactif',
        };
    }
}

final class EnumFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(
            EnumType::class,
            EnumField::forEnum('status', EnumFieldTestStatus::class)->getFormType(),
        );
    }

    public function testGetFormOptions(): void
    {
        $options = EnumField::forEnum('status', EnumFieldTestStatus::class)
            ->setLabel('Statut')
            ->getFormOptions();

        self::assertSame(EnumFieldTestStatus::class, $options['class']);
        self::assertSame('Statut', $options['label']);
        self::assertFalse($options['required']);
    }

    public function testGetFormOptionsThrowsWithoutForEnum(): void
    {
        $this->expectException(\LogicException::class);

        EnumField::make('status')->getFormOptions();
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            EnumField::forEnum('status', EnumFieldTestStatus::class)->renderValue(null),
        );
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $expected): void
    {
        self::assertSame(
            $expected,
            EnumField::forEnum('status', EnumFieldTestStatus::class)->renderValue($value),
        );
    }

    public static function renderValueProvider(): array
    {
        return [
            'active case uses value' => [EnumFieldTestStatus::Active, 'active'],
            'inactive case uses value' => [EnumFieldTestStatus::Inactive, 'inactive'],
            'string passthrough' => ['active', 'active'],
        ];
    }

    public function testRenderValueUsesLabelMethodWhenDefined(): void
    {
        self::assertSame(
            'Actif',
            EnumField::forEnum('status', EnumFieldTestStatusWithLabel::class)
                ->renderValue(EnumFieldTestStatusWithLabel::Active),
        );
    }

    public function testRenderValueEscapesXssFromStringValue(): void
    {
        self::assertSame(
            '&lt;b&gt;x&lt;/b&gt;',
            EnumField::forEnum('status', EnumFieldTestStatus::class)->renderValue('<b>x</b>'),
        );
    }

    public function testBadgeWrapsEnumValueInSpan(): void
    {
        $html = EnumField::forEnum('status', EnumFieldTestStatus::class)
            ->badge()
            ->renderValue(EnumFieldTestStatus::Active);
        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('active', $html);
    }

    public function testBadgeUsesColorMap(): void
    {
        $html = EnumField::forEnum('status', EnumFieldTestStatus::class)
            ->badge()
            ->colors([EnumFieldTestStatus::Active->value => 'green'])
            ->renderValue(EnumFieldTestStatus::Active);
        self::assertSame('<span class="badge badge-green">active</span>', $html);
    }

    public function testBadgeUsesLabelMethodWhenDefined(): void
    {
        $html = EnumField::forEnum('status', EnumFieldTestStatusWithLabel::class)
            ->badge()
            ->renderValue(EnumFieldTestStatusWithLabel::Active);
        self::assertStringContainsString('Actif', $html);
        self::assertStringContainsString('badge', $html);
    }

    public function testBadgeNullReturnsDash(): void
    {
        $html = EnumField::forEnum('status', EnumFieldTestStatus::class)
            ->badge()
            ->renderValue(null);
        self::assertSame('<span class="text-gray-400">—</span>', $html);
    }
}
