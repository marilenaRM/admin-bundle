<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\ImageUploadType;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Validation;

final class ImageUploadTypeTest extends TypeTestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/lumine-image-upload-test-' . uniqid('', true);
        mkdir($this->projectDir . '/public/uploads/images', 0o775, true);

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach (glob($this->projectDir . '/public/uploads/images/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->projectDir . '/public/uploads/images');
        @rmdir($this->projectDir . '/public/uploads');
        @rmdir($this->projectDir . '/public');
        @rmdir($this->projectDir);
    }

    protected function getExtensions(): array
    {
        $validator = Validation::createValidator();

        return [
            new HttpFoundationExtension(),
            new ValidatorExtension($validator),
        ];
    }

    protected function getTypes(): array
    {
        return [new ImageUploadType($this->projectDir)];
    }

    public function testDefaultMimeTypesDoNotIncludeSvg(): void
    {
        $form = $this->factory->create(ImageUploadType::class);
        $resolvedOptions = $form->getConfig()->getOptions();

        self::assertFalse(
            in_array('image/svg+xml', $resolvedOptions['allowed_mime_types'], true),
            'image/svg+xml must not be a default allowed MIME type.',
        );
    }

    public function testDefaultMimeTypesIncludeStandardFormats(): void
    {
        $form = $this->factory->create(ImageUploadType::class);
        $resolvedOptions = $form->getConfig()->getOptions();

        $mimes = $resolvedOptions['allowed_mime_types'];
        self::assertContains('image/jpeg', $mimes);
        self::assertContains('image/png', $mimes);
        self::assertContains('image/webp', $mimes);
    }
}
