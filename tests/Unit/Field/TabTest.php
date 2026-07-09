<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\Tab;
use Sensiolabs\LumineAdminBundle\Field\TextField;

final class TabTest extends TestCase
{
    public function testMakeStoresLabel(): void
    {
        $tab = Tab::make('Général');

        self::assertSame('Général', $tab->getLabel());
    }

    public function testDefaultFieldsIsEmpty(): void
    {
        $tab = Tab::make('X');

        self::assertSame([], $tab->getFields());
    }

    public function testFieldsAreStoredAndReturned(): void
    {
        $a = TextField::make('a');
        $b = TextField::make('b');
        $tab = Tab::make('X', [$a, $b]);

        self::assertSame([$a, $b], $tab->getFields());
    }
}
