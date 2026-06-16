<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\FileUploadType;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validation;

final class FileUploadTypeTest extends TypeTestCase
{
    private string $projectDir;
    private string $uploadDir;
    private string $absoluteUploadDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/lumine-upload-test-' . uniqid('', true);
        $this->uploadDir = 'test-uploads';
        $this->absoluteUploadDir = $this->projectDir . '/public/' . $this->uploadDir;
        mkdir($this->absoluteUploadDir, 0o775, true);

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if (is_dir($this->absoluteUploadDir)) {
            foreach (glob($this->absoluteUploadDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->absoluteUploadDir);
        }

        $publicDir = $this->projectDir . '/public';
        if (is_dir($publicDir)) {
            @rmdir($publicDir);
        }
        if (is_dir($this->projectDir)) {
            @rmdir($this->projectDir);
        }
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
        return [new FileUploadType($this->projectDir)];
    }

    private function createValidPng(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'lumine_png_');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        return $path;
    }

    public function testRejectedMimeTypeLeavesNoFileOnDisk(): void
    {
        $tmpPath = $this->createValidPng();

        $uploadedFile = new UploadedFile(
            $tmpPath,
            'image.png',
            'application/octet-stream',
            null,
            true,
        );

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'allowed_mime_types' => ['image/jpeg'],
        ]);

        $form->submit([
            'file' => $uploadedFile,
            'current_filename' => '',
        ]);

        $files = glob($this->absoluteUploadDir . '/*') ?: [];
        self::assertCount(0, $files, 'A rejected upload must leave no file on disk.');

        @unlink($tmpPath);
    }

    public function testValidUploadMovesFileToDisk(): void
    {
        $tmpPath = $this->createValidPng();

        $uploadedFile = new UploadedFile(
            $tmpPath,
            'image.png',
            'image/png',
            null,
            true,
        );

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'allowed_mime_types' => ['image/png'],
        ]);

        $form->submit([
            'file' => $uploadedFile,
            'current_filename' => '',
        ]);

        self::assertTrue($form->isValid());

        $files = glob($this->absoluteUploadDir . '/*') ?: [];
        self::assertCount(1, $files, 'A valid upload must create exactly one file on disk.');
    }

    public function testValidUploadCreatesMissingUploadDirectory(): void
    {
        rmdir($this->absoluteUploadDir);

        $tmpPath = $this->createValidPng();

        $uploadedFile = new UploadedFile(
            $tmpPath,
            'image.png',
            'image/png',
            null,
            true,
        );

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'allowed_mime_types' => ['image/png'],
        ]);

        $form->submit([
            'file' => $uploadedFile,
            'current_filename' => '',
        ]);

        self::assertTrue($form->isValid());
        self::assertDirectoryExists($this->absoluteUploadDir);

        $files = glob($this->absoluteUploadDir . '/*') ?: [];
        self::assertCount(1, $files, 'A valid upload must create the missing upload directory.');
    }

    public function testReplacementDeletesOldFileWhenDeleteOrphansIsTrue(): void
    {
        $oldFilename = 'old-photo.png';
        $oldPath = $this->absoluteUploadDir . '/' . $oldFilename;
        file_put_contents($oldPath, 'old-content');

        $tmpPath = $this->createValidPng();

        $uploadedFile = new UploadedFile(
            $tmpPath,
            'new-image.png',
            'image/png',
            null,
            true,
        );

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'allowed_mime_types' => ['image/png'],
            'delete_orphans' => true,
        ]);

        $form->submit([
            'file' => $uploadedFile,
            'current_filename' => $oldFilename,
        ]);

        self::assertTrue($form->isValid());
        self::assertFileDoesNotExist($oldPath, 'Old file must be deleted when delete_orphans=true.');

        $files = glob($this->absoluteUploadDir . '/*') ?: [];
        self::assertCount(1, $files, 'Only the new file must remain.');
    }

    public function testReplacementKeepsOldFileWhenDeleteOrphansIsFalse(): void
    {
        $oldFilename = 'old-photo.png';
        $oldPath = $this->absoluteUploadDir . '/' . $oldFilename;
        file_put_contents($oldPath, 'old-content');

        $tmpPath = $this->createValidPng();

        $uploadedFile = new UploadedFile(
            $tmpPath,
            'new-image.png',
            'image/png',
            null,
            true,
        );

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'allowed_mime_types' => ['image/png'],
            'delete_orphans' => false,
        ]);

        $form->submit([
            'file' => $uploadedFile,
            'current_filename' => $oldFilename,
        ]);

        self::assertTrue($form->isValid());
        self::assertFileExists($oldPath, 'Old file must be kept when delete_orphans=false.');

        $files = glob($this->absoluteUploadDir . '/*') ?: [];
        self::assertCount(2, $files, 'Both old and new files must exist.');
    }
}
