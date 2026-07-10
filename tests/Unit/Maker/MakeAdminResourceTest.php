<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Maker;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class MakeAdminResourceTest extends KernelTestCase
{
    private string $generatedFile;
    private ?string $originalContent = null;

    protected function setUp(): void
    {
        parent::setUp();

        $projectDir = self::getContainer()->getParameter('kernel.project_dir');
        $this->generatedFile = $projectDir . '/src/Admin/ProductResource.php';

        if (file_exists($this->generatedFile)) {
            $this->originalContent = file_get_contents($this->generatedFile);
            unlink($this->generatedFile);
        }
    }

    protected function tearDown(): void
    {
        if ($this->originalContent !== null) {
            file_put_contents($this->generatedFile, $this->originalContent);
        } elseif (file_exists($this->generatedFile)) {
            unlink($this->generatedFile);
        }

        parent::tearDown();
    }

    public function testGeneratesResourceWithDetectedFields(): void
    {
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);

        $commandTester = new CommandTester($application->find('make:admin:resource'));
        $commandTester->execute(
            ['entity-class' => 'Product'],
            ['interactive' => false],
        );

        $commandTester->assertCommandIsSuccessful();

        $this->assertFileExists($this->generatedFile);

        $content = file_get_contents($this->generatedFile);

        $this->assertStringContainsString("TextField::make('name')", $content);
        $this->assertStringContainsString("NumberField::make('price')", $content);
        $this->assertStringContainsString("TextareaField::make('description')", $content);
        $this->assertStringContainsString("BooleanField::make('inStock')", $content);
        $this->assertStringContainsString("DateTimeField::make('createdAt')->hideOnForm()", $content);
    }

    public function testGeneratedFileCompilesAndExtendsAbstractResource(): void
    {
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);

        $commandTester = new CommandTester($application->find('make:admin:resource'));
        $commandTester->execute(
            ['entity-class' => 'Product'],
            ['interactive' => false],
        );

        $commandTester->assertCommandIsSuccessful();
        $this->assertFileExists($this->generatedFile);

        exec(sprintf('php -l %s 2>&1', escapeshellarg($this->generatedFile)), $output, $returnCode);
        $this->assertSame(0, $returnCode, sprintf('Generated file has syntax errors: %s', implode("\n", $output)));

        $content = file_get_contents($this->generatedFile);
        $this->assertIsString($content, 'Could not read generated file');
        $this->assertStringContainsString('class ProductResource extends AbstractResource', $content);
        $this->assertStringContainsString('#[AsAdminResource', $content);
    }

    public function testGeneratesWithDeleteActionByDefault(): void
    {
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);

        $commandTester = new CommandTester($application->find('make:admin:resource'));
        $commandTester->execute(
            ['entity-class' => 'Product'],
            ['interactive' => false],
        );

        $content = file_get_contents($this->generatedFile);

        $this->assertStringContainsString('DeleteAction::make()', $content);
        $this->assertStringContainsString('EditAction::make()', $content);
        $this->assertStringContainsString('CreateAction::make()', $content);
    }

    public function testGeneratesWithRequiredRoleByDefault(): void
    {
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);

        $commandTester = new CommandTester($application->find('make:admin:resource'));
        $commandTester->execute(
            ['entity-class' => 'Product'],
            ['interactive' => false],
        );

        $content = file_get_contents($this->generatedFile);

        $this->assertStringContainsString("return 'ROLE_ADMIN'", $content);
        $this->assertStringNotContainsString('->requireRole(', $content);
    }

    public function testFailsForUnknownEntity(): void
    {
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);

        $commandTester = new CommandTester($application->find('make:admin:resource'));
        $commandTester->execute(
            ['entity-class' => 'NonExistentEntity'],
            ['interactive' => false],
        );

        $this->assertStringContainsString('NonExistentEntity', $commandTester->getDisplay());
        $this->assertFileDoesNotExist(
            self::getContainer()->getParameter('kernel.project_dir') . '/src/Admin/NonExistentEntityResource.php',
        );
    }

    public function testGeneratesUserResourceWithEmailField(): void
    {
        $projectDir = self::getContainer()->getParameter('kernel.project_dir');
        $generatedUserFile = $projectDir . '/src/Admin/UserResource.php';
        $originalUserContent = null;

        if (file_exists($generatedUserFile)) {
            $originalUserContent = file_get_contents($generatedUserFile);
            unlink($generatedUserFile);
        }

        try {
            $application = new Application(self::$kernel);
            $application->setAutoExit(false);

            $commandTester = new CommandTester($application->find('make:admin:resource'));
            $commandTester->execute(
                ['entity-class' => 'User'],
                ['interactive' => false],
            );

            $commandTester->assertCommandIsSuccessful();
            $this->assertFileExists($generatedUserFile);

            exec(sprintf('php -l %s 2>&1', escapeshellarg($generatedUserFile)), $output, $returnCode);
            $this->assertSame(0, $returnCode, sprintf('Generated file has syntax errors: %s', implode("\n", $output)));

            $content = file_get_contents($generatedUserFile);

            $this->assertStringContainsString("EmailField::make('email')", $content);
            $this->assertStringContainsString("BooleanField::make('isActive')", $content);
            $this->assertStringContainsString("TextField::make('name')", $content);
            $this->assertStringContainsString("DateTimeField::make('createdAt')->hideOnForm()", $content);
        } finally {
            if ($originalUserContent !== null) {
                file_put_contents($generatedUserFile, $originalUserContent);
            } elseif (file_exists($generatedUserFile)) {
                unlink($generatedUserFile);
            }
        }
    }

    public function testGeneratesFiltersForProductResource(): void
    {
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);

        $commandTester = new CommandTester($application->find('make:admin:resource'));
        $commandTester->execute(
            ['entity-class' => 'Product'],
            ['interactive' => false],
        );

        $commandTester->assertCommandIsSuccessful();
        $this->assertFileExists($this->generatedFile);

        exec(sprintf('php -l %s 2>&1', escapeshellarg($this->generatedFile)), $output, $returnCode);
        $this->assertSame(0, $returnCode, sprintf('Generated file has syntax errors: %s', implode("\n", $output)));

        $content = file_get_contents($this->generatedFile);

        $this->assertStringContainsString("TextFilter::make('name')", $content);
        $this->assertStringContainsString("NumberRangeFilter::make('price')", $content);
        $this->assertStringContainsString("BooleanFilter::make('inStock')", $content);
        $this->assertStringContainsString("DateRangeFilter::make('createdAt')", $content);
        $this->assertStringNotContainsString("TextFilter::make('description')", $content);
        $this->assertStringContainsString('configureFilters()', $content);
    }

    public function testGeneratesTextareaForTextField(): void
    {
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);

        $commandTester = new CommandTester($application->find('make:admin:resource'));
        $commandTester->execute(
            ['entity-class' => 'Product'],
            ['interactive' => false],
        );

        $commandTester->assertCommandIsSuccessful();
        $this->assertFileExists($this->generatedFile);

        $content = file_get_contents($this->generatedFile);

        $this->assertStringContainsString("TextareaField::make('description')", $content);
        $this->assertStringNotContainsString("TextField::make('description')", $content);
    }

    public function testGeneratesEnumFieldForBackedEnum(): void
    {
        $projectDir = self::getContainer()->getParameter('kernel.project_dir');
        $generatedTagFile = $projectDir . '/src/Admin/ProductTagResource.php';
        $originalTagContent = null;

        if (file_exists($generatedTagFile)) {
            $originalTagContent = file_get_contents($generatedTagFile);
            unlink($generatedTagFile);
        }

        try {
            $application = new Application(self::$kernel);
            $application->setAutoExit(false);

            $commandTester = new CommandTester($application->find('make:admin:resource'));
            $commandTester->execute(
                ['entity-class' => 'ProductTag'],
                ['interactive' => false],
            );

            $commandTester->assertCommandIsSuccessful();
            $this->assertFileExists($generatedTagFile);

            exec(sprintf('php -l %s 2>&1', escapeshellarg($generatedTagFile)), $output, $returnCode);
            $this->assertSame(0, $returnCode, sprintf('Generated file has syntax errors: %s', implode("\n", $output)));

            $content = file_get_contents($generatedTagFile);

            $this->assertStringContainsString("EnumField::forEnum('status', ProductStatus::class)", $content);
            $this->assertStringContainsString("SelectFilter::make('status')->options(ProductStatus::class)", $content);
        } finally {
            if ($originalTagContent !== null) {
                file_put_contents($generatedTagFile, $originalTagContent);
            } elseif (file_exists($generatedTagFile)) {
                unlink($generatedTagFile);
            }
        }
    }

    public function testGeneratesRelationFieldForManyToOne(): void
    {
        $projectDir = self::getContainer()->getParameter('kernel.project_dir');
        $generatedTagFile = $projectDir . '/src/Admin/ProductTagResource.php';
        $originalTagContent = null;

        if (file_exists($generatedTagFile)) {
            $originalTagContent = file_get_contents($generatedTagFile);
            unlink($generatedTagFile);
        }

        try {
            $application = new Application(self::$kernel);
            $application->setAutoExit(false);

            $commandTester = new CommandTester($application->find('make:admin:resource'));
            $commandTester->execute(
                ['entity-class' => 'ProductTag'],
                ['interactive' => false],
            );

            $commandTester->assertCommandIsSuccessful();
            $this->assertFileExists($generatedTagFile);

            exec(sprintf('php -l %s 2>&1', escapeshellarg($generatedTagFile)), $output, $returnCode);
            $this->assertSame(0, $returnCode, sprintf('Generated file has syntax errors: %s', implode("\n", $output)));

            $content = file_get_contents($generatedTagFile);

            $this->assertStringContainsString("RelationField::forEntity('product', Product::class)", $content);
            $this->assertStringContainsString("EntityFilter::make('product')", $content);
        } finally {
            if ($originalTagContent !== null) {
                file_put_contents($generatedTagFile, $originalTagContent);
            } elseif (file_exists($generatedTagFile)) {
                unlink($generatedTagFile);
            }
        }
    }
}
