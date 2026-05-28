<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;

final class NavigationLinkTest extends TestCase
{
    public function testMakeCreatesLinkWithLabelAndUrl(): void
    {
        $link = NavigationLink::make('Documentation', 'https://example.com');

        self::assertSame('Documentation', $link->getLabel());
        self::assertSame('https://example.com', $link->getUrl());
    }

    public function testHttpSchemeIsAccepted(): void
    {
        $link = NavigationLink::make('Site', 'http://example.com');

        self::assertSame('http://example.com', $link->getUrl());
    }

    public function testJavascriptSchemeIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        NavigationLink::make('XSS', 'javascript:alert(1)');
    }

    public function testInvalidSchemeIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        NavigationLink::make('FTP', 'ftp://example.com');
    }
}
