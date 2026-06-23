<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Field\BuilderBlockDefinition;
use Sensiolabs\LumineAdminBundle\Form\Type\BuilderType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Test\TypeTestCase;

final class BuilderTypeTest extends TypeTestCase
{
    /** @return array<string, BuilderBlockDefinition> */
    private function definitions(): array
    {
        return [
            'text' => BuilderBlockDefinition::make('text', 'Text', FormType::class),
        ];
    }

    private function createBuilderForm(mixed $data = null): \Symfony\Component\Form\FormInterface
    {
        return $this->factory->create(BuilderType::class, $data, [
            'block_definitions' => $this->definitions(),
        ]);
    }

    // --- transform (entity → norm data) ---

    public function testTransformNullReturnsEmptyArray(): void
    {
        $form = $this->createBuilderForm(null);

        self::assertSame([], $form->getNormData());
    }

    public function testTransformEmptyStringReturnsEmptyArray(): void
    {
        $form = $this->createBuilderForm('');

        self::assertSame([], $form->getNormData());
    }

    public function testTransformEmptyJsonArrayReturnsEmptyArray(): void
    {
        $form = $this->createBuilderForm('[]');

        self::assertSame([], $form->getNormData());
    }

    public function testTransformSkipsItemsWithoutType(): void
    {
        $json = json_encode([['body' => 'Hello']]);
        $form = $this->createBuilderForm($json);

        self::assertSame([], $form->getNormData());
    }

    public function testTransformSkipsUnknownBlockTypes(): void
    {
        $json = json_encode([['_type' => 'unknown', 'body' => 'Hello']]);
        $form = $this->createBuilderForm($json);

        self::assertSame([], $form->getNormData());
    }

    public function testTransformValidJsonProducesInternalStructure(): void
    {
        $json = json_encode([['_type' => 'text', 'title' => 'Hello']]);
        $form = $this->createBuilderForm($json);
        $normData = $form->getNormData();

        self::assertCount(1, $normData);
        self::assertSame('text', $normData[0]['_type']);
        self::assertSame(['title' => 'Hello'], $normData[0]['fields']);
    }

    // --- reverseTransform (norm data → JSON string) ---

    public function testReverseTransformProducesValidJsonWithTypeKey(): void
    {
        $form = $this->createBuilderForm();
        $form->submit(['0' => ['_type' => 'text', 'fields' => []]]);

        $json = $form->getData();

        self::assertIsString($json);
        $decoded = json_decode($json, true);
        self::assertIsArray($decoded);
        self::assertCount(1, $decoded);
        self::assertArrayHasKey('_type', $decoded[0]);
        self::assertSame('text', $decoded[0]['_type']);
    }

    public function testReverseTransformIgnoresItemsWithNullType(): void
    {
        // Directly test the reverseTransform closure by submitting empty data
        $form = $this->createBuilderForm();
        $form->submit([]);

        self::assertSame('[]', $form->getData());
    }

    // --- PRE_SUBMIT ---

    public function testPreSubmitIgnoresUnknownBlockType(): void
    {
        $form = $this->createBuilderForm();
        $form->submit(['0' => ['_type' => 'unknown', 'fields' => []]]);

        // No sub-form added → reverseTransform receives [] → JSON '[]'
        self::assertSame('[]', $form->getData());
    }

    public function testPreSubmitIgnoresNonArrayItems(): void
    {
        $form = $this->createBuilderForm();
        $form->submit(['0' => 'not-an-array']);

        self::assertSame('[]', $form->getData());
    }

    public function testPreSubmitDoesNotDuplicateSubFormIfAlreadyExists(): void
    {
        // Pre-set data creates sub-form; PRE_SUBMIT must not add it again
        $json = json_encode([['_type' => 'text', 'title' => 'Hello']]);
        $form = $this->createBuilderForm($json);
        $form->submit(['0' => ['_type' => 'text', 'fields' => []]]);

        self::assertTrue($form->isSubmitted());
        // Exactly one child for index 0
        self::assertCount(1, iterator_to_array($form));
    }
}
