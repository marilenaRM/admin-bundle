<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\Step;
use Sensiolabs\LumineAdminBundle\Field\TextField;

final class StepTest extends TestCase
{
    public function testMakeStoresLabel(): void
    {
        $step = Step::make('Informations');

        self::assertSame('Informations', $step->getLabel());
    }

    public function testDefaultFieldsIsEmpty(): void
    {
        $step = Step::make('X');

        self::assertSame([], $step->getFields());
    }

    public function testFieldsAreStoredAndReturned(): void
    {
        $a = TextField::make('a');
        $b = TextField::make('b');
        $step = Step::make('X', [$a, $b]);

        self::assertSame([$a, $b], $step->getFields());
    }
}
