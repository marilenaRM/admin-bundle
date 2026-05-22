<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use Sensiolabs\LumineAdminBundle\Field\EmailField;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\EmailType;

final class EmailFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(EmailType::class, EmailField::new('email')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = EmailField::new('email')->setLabel('Adresse e-mail')->getFormOptions();

        self::assertSame('Adresse e-mail', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('', $options['empty_data']);
    }
}
