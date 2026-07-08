<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\UrlField;
use Symfony\Component\Form\Extension\Core\Type\UrlType;

final class UrlFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(UrlType::class, UrlField::make('website')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = UrlField::make('website')->setLabel('Site web')->getFormOptions();

        self::assertSame('Site web', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('', $options['empty_data']);
    }

    public function testRenderValueReturnsPlaceholderForNull(): void
    {
        self::assertStringContainsString('—', UrlField::make('website')->renderValue(null));
    }

    public function testRenderValueReturnsPlaceholderForEmptyString(): void
    {
        self::assertStringContainsString('—', UrlField::make('website')->renderValue(''));
    }

    public function testRenderValueRendersClickableLink(): void
    {
        $html = UrlField::make('website')->renderValue('https://example.com');

        self::assertStringContainsString('href="https://example.com"', $html);
        self::assertStringContainsString('target="_blank"', $html);
        self::assertStringContainsString('rel="noopener noreferrer"', $html);
        self::assertStringContainsString('>https://example.com<', $html);
    }

    public function testRenderValueEscapesSpecialCharacters(): void
    {
        $html = UrlField::make('website')->renderValue('https://example.com/"><script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $html);
    }

    public function testRenderValueTruncatesLongUrls(): void
    {
        $longUrl = 'https://example.com/' . str_repeat('a', 60);
        $html = UrlField::make('website')->renderValue($longUrl);

        self::assertStringContainsString('href="' . $longUrl . '"', $html);
        self::assertStringContainsString('…', $html);
        self::assertStringNotContainsString('>' . $longUrl . '<', $html);
    }

    public function testRenderValueDoesNotTruncateShortUrls(): void
    {
        $html = UrlField::make('website')->renderValue('https://example.com');

        self::assertStringNotContainsString('…', $html);
    }

    #[DataProvider('truncateLengthProvider')]
    public function testWithTruncateLengthOverridesDefault(int $length, string $expectedDisplay): void
    {
        $url = 'https://example.com/abcdefghij';
        $html = UrlField::make('website')->withTruncateLength($length)->renderValue($url);

        self::assertStringContainsString('>' . $expectedDisplay . '<', $html);
    }

    public static function truncateLengthProvider(): array
    {
        return [
            'truncate to 10' => [10, 'https://ex…'],
            'no truncation needed' => [100, 'https://example.com/abcdefghij'],
        ];
    }

    public function testWithTruncateLengthReturnsSameInstance(): void
    {
        $field = UrlField::make('website');

        self::assertSame($field, $field->withTruncateLength(10));
    }
}
