<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\Infolist;
use Sensiolabs\LumineAdminBundle\Infolist\Section;
use Sensiolabs\LumineAdminBundle\Infolist\TextEntry;

final class InfolistTest extends TestCase
{
    public function testItKeepsItemsInDeclarationOrder(): void
    {
        $first = TextEntry::make('name');
        $second = Section::make('Details', [TextEntry::make('email')]);
        $infolist = Infolist::make([$first])->add($second);

        self::assertCount(2, $infolist);
        self::assertSame([$first, $second], iterator_to_array($infolist));
    }

    public function testSectionConfigurationIsValidated(): void
    {
        $section = Section::make('Details', [TextEntry::make('name')])
            ->description('Public information')
            ->columns(2);

        self::assertSame('Details', $section->getHeading());
        self::assertSame('Public information', $section->getDescription());
        self::assertSame(2, $section->getColumns());
        self::assertCount(1, $section->getEntries());

        $this->expectException(\InvalidArgumentException::class);
        $section->columns(5);
    }
}
