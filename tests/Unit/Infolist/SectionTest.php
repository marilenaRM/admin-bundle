<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\Section;
use Sensiolabs\LumineAdminBundle\Infolist\TextEntry;

final class SectionTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $section = Section::make('Details');

        self::assertInstanceOf(Section::class, $section);
        self::assertSame('Details', $section->getHeading());
    }

    public function testMakeWithEntries(): void
    {
        $entry = TextEntry::make('name');
        $section = Section::make('Details', [$entry]);

        self::assertSame([$entry], $section->getEntries());
    }

    public function testDefaultDescriptionIsNull(): void
    {
        self::assertNull(Section::make('Details')->getDescription());
    }

    public function testDescriptionFluentSetter(): void
    {
        $section = Section::make('Details')->description('Some description');

        self::assertSame('Some description', $section->getDescription());
    }

    public function testDescriptionCanBeSetToNull(): void
    {
        $section = Section::make('Details')->description('desc')->description(null);

        self::assertNull($section->getDescription());
    }

    public function testDefaultColumnsIsOne(): void
    {
        self::assertSame(1, Section::make('Details')->getColumns());
    }

    public function testColumnsFluentSetter(): void
    {
        $section = Section::make('Details')->columns(3);

        self::assertSame(3, $section->getColumns());
    }

    public function testColumnsRejectsZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('An infolist section must have between 1 and 4 columns.');
        Section::make('Details')->columns(0);
    }

    public function testColumnsRejectsValueAboveMax(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Section::make('Details')->columns(5);
    }

    public function testEntriesFluentSetter(): void
    {
        $col1 = TextEntry::make('name');
        $col2 = TextEntry::make('email');
        $section = Section::make('Details')->entries([$col1, $col2]);

        self::assertSame([$col1, $col2], $section->getEntries());
    }

    public function testEntriesAreReIndexed(): void
    {
        $entry = TextEntry::make('name');
        $section = Section::make('Details')->entries([5 => $entry]);

        self::assertArrayHasKey(0, $section->getEntries());
    }

    public function testEmptyHeadingIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('An infolist section heading must not be empty.');
        Section::make('  ');
    }

    public function testDefaultEntriesIsEmpty(): void
    {
        self::assertSame([], Section::make('Details')->getEntries());
    }

    public function testAllBoundaryColumnValues(): void
    {
        self::assertSame(1, Section::make('Details')->columns(1)->getColumns());
        self::assertSame(4, Section::make('Details')->columns(4)->getColumns());
    }
}
