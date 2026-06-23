<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\TagsType;
use Symfony\Component\Form\Test\TypeTestCase;

final class TagsTypeTest extends TypeTestCase
{
    public function testReverseTransformFiltersNullValues(): void
    {
        $form = $this->factory->create(TagsType::class);
        $form->submit(json_encode(['php', null, 'symfony']));

        self::assertTrue($form->isSynchronized());
        self::assertSame(['php', 'symfony'], $form->getData());
    }

    public function testReverseTransformFiltersIntegerValues(): void
    {
        $form = $this->factory->create(TagsType::class);
        $form->submit(json_encode(['php', 42, 'symfony']));

        self::assertTrue($form->isSynchronized());
        self::assertSame(['php', 'symfony'], $form->getData());
    }

    public function testReverseTransformTrimsSurroundingWhitespace(): void
    {
        $form = $this->factory->create(TagsType::class);
        $form->submit(json_encode(['  php  ', ' symfony ']));

        self::assertTrue($form->isSynchronized());
        self::assertSame(['php', 'symfony'], $form->getData());
    }

    public function testReverseTransformFiltersEmptyStringsAfterTrim(): void
    {
        $form = $this->factory->create(TagsType::class);
        $form->submit(json_encode(['php', '   ', 'symfony']));

        self::assertTrue($form->isSynchronized());
        self::assertSame(['php', 'symfony'], $form->getData());
    }

    public function testReverseTransformEmptyJsonReturnsEmptyArray(): void
    {
        $form = $this->factory->create(TagsType::class);
        $form->submit('[]');

        self::assertTrue($form->isSynchronized());
        self::assertSame([], $form->getData());
    }

    public function testReverseTransformEmptyStringReturnsEmptyArray(): void
    {
        $form = $this->factory->create(TagsType::class);
        $form->submit('');

        self::assertTrue($form->isSynchronized());
        self::assertSame([], $form->getData());
    }

    public function testReverseTransformFiltersSeparatorInTag(): void
    {
        $form = $this->factory->create(TagsType::class, null, ['separator' => ',']);
        $form->submit(json_encode(['php,symfony', 'twig']));

        self::assertTrue($form->isSynchronized());
        self::assertSame(['twig'], $form->getData());
    }
}
