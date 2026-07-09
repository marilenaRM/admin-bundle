<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\AvatarField;
use Sensiolabs\LumineAdminBundle\Field\FileField;
use Sensiolabs\LumineAdminBundle\Form\Type\ImageUploadType;

final class AvatarFieldTest extends TestCase
{
    private AvatarField $field;

    protected function setUp(): void
    {
        $this->field = AvatarField::make('photo');
    }

    public function testExtendsFileField(): void
    {
        self::assertInstanceOf(FileField::class, $this->field);
    }

    public function testGetFormType(): void
    {
        self::assertSame(ImageUploadType::class, $this->field->getFormType());
    }

    public function testGetFormOptionsDefaultsToImageMimeTypes(): void
    {
        $options = $this->field->getFormOptions();

        self::assertContains('image/jpeg', $options['allowed_mime_types']);
        self::assertContains('image/png', $options['allowed_mime_types']);
        self::assertContains('image/webp', $options['allowed_mime_types']);
    }

    public function testDefaultMimeTypesDoNotIncludeSvg(): void
    {
        $options = $this->field->getFormOptions();

        self::assertFalse(
            in_array('image/svg+xml', $options['allowed_mime_types'], true),
            'image/svg+xml must not be a default allowed MIME type.',
        );
    }

    public function testSetAllowedMimeTypesOverridesDefaults(): void
    {
        $options = AvatarField::make('photo')
            ->setAllowedMimeTypes(['image/svg+xml'])
            ->getFormOptions();

        self::assertSame(['image/svg+xml'], $options['allowed_mime_types']);
    }

    public function testRenderValueUsesDefaultUploadDir(): void
    {
        $html = $this->field->renderValue('avatar.png');

        self::assertStringContainsString('/uploads/images/avatar.png', $html);
    }

    public function testRenderValueUsesCustomUploadDir(): void
    {
        $field = AvatarField::make('photo')->setUploadDir('media/avatars');
        $html = $field->renderValue('avatar.png');

        self::assertStringContainsString('/media/avatars/avatar.png', $html);
    }

    public function testDefaultSizeIs40(): void
    {
        $html = $this->field->renderValue('avatar.png');

        self::assertStringContainsString('width="40"', $html);
        self::assertStringContainsString('height="40"', $html);
    }

    public function testWithSizeChangesImageDimensions(): void
    {
        $html = AvatarField::make('photo')->withSize(80)->renderValue('avatar.png');

        self::assertStringContainsString('width="80"', $html);
        self::assertStringContainsString('height="80"', $html);
    }

    public function testWithSizeReturnsSameInstance(): void
    {
        self::assertSame($this->field, $this->field->withSize(64));
    }

    public function testWithNameFieldReturnsSameInstance(): void
    {
        self::assertSame($this->field, $this->field->withNameField('name'));
    }

    public function testGetNameFieldDefaultsToNull(): void
    {
        self::assertNull($this->field->getNameField());
    }

    public function testGetNameFieldReturnsConfiguredField(): void
    {
        $this->field->withNameField('fullName');

        self::assertSame('fullName', $this->field->getNameField());
    }

    public function testRenderValueRendersRoundedImageWhenValuePresent(): void
    {
        $html = $this->field->renderValue('avatar.png');

        self::assertStringContainsString('<img ', $html);
        self::assertStringContainsString('rounded-full', $html);
        self::assertStringContainsString('/uploads/images/avatar.png', $html);
    }

    public function testRenderValueRendersInitialsPlaceholderWhenNull(): void
    {
        $html = $this->field->renderValue(null);

        self::assertStringContainsString('<span ', $html);
        self::assertStringContainsString('rounded-full', $html);
        self::assertStringContainsString('?', $html);
    }

    public function testRenderValueRendersInitialsPlaceholderWhenEmptyString(): void
    {
        $html = $this->field->renderValue('');

        self::assertStringContainsString('?', $html);
    }

    public function testRenderValueEscapesXss(): void
    {
        $html = $this->field->renderValue('"><script>alert(1)</script>.jpg');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderAvatarUsesImageWhenPresent(): void
    {
        $html = $this->field->renderAvatar('avatar.png', 'Alice Dupont');

        self::assertStringContainsString('<img ', $html);
        self::assertStringNotContainsString('AD', $html);
    }

    public function testRenderAvatarFallsBackToInitialsWhenNoImage(): void
    {
        $html = $this->field->renderAvatar(null, 'Alice Dupont');

        self::assertStringContainsString('<span ', $html);
        self::assertStringContainsString('AD', $html);
    }

    public function testRenderAvatarInitialsFromSingleWordName(): void
    {
        $html = $this->field->renderAvatar(null, 'Cher');

        self::assertStringContainsString('CH', $html);
    }

    public function testRenderAvatarInitialsFromMultiWordNameUsesFirstAndLast(): void
    {
        $html = $this->field->renderAvatar(null, 'Jean Pierre Dupont');

        self::assertStringContainsString('JD', $html);
    }

    public function testRenderAvatarInitialsFallbackWhenNameIsNull(): void
    {
        $html = $this->field->renderAvatar(null, null);

        self::assertStringContainsString('?', $html);
    }

    public function testRenderAvatarInitialsFallbackWhenNameIsBlank(): void
    {
        $html = $this->field->renderAvatar(null, '   ');

        self::assertStringContainsString('?', $html);
    }

    public function testRenderAvatarEscapesXssInName(): void
    {
        $html = $this->field->renderAvatar(null, '<script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $html);
    }

    public function testRenderAvatarInitialsRespectsCustomSize(): void
    {
        $html = AvatarField::make('photo')->withSize(96)->renderAvatar(null, 'Alice Dupont');

        self::assertStringContainsString('width:96px', $html);
        self::assertStringContainsString('height:96px', $html);
    }
}
