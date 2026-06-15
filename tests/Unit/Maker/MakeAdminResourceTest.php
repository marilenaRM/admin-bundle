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

        $this->assertStringContainsString("TextField::new('name')", $content);
        $this->assertStringContainsString("NumberField::new('price')", $content);
        $this->assertStringContainsString("TextField::new('description')", $content);
        $this->assertStringContainsString("BooleanField::new('inStock')", $content);
        $this->assertStringContainsString("DateTimeField::new('createdAt')->hideOnForm()", $content);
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
}
