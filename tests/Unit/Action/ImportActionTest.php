<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionPlacement;
use Sensiolabs\LumineAdminBundle\Action\ColorableActionInterface;
use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Sensiolabs\LumineAdminBundle\Action\PlaceableActionInterface;

final class ImportActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = ImportAction::make();
        $this->assertSame('import', $action->getName());
        $this->assertSame('action.import', $action->getLabel());
        $this->assertSame('arrow-up-tray', $action->getIcon());
        $this->assertSame(ActionPlacement::List, $action->getPlacement());
        $this->assertSame('default', $action->getColor());
    }

    public function testWithLabel(): void
    {
        $action = ImportAction::make()->withLabel('My Import');
        $this->assertSame('My Import', $action->getLabel());
    }

    public function testWithIcon(): void
    {
        $action = ImportAction::make()->withIcon('upload');
        $this->assertSame('upload', $action->getIcon());
    }

    public function testWithPlacement(): void
    {
        $action = ImportAction::make()->withPlacement(ActionPlacement::Header);
        $this->assertSame(ActionPlacement::Header, $action->getPlacement());
    }

    public function testWithColor(): void
    {
        $action = ImportAction::make()->withColor('primary');
        $this->assertSame('primary', $action->getColor());
    }

    public function testWithColorInvalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ImportAction::make()->withColor('purple');
    }

    public function testDefaultsPreserved(): void
    {
        $action = ImportAction::make();
        $this->assertSame('action.import', $action->getLabel());
        $this->assertSame('arrow-up-tray', $action->getIcon());
        $this->assertSame(ActionPlacement::List, $action->getPlacement());
        $this->assertSame('default', $action->getColor());
    }

    public function testFluentChaining(): void
    {
        $action = ImportAction::make();
        $this->assertSame($action, $action->withLabel('X'));
        $this->assertSame($action, $action->withIcon('X'));
        $this->assertSame($action, $action->withPlacement(ActionPlacement::Header));
        $this->assertSame($action, $action->withColor('primary'));
    }

    public function testImplementsPlaceableInterface(): void
    {
        $this->assertInstanceOf(PlaceableActionInterface::class, ImportAction::make());
    }

    public function testImplementsColorableInterface(): void
    {
        $this->assertInstanceOf(ColorableActionInterface::class, ImportAction::make());
    }

    public function testDefaultSeparator(): void
    {
        $this->assertSame(',', ImportAction::make()->getSeparator());
    }

    public function testWithSeparator(): void
    {
        $action = ImportAction::make()->withSeparator(';');
        $this->assertSame(';', $action->getSeparator());
    }

    public function testDefaultColumnMapping(): void
    {
        $this->assertSame([], ImportAction::make()->getColumnMapping());
    }

    public function testWithColumnMapping(): void
    {
        $mapping = ['Nom' => 'name', 'Prix' => 'price'];
        $action = ImportAction::make()->withColumnMapping($mapping);
        $this->assertSame($mapping, $action->getColumnMapping());
    }

    public function testDefaultDryRun(): void
    {
        $this->assertFalse(ImportAction::make()->isDryRun());
    }

    public function testWithDryRunTrue(): void
    {
        $this->assertTrue(ImportAction::make()->withDryRun()->isDryRun());
        $this->assertTrue(ImportAction::make()->withDryRun(true)->isDryRun());
    }

    public function testWithDryRunFalse(): void
    {
        $this->assertFalse(ImportAction::make()->withDryRun(false)->isDryRun());
    }

    public function testFluentChainingNewMethods(): void
    {
        $action = ImportAction::make();
        $this->assertSame($action, $action->withSeparator(';'));
        $this->assertSame($action, $action->withColumnMapping(['A' => 'b']));
        $this->assertSame($action, $action->withDryRun());
    }
}
