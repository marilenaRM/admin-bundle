<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\MediaUploadType;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validation;

final class MediaUploadTypeTest extends TypeTestCase
{
    private string $projectDir;
    private string $uploadDir;
    private string $absoluteUploadDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/lumine-media-test-' . uniqid('', true);
        $this->uploadDir = 'test-media';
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
        return [new MediaUploadType($this->projectDir)];
    }

    private function createValidPng(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'lumine_media_png_');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        return $path;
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

        // No mime-type constraint: the file must be accepted and moved to disk.
        $form = $this->factory->create(MediaUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
        ]);

        $form->submit([
            'files' => [$uploadedFile],
            'existing' => '[]',
            'deleted' => '[]',
        ]);

        self::assertTrue($form->isValid());

        $files = glob($this->absoluteUploadDir . '/*') ?: [];
        self::assertCount(1, $files, 'A valid upload must create exactly one file on disk.');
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

        $form = $this->factory->create(MediaUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'allowed_mime_types' => ['image/jpeg'],
        ]);

        $form->submit([
            'files' => [$uploadedFile],
            'existing' => '[]',
            'deleted' => '[]',
        ]);

        $files = glob($this->absoluteUploadDir . '/*') ?: [];
        self::assertCount(0, $files, 'A rejected upload must leave no file on disk.');

        @unlink($tmpPath);
    }

    public function testDeleteOrphansTrueRemovesDeletedFiles(): void
    {
        $oldFilename = 'old-photo.png';
        $oldPath = $this->absoluteUploadDir . '/' . $oldFilename;
        file_put_contents($oldPath, 'old-content');

        $form = $this->factory->create(MediaUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'delete_orphans' => true,
        ]);

        $form->submit([
            'files' => [],
            'existing' => '[]',
            'deleted' => json_encode([$oldFilename]),
        ]);

        self::assertTrue($form->isValid());
        self::assertFileDoesNotExist($oldPath, 'Marked file must be deleted when delete_orphans=true.');
    }

    public function testDeleteOrphansFalseKeepsDeletedFiles(): void
    {
        $oldFilename = 'old-photo.png';
        $oldPath = $this->absoluteUploadDir . '/' . $oldFilename;
        file_put_contents($oldPath, 'old-content');

        $form = $this->factory->create(MediaUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'delete_orphans' => false,
        ]);

        $form->submit([
            'files' => [],
            'existing' => json_encode([$oldFilename]),
            'deleted' => json_encode([$oldFilename]),
        ]);

        self::assertTrue($form->isValid());
        self::assertFileExists($oldPath, 'File must be kept on disk when delete_orphans=false.');
    }

    public function testDeletedJsonFieldRemovesFileFromDisk(): void
    {
        $filename = 'to-delete.png';
        $filePath = $this->absoluteUploadDir . '/' . $filename;
        file_put_contents($filePath, 'content');

        $form = $this->factory->create(MediaUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'delete_orphans' => true,
        ]);

        $form->submit([
            'files' => [],
            'existing' => '[]',
            'deleted' => json_encode([$filename]),
        ]);

        self::assertTrue($form->isValid());
        self::assertFileDoesNotExist($filePath);
    }

    public function testPathTraversalInDeletedIsNeutralized(): void
    {
        // Create a file outside the upload dir that could be targeted via path traversal
        $secretPath = $this->projectDir . '/public/secret.txt';
        file_put_contents($secretPath, 'secret-content');

        $form = $this->factory->create(MediaUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
            'delete_orphans' => true,
        ]);

        $form->submit([
            'files' => [],
            'existing' => '[]',
            'deleted' => json_encode(['../../secret.txt']),
        ]);

        self::assertTrue($form->isValid());
        self::assertFileExists($secretPath, 'basename() must prevent path traversal — secret.txt must not be deleted.');

        @unlink($secretPath);
    }

    public function testSubmitWithoutNewFilePreservesExistingFilenames(): void
    {
        $existing = ['file-a.png', 'file-b.pdf'];

        $form = $this->factory->create(MediaUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
        ]);

        $form->submit([
            'files' => [],
            'existing' => json_encode($existing),
            'deleted' => '[]',
        ]);

        self::assertTrue($form->isValid());

        $result = $form->getData();
        self::assertSame($existing, $result);
    }

    public function testDeletedFilenameIsRemovedFromResultArray(): void
    {
        $existing = ['keep.png', 'remove.png'];

        $form = $this->factory->create(MediaUploadType::class, null, [
            'upload_dir' => $this->uploadDir,
        ]);

        $form->submit([
            'files' => [],
            'existing' => json_encode($existing),
            'deleted' => json_encode(['remove.png']),
        ]);

        self::assertTrue($form->isValid());

        $result = $form->getData();
        self::assertSame(['keep.png'], $result);
        self::assertNotContains('remove.png', $result);
    }
}
