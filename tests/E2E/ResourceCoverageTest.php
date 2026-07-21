<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\E2E;

use PHPUnit\Framework\Attributes\DataProvider;

final class ResourceCoverageTest extends AdminE2ETestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function resourceSlugProvider(): iterable
    {
        yield 'product' => ['product'];
        yield 'order' => ['order'];
        yield 'category' => ['category'];
        yield 'tag' => ['tag'];
        yield 'article' => ['article'];
    }

    #[DataProvider('resourceSlugProvider')]
    public function testResourceListRenders(string $slug): void
    {
        $this->loginAs();

        $page = $this->visit('/admin/'.$slug);

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('/admin/'.$slug, $page->url());
        $this->assertSelectorExists('a[href="/admin/'.$slug.'/new"]');
    }
}
