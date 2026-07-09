<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\OneToManyField;

final class OneToManyFieldTest extends TestCase
{
    private OneToManyField $field;

    protected function setUp(): void
    {
        $this->field = OneToManyField::make('products');
    }

    public function testGetName(): void
    {
        self::assertSame('products', $this->field->getName());
    }

    public function testIsNeverShownOnForm(): void
    {
        self::assertFalse($this->field->isShownOnForm());
    }

    public function testIsNeverShownOnIndex(): void
    {
        self::assertFalse($this->field->isShownOnIndex());
    }

    public function testGetFormTypeThrows(): void
    {
        $this->expectException(\LogicException::class);
        $this->field->getFormType();
    }

    public function testRenderValueNull(): void
    {
        self::assertSame('<span class="text-gray-400">—</span>', $this->field->renderValue(null));
    }

    public function testRenderValueEmptyArray(): void
    {
        self::assertSame('<span class="text-gray-400">—</span>', $this->field->renderValue([]));
    }

    public function testRenderValueEmptyDoctrineCollection(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            $this->field->renderValue(new ArrayCollection()),
        );
    }

    public function testRenderValueWithoutColumnsRendersAsList(): void
    {
        $item = new class {
            public function __toString(): string { return 'Item A'; }
        };

        $result = $this->field->renderValue([$item]);

        self::assertStringContainsString('<ul', $result);
        self::assertStringContainsString('Item A', $result);
    }

    public function testRenderValueListEscapesXss(): void
    {
        $item = new class {
            public function __toString(): string { return '<script>alert(1)</script>'; }
        };

        $result = $this->field->renderValue([$item]);

        self::assertStringNotContainsString('<script>', $result);
        self::assertStringContainsString('&lt;script&gt;', $result);
    }

    public function testRenderValueWithDoctrineCollection(): void
    {
        $item = new class {
            public function __toString(): string { return 'Tag A'; }
        };

        $result = $this->field->renderValue(new ArrayCollection([$item]));

        self::assertStringContainsString('Tag A', $result);
    }

    public function testRenderValueWithColumnsRendersAsTable(): void
    {
        $item = new class {
            public function getName(): string { return 'Widget'; }

            public function getPrice(): string { return '9.99'; }
        };

        $result = OneToManyField::make('products')
            ->setColumns(['name', 'price'])
            ->renderValue([$item]);

        self::assertStringContainsString('<table', $result);
        self::assertStringContainsString('Widget', $result);
        self::assertStringContainsString('9.99', $result);
    }

    public function testRenderValueColumnHeadersDisplayUcfirst(): void
    {
        $item = new class {
            public function getName(): string { return 'x'; }
        };

        $result = OneToManyField::make('products')
            ->setColumns(['name'])
            ->renderValue([$item]);

        self::assertStringContainsString('Name', $result);
    }

    public function testRenderValueNullCellDisplaysDash(): void
    {
        $item = new class {
            public function getName(): ?string { return null; }
        };

        $result = OneToManyField::make('products')
            ->setColumns(['name'])
            ->renderValue([$item]);

        self::assertStringContainsString('—', $result);
    }

    public function testRenderValueTableEscapesXss(): void
    {
        $item = new class {
            public function getName(): string { return '<b>hack</b>'; }
        };

        $result = OneToManyField::make('products')
            ->setColumns(['name'])
            ->renderValue([$item]);

        self::assertStringNotContainsString('<b>', $result);
        self::assertStringContainsString('&lt;b&gt;', $result);
    }

    public function testRenderValueTableMultipleRows(): void
    {
        $makeItem = static fn (string $name) => new class ($name) {
            public function __construct(private string $name) {}

            public function getName(): string { return $this->name; }
        };

        $result = OneToManyField::make('products')
            ->setColumns(['name'])
            ->renderValue([$makeItem('Alpha'), $makeItem('Beta')]);

        self::assertStringContainsString('Alpha', $result);
        self::assertStringContainsString('Beta', $result);
    }
}
