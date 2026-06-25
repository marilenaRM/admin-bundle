<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\KeyValueType;
use Symfony\Component\Form\Test\TypeTestCase;

final class KeyValueTypeTest extends TypeTestCase
{
    public function testTransformArrayToJsonString(): void
    {
        $data = ['key' => 'value', 'count' => 42];
        $form = $this->factory->create(KeyValueType::class, $data);

        $viewData = $form->getViewData();
        self::assertIsString($viewData);
        $decoded = json_decode($viewData, true);
        self::assertSame($data, $decoded);
    }

    public function testTransformNullReturnsEmptyJsonObject(): void
    {
        $form = $this->factory->create(KeyValueType::class, null);

        self::assertSame('{}', $form->getViewData());
    }

    public function testTransformNonArrayReturnsEmptyJsonObject(): void
    {
        $form = $this->factory->create(KeyValueType::class, 'not-an-array');

        self::assertSame('{}', $form->getViewData());
    }

    public function testReverseTransformValidJson(): void
    {
        $form = $this->factory->create(KeyValueType::class);
        $form->submit('{"foo":"bar","baz":1}');

        self::assertTrue($form->isSynchronized());
        self::assertSame(['foo' => 'bar', 'baz' => 1], $form->getData());
    }

    public function testReverseTransformEmptyStringReturnsEmptyArray(): void
    {
        $form = $this->factory->create(KeyValueType::class);
        $form->submit('');

        self::assertTrue($form->isSynchronized());
        self::assertSame([], $form->getData());
    }

    public function testReverseTransformWhitespaceOnlyReturnsEmptyArray(): void
    {
        $form = $this->factory->create(KeyValueType::class);
        $form->submit('   ');

        self::assertTrue($form->isSynchronized());
        self::assertSame([], $form->getData());
    }

    public function testReverseTransformInvalidJsonIsNotSynchronized(): void
    {
        $form = $this->factory->create(KeyValueType::class);
        $form->submit('{invalid-json}');

        self::assertFalse($form->isSynchronized());
    }

    public function testReverseTransformEmptyJsonObjectReturnsEmptyArray(): void
    {
        $form = $this->factory->create(KeyValueType::class);
        $form->submit('{}');

        self::assertTrue($form->isSynchronized());
        self::assertSame([], $form->getData());
    }

    public function testReverseTransformNestedJsonArray(): void
    {
        $form = $this->factory->create(KeyValueType::class);
        $form->submit('{"items":["a","b"],"meta":{"total":2}}');

        self::assertTrue($form->isSynchronized());
        $data = $form->getData();
        self::assertSame(['a', 'b'], $data['items']);
        self::assertSame(['total' => 2], $data['meta']);
    }

    public function testReverseTransformUnicodeIsPreserved(): void
    {
        $form = $this->factory->create(KeyValueType::class);
        $form->submit('{"emoji":"🎉","accents":"éàü"}');

        self::assertTrue($form->isSynchronized());
        $data = $form->getData();
        self::assertSame('🎉', $data['emoji']);
        self::assertSame('éàü', $data['accents']);
    }
}
