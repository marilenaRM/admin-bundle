<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\ImageField;
use Sensiolabs\LumineAdminBundle\Form\Type\ImageUploadType;

final class ImageFieldTest extends TestCase
{
    private ImageField $field;

    protected function setUp(): void
    {
        $this->field = ImageField::make('photo');
    }

    public function testGetFormType(): void
    {
        self::assertSame(ImageUploadType::class, $this->field->getFormType());
    }

    public function testGetFormOptionsDefaults(): void
    {
        $options = $this->field->getFormOptions();

        self::assertSame('Photo', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('uploads/images', $options['upload_dir']);
        self::assertContains('image/jpeg', $options['allowed_mime_types']);
        self::assertContains('image/png', $options['allowed_mime_types']);
        self::assertContains('image/webp', $options['allowed_mime_types']);
        self::assertNull($options['max_size']);
    }

    public function testDefaultMimeTypesDoNotIncludeSvg(): void
    {
        $options = $this->field->getFormOptions();

        self::assertFalse(
            in_array('image/svg+xml', $options['allowed_mime_types'], true),
            'image/svg+xml must not be a default allowed MIME type.',
        );
    }

    public function testSetUploadDir(): void
    {
        $options = ImageField::make('photo')->setUploadDir('images/products')->getFormOptions();

        self::assertSame('images/products', $options['upload_dir']);
    }

    public function testSetMaxSize(): void
    {
        $options = ImageField::make('photo')->setMaxSize('2M')->getFormOptions();

        self::assertSame('2M', $options['max_size']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            $this->field->renderValue(null),
        );
    }

    public function testRenderValueEmptyString(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            $this->field->renderValue(''),
        );
    }

    public function testRenderValueFilename(): void
    {
        $html = $this->field->renderValue('product.jpg');

        self::assertStringContainsString('<img ', $html);
        self::assertStringContainsString('/uploads/images/product.jpg', $html);
        self::assertStringContainsString('loading="lazy"', $html);
        self::assertStringContainsString('width="48"', $html);
        self::assertStringContainsString('height="48"', $html);
    }

    public function testSetThumbnailDimensions(): void
    {
        $html = ImageField::make('photo')
            ->setThumbnailWidth(120)
            ->setThumbnailHeight(80)
            ->renderValue('banner.png');

        self::assertStringContainsString('width="120"', $html);
        self::assertStringContainsString('height="80"', $html);
    }

    public function testRenderValueEscapesXss(): void
    {
        $html = $this->field->renderValue('"><script>alert(1)</script>.jpg');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderValueUsesCustomUploadDir(): void
    {
        $field = ImageField::make('photo')->setUploadDir('media/avatars');
        $html = $field->renderValue('avatar.png');

        self::assertStringContainsString('/media/avatars/avatar.png', $html);
    }
}
