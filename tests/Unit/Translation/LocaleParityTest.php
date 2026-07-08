<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Translation;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Guards the `LumineAdminBundle` translation domain: every locale must expose
 * exactly the same key tree as the reference `en` file. This protects future
 * additions from silently drifting out of sync across locales.
 */
final class LocaleParityTest extends TestCase
{
    private const string REFERENCE_LOCALE = 'en';

    private const string DOMAIN = 'LumineAdminBundle';

    public static function localeProvider(): iterable
    {
        foreach (self::locales() as $locale) {
            if (self::REFERENCE_LOCALE === $locale) {
                continue;
            }

            yield $locale => [$locale];
        }
    }

    public function testAtLeastSixNonReferenceLocalesAreProvided(): void
    {
        $locales = array_values(array_diff(self::locales(), [self::REFERENCE_LOCALE]));

        self::assertGreaterThanOrEqual(
            6,
            \count($locales),
            \sprintf('Expected at least 6 locales besides "%s", found: %s', self::REFERENCE_LOCALE, implode(', ', $locales)),
        );
    }

    /**
     * @dataProvider localeProvider
     */
    public function testLocaleHasExactSameKeysAsReference(string $locale): void
    {
        $referenceKeys = self::flattenKeys(self::loadLocale(self::REFERENCE_LOCALE));
        $localeKeys = self::flattenKeys(self::loadLocale($locale));

        $missing = array_values(array_diff($referenceKeys, $localeKeys));
        $extra = array_values(array_diff($localeKeys, $referenceKeys));

        self::assertSame(
            [],
            $missing,
            \sprintf('Locale "%s" is missing keys present in "%s": %s', $locale, self::REFERENCE_LOCALE, implode(', ', $missing)),
        );
        self::assertSame(
            [],
            $extra,
            \sprintf('Locale "%s" has extra keys not present in "%s": %s', $locale, self::REFERENCE_LOCALE, implode(', ', $extra)),
        );
    }

    /**
     * @dataProvider localeProvider
     */
    public function testLocaleHasNoEmptyValues(string $locale): void
    {
        $values = self::loadLocale($locale);

        foreach (self::flattenKeys($values) as $key) {
            self::assertNotSame(
                '',
                trim((string) self::valueAt($values, $key)),
                \sprintf('Locale "%s" has an empty value for key "%s".', $locale, $key),
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function loadLocale(string $locale): array
    {
        $path = self::translationsDir().\sprintf('/%s.%s.yaml', self::DOMAIN, $locale);

        self::assertFileExists($path, \sprintf('Translation file not found for locale "%s": %s', $locale, $path));

        $parsed = Yaml::parseFile($path);

        self::assertIsArray($parsed, \sprintf('Translation file for locale "%s" did not parse to an array.', $locale));

        return $parsed;
    }

    /**
     * @return string[] locale codes, including the reference locale
     */
    private static function locales(): array
    {
        $files = glob(self::translationsDir().'/'.self::DOMAIN.'.*.yaml') ?: [];

        $locales = [];
        foreach ($files as $file) {
            if (1 === preg_match('/'.preg_quote(self::DOMAIN, '/').'\.([a-zA-Z_]+)\.yaml$/', basename($file), $matches)) {
                $locales[] = $matches[1];
            }
        }

        sort($locales);

        return $locales;
    }

    private static function translationsDir(): string
    {
        return \dirname(__DIR__, 3).'/translations';
    }

    /**
     * Flattens a possibly nested array into a sorted list of dot-separated key
     * paths. In practice, this bundle's translation files use flat keys with
     * literal dots in their name (e.g. `action.new`), so this is effectively
     * a no-op pass-through — kept recursive as a safety net in case real YAML
     * nesting is introduced later.
     *
     * @param array<string, mixed> $data
     *
     * @return string[]
     */
    private static function flattenKeys(array $data, string $prefix = ''): array
    {
        $keys = [];

        foreach ($data as $key => $value) {
            $path = '' === $prefix ? (string) $key : $prefix.'.'.$key;

            if (\is_array($value)) {
                $keys = [...$keys, ...self::flattenKeys($value, $path)];
            } else {
                $keys[] = $path;
            }
        }

        sort($keys);

        return $keys;
    }

    /**
     * Resolves a flattened key (as produced by {@see self::flattenKeys()}) back
     * to its value. Translation keys use literal dots in their name (e.g.
     * `action.new`) rather than real YAML nesting, so flattened paths map
     * 1:1 to top-level array keys — no path traversal needed.
     *
     * @param array<string, mixed> $data
     */
    private static function valueAt(array $data, string $flattenedKey): mixed
    {
        self::assertArrayHasKey($flattenedKey, $data);

        return $data[$flattenedKey];
    }
}
