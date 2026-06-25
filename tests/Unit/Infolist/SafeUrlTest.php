<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\SafeUrl;

final class SafeUrlTest extends TestCase
{
    public function testHttpUrlIsAccepted(): void
    {
        self::assertSame('http://example.com/path', SafeUrl::normalize('http://example.com/path'));
    }

    public function testHttpsUrlIsAccepted(): void
    {
        self::assertSame('https://cdn.example.com/img.png', SafeUrl::normalize('https://cdn.example.com/img.png'));
    }

    public function testRelativePathIsAccepted(): void
    {
        self::assertSame('/uploads/file.pdf', SafeUrl::normalize('/uploads/file.pdf'));
    }

    public function testRelativePathWithoutLeadingSlash(): void
    {
        self::assertSame('uploads/file.pdf', SafeUrl::normalize('uploads/file.pdf'));
    }

    public function testNullReturnsNull(): void
    {
        self::assertNull(SafeUrl::normalize(null));
    }

    public function testEmptyStringReturnsNull(): void
    {
        self::assertNull(SafeUrl::normalize(''));
    }

    public function testWhitespaceOnlyReturnsNull(): void
    {
        self::assertNull(SafeUrl::normalize('   '));
    }

    public function testJavascriptSchemeIsRejected(): void
    {
        self::assertNull(SafeUrl::normalize('javascript:alert(1)'));
    }

    public function testDataSchemeIsRejected(): void
    {
        self::assertNull(SafeUrl::normalize('data:text/html,<script>alert(1)</script>'));
    }

    public function testFtpSchemeIsRejected(): void
    {
        self::assertNull(SafeUrl::normalize('ftp://example.com/file'));
    }

    public function testDoubleSlashProtocolRelativeIsRejected(): void
    {
        self::assertNull(SafeUrl::normalize('//evil.com/path'));
    }

    public function testDoubleBackslashUncPathIsRejected(): void
    {
        self::assertNull(SafeUrl::normalize('\\\\evil.com\\share'));
    }

    public function testNullByteIsRejected(): void
    {
        self::assertNull(SafeUrl::normalize("http://example.com/\0path"));
    }

    public function testControlCharacterIsRejected(): void
    {
        self::assertNull(SafeUrl::normalize("http://example.com/\x01path"));
    }

    public function testArrayReturnsNull(): void
    {
        self::assertNull(SafeUrl::normalize(['https://example.com']));
    }

    public function testStringableObjectIsAccepted(): void
    {
        $url = new class implements \Stringable {
            public function __toString(): string
            {
                return 'https://example.com/img.png';
            }
        };

        self::assertSame('https://example.com/img.png', SafeUrl::normalize($url));
    }

    public function testLeadingAndTrailingWhitespaceIsTrimmed(): void
    {
        self::assertSame('https://example.com', SafeUrl::normalize('  https://example.com  '));
    }

    public function testJavascriptSchemeCaseInsensitive(): void
    {
        self::assertNull(SafeUrl::normalize('JAVASCRIPT:alert(1)'));
        self::assertNull(SafeUrl::normalize('JavaScript:alert(1)'));
    }
}
