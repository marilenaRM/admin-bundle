<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\FileField;
use Sensiolabs\LumineAdminBundle\Form\Type\FileUploadType;

final class FileFieldTest extends TestCase
{
    private FileField $field;

    protected function setUp(): void
    {
        $this->field = FileField::make('document');
    }

    public function testGetFormType(): void
    {
        self::assertSame(FileUploadType::class, $this->field->getFormType());
    }

    public function testGetFormOptionsDefaults(): void
    {
        $options = $this->field->getFormOptions();

        self::assertSame('Document', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('uploads', $options['upload_dir']);
        self::assertNull($options['allowed_mime_types']);
        self::assertNull($options['max_size']);
    }

    public function testSetUploadDir(): void
    {
        $options = FileField::make('doc')->setUploadDir('/files/docs/')->getFormOptions();

        self::assertSame('files/docs', $options['upload_dir']);
    }

    public function testSetUploadDirRejectsPathTraversal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        FileField::make('doc')->setUploadDir('../../config');
    }

    public function testSetUploadDirRejectsEmbeddedDotDot(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        FileField::make('doc')->setUploadDir('uploads/../secret');
    }

    public function testSetAllowedMimeTypes(): void
    {
        $mimes = ['application/pdf', 'application/zip'];
        $options = FileField::make('doc')->setAllowedMimeTypes($mimes)->getFormOptions();

        self::assertSame($mimes, $options['allowed_mime_types']);
    }

    public function testSetMaxSize(): void
    {
        $options = FileField::make('doc')->setMaxSize('10M')->getFormOptions();

        self::assertSame('10M', $options['max_size']);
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
        $html = $this->field->renderValue('report.pdf');

        self::assertStringContainsString('/uploads/report.pdf', $html);
        self::assertStringContainsString('report.pdf', $html);
        self::assertStringContainsString('<a ', $html);
        self::assertStringContainsString('target="_blank"', $html);
    }

    public function testRenderValueEscapesXss(): void
    {
        $html = $this->field->renderValue('<script>alert(1)</script>.pdf');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderValueUsesCustomUploadDir(): void
    {
        $field = FileField::make('doc')->setUploadDir('private/files');
        $html = $field->renderValue('contract.pdf');

        self::assertStringContainsString('/private/files/contract.pdf', $html);
    }

    public function testRenderValueEncodesSpacesInUrl(): void
    {
        $html = $this->field->renderValue('my report 2024.pdf');

        self::assertStringContainsString('href="/uploads/my%20report%202024.pdf"', $html);
        self::assertStringContainsString('>my report 2024.pdf<', $html);
    }

    public function testRenderValueEncodesSpecialCharsInUrl(): void
    {
        $html = $this->field->renderValue('rapport (final) & bilan.pdf');

        self::assertStringContainsString('href="/uploads/rapport%20%28final%29%20%26%20bilan.pdf"', $html);
        self::assertStringContainsString('>rapport (final) &amp; bilan.pdf<', $html);
    }
}
