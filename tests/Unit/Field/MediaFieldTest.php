<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\MediaField;
use Sensiolabs\LumineAdminBundle\Form\Type\MediaUploadType;

final class MediaFieldTest extends TestCase
{
    private MediaField $field;

    protected function setUp(): void
    {
        $this->field = MediaField::make('gallery');
    }

    public function testGetFormType(): void
    {
        self::assertSame(MediaUploadType::class, $this->field->getFormType());
    }

    public function testGetFormOptionsDefaults(): void
    {
        $options = $this->field->getFormOptions();

        self::assertSame('Gallery', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('uploads/media', $options['upload_dir']);
        self::assertSame(10, $options['max_files']);
        self::assertNull($options['allowed_mime_types']);
        self::assertNull($options['max_size']);
        self::assertFalse($options['delete_orphans']);
    }

    public function testWithUploadDirTrimsSlashes(): void
    {
        $options = MediaField::make('gallery')->withUploadDir('/media/files/')->getFormOptions();

        self::assertSame('media/files', $options['upload_dir']);
    }

    public function testWithUploadDirRejectsPathTraversal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        MediaField::make('gallery')->withUploadDir('../../config');
    }

    public function testWithUploadDirRejectsEmbeddedDotDot(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        MediaField::make('gallery')->withUploadDir('uploads/../secret');
    }

    public function testWithMaxFiles(): void
    {
        $options = MediaField::make('gallery')->withMaxFiles(5)->getFormOptions();

        self::assertSame(5, $options['max_files']);
    }

    public function testWithAllowedMimeTypes(): void
    {
        $mimes = ['image/jpeg', 'image/png'];
        $options = MediaField::make('gallery')->withAllowedMimeTypes($mimes)->getFormOptions();

        self::assertSame($mimes, $options['allowed_mime_types']);
    }

    public function testWithMaxSize(): void
    {
        $options = MediaField::make('gallery')->withMaxSize('5M')->getFormOptions();

        self::assertSame('5M', $options['max_size']);
    }

    public function testWithDeleteOrphans(): void
    {
        $options = MediaField::make('gallery')->withDeleteOrphans(true)->getFormOptions();

        self::assertTrue($options['delete_orphans']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            $this->field->renderValue(null),
        );
    }

    public function testRenderValueEmptyArray(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            $this->field->renderValue([]),
        );
    }

    public function testRenderValueImageFile(): void
    {
        $html = $this->field->renderValue(['photo.jpg']);

        self::assertStringContainsString('<img ', $html);
        self::assertStringContainsString('/uploads/media/photo.jpg', $html);
        self::assertStringContainsString('loading="lazy"', $html);
    }

    public function testRenderValueNonImageFile(): void
    {
        $html = $this->field->renderValue(['report.pdf']);

        self::assertStringContainsString('<a ', $html);
        self::assertStringContainsString('/uploads/media/report.pdf', $html);
        self::assertStringContainsString('target="_blank"', $html);
    }

    public function testRenderValueXssEscaping(): void
    {
        $html = $this->field->renderValue(['<script>xss</script>.jpg']);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderValueUsesCustomUploadDir(): void
    {
        $field = MediaField::make('gallery')->withUploadDir('media/products');
        $html = $field->renderValue(['photo.png']);

        self::assertStringContainsString('/media/products/photo.png', $html);
    }

    public function testRenderValueMultipleFiles(): void
    {
        $html = $this->field->renderValue(['image.jpg', 'document.pdf']);

        self::assertStringContainsString('<img ', $html);
        self::assertStringContainsString('<a ', $html);
    }

    public function testFluentSettersReturnStatic(): void
    {
        $field = MediaField::make('gallery');

        self::assertInstanceOf(MediaField::class, $field->withUploadDir('uploads/test'));
        self::assertInstanceOf(MediaField::class, $field->withAllowedMimeTypes(['image/png']));
        self::assertInstanceOf(MediaField::class, $field->withMaxSize('2M'));
        self::assertInstanceOf(MediaField::class, $field->withMaxFiles(5));
        self::assertInstanceOf(MediaField::class, $field->withDeleteOrphans(true));
    }
}
