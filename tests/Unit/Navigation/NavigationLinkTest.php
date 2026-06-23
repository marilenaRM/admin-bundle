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

    public function testRelativeUrlIsAccepted(): void
    {
        $link = NavigationLink::make('Reports', '/reports');

        self::assertSame('/reports', $link->getUrl());
    }

    public function testRelativeUrlWithPathIsAccepted(): void
    {
        $link = NavigationLink::make('Dashboard', '/admin/dashboard');

        self::assertSame('/admin/dashboard', $link->getUrl());
    }

    public function testAnchorUrlIsAccepted(): void
    {
        $link = NavigationLink::make('Section', '#section-title');

        self::assertSame('#section-title', $link->getUrl());
    }

    public function testEmptyStringIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        NavigationLink::make('Empty', '');
    }

    public function testRelativePathWithoutLeadingSlashIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        NavigationLink::make('Relative', 'reports/list');
    }
}
