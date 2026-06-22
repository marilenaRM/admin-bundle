<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\LinkAction;
use Sensiolabs\LumineAdminBundle\Action\TooltipActionInterface;

final class LinkActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = LinkAction::make();
        $this->assertSame('link', $action->getName());
        $this->assertSame('', $action->getLabel());
        $this->assertSame('external-link', $action->getIcon());
        $this->assertSame('_blank', $action->getTarget());
        $this->assertNull($action->getTooltip());
    }

    public function testImplementsTooltipInterface(): void
    {
        $this->assertInstanceOf(TooltipActionInterface::class, LinkAction::make());
    }

    public function testWithUrlAcceptsHttps(): void
    {
        $action = LinkAction::make()->withUrl('https://example.com');
        $this->assertSame('https://example.com', $action->getUrl());
    }

    public function testWithUrlAcceptsHttp(): void
    {
        $action = LinkAction::make()->withUrl('http://example.com');
        $this->assertSame('http://example.com', $action->getUrl());
    }

    public function testWithUrlRejectsJavascriptScheme(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LinkAction::make()->withUrl('javascript:alert(1)');
    }

    public function testWithUrlRejectsDataScheme(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LinkAction::make()->withUrl('data:text/html,<h1>XSS</h1>');
    }

    public function testWithUrlRejectsFtpScheme(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LinkAction::make()->withUrl('ftp://files.example.com');
    }

    public function testWithUrlRejectsInvalidUrl(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LinkAction::make()->withUrl('not-a-url');
    }

    public function testWithTargetSelf(): void
    {
        $action = LinkAction::make()->withUrl('https://example.com')->withTarget('_self');
        $this->assertSame('_self', $action->getTarget());
    }

    public function testWithTargetRejectsInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LinkAction::make()->withTarget('evil');
    }

    public function testMakeWithCustomName(): void
    {
        $action = LinkAction::make('visit_website');
        $this->assertSame('visit_website', $action->getName());
    }

    public function testGetUrlThrowsWhenNotSet(): void
    {
        $this->expectException(\LogicException::class);
        LinkAction::make()->getUrl();
    }

    public function testFluentChaining(): void
    {
        $action = LinkAction::make()
            ->withUrl('https://example.com')
            ->withLabel('Visit website')
            ->withIcon('globe')
            ->withTarget('_blank')
            ->withTooltip('Open brand website in new tab');

        $this->assertSame('https://example.com', $action->getUrl());
        $this->assertSame('Visit website', $action->getLabel());
        $this->assertSame('globe', $action->getIcon());
        $this->assertSame('_blank', $action->getTarget());
        $this->assertSame('Open brand website in new tab', $action->getTooltip());
    }
}
