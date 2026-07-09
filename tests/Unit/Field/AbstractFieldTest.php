<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\LayoutTag;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\UX\Icons\IconRendererInterface;

final class AbstractFieldTest extends TestCase
{
    public function testGetName(): void
    {
        $field = TextField::make('firstName');
        self::assertSame('firstName', $field->getName());
    }

    public function testGetLabelGeneratedFromCamelCase(): void
    {
        self::assertSame('First Name', TextField::make('firstName')->getLabel());
        self::assertSame('Email', TextField::make('email')->getLabel());
        self::assertSame('Created At', TextField::make('createdAt')->getLabel());
    }

    /**
     * @dataProvider generateLabelAcronymProvider
     */
    public function testGetLabelPreservesAcronyms(string $fieldName, string $expected): void
    {
        self::assertSame($expected, TextField::make($fieldName)->getLabel());
    }

    public static function generateLabelAcronymProvider(): array
    {
        return [
            'simple camelCase'         => ['apiKey', 'Api Key'],
            'trailing acronym'         => ['userID', 'User ID'],
            'trailing URL acronym'     => ['apiURL', 'Api URL'],
            'leading acronym + word'   => ['getHTTPSResponse', 'Get HTTPS Response'],
            'single acronym'           => ['ID', 'ID'],
            'all lowercase'            => ['name', 'Name'],
        ];
    }

    public function testSetLabelOverridesGenerated(): void
    {
        $field = TextField::make('firstName')->setLabel('Prénom');
        self::assertSame('Prénom', $field->getLabel());
    }

    public function testIsSortableDefaultsFalse(): void
    {
        self::assertFalse(TextField::make('name')->isSortable());
    }

    public function testSetSortable(): void
    {
        self::assertTrue(TextField::make('name')->setSortable()->isSortable());
        self::assertFalse(TextField::make('name')->setSortable(false)->isSortable());
    }

    public function testIsSearchableDefaultsFalse(): void
    {
        self::assertFalse(TextField::make('name')->isSearchable());
    }

    public function testSetSearchable(): void
    {
        self::assertTrue(TextField::make('name')->setSearchable()->isSearchable());
    }

    public function testToggleableDefaultsFalse(): void
    {
        self::assertFalse(TextField::make('name')->isToggleable());
    }

    public function testToggleableCanBeEnabledAndDisabled(): void
    {
        self::assertTrue(TextField::make('name')->toggleable()->isToggleable());
        self::assertFalse(TextField::make('name')->toggleable(false)->isToggleable());
    }

    public function testIsShownOnIndexByDefault(): void
    {
        $field = TextField::make('name');
        self::assertTrue($field->isShownOnIndex());
        self::assertTrue($field->isShownOnForm());
    }

    public function testHideOnIndexExcludesFromIndex(): void
    {
        $field = TextField::make('name')->hideOnIndex();
        self::assertFalse($field->isShownOnIndex());
        self::assertTrue($field->isShownOnForm());
    }

    public function testHideOnFormExcludesFromForm(): void
    {
        $field = TextField::make('name')->hideOnForm();
        self::assertTrue($field->isShownOnIndex());
        self::assertFalse($field->isShownOnForm());
    }

    public function testOnlyOnDetailExcludesFromBoth(): void
    {
        $field = TextField::make('name')->onlyOnDetail();
        self::assertFalse($field->isShownOnIndex());
        self::assertFalse($field->isShownOnForm());
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $expected): void
    {
        self::assertSame($expected, TextField::make('name')->renderValue($value));
    }

    public static function renderValueProvider(): array
    {
        return [
            'null'         => [null, '<span class="text-gray-400">—</span>'],
            'empty string' => ['', ''],
            'plain string' => ['hello', 'hello'],
            'xss escaped'  => ['<script>alert(1)</script>', '&lt;script&gt;alert(1)&lt;/script&gt;'],
            'integer cast' => [42, '42'],
        ];
    }

    public function testGetFormOptionsIncludesLabel(): void
    {
        $options = TextField::make('firstName')->setLabel('Prénom')->getFormOptions();
        self::assertSame('Prénom', $options['label']);
        self::assertFalse($options['required']);
    }

    public function testIsHiddenDefaultsFalse(): void
    {
        $security = $this->createMock(Security::class);
        self::assertFalse(TextField::make('name')->isHidden($security));
    }

    public function testHideWhenReturnsTrueWhenConditionIsTrue(): void
    {
        $security = $this->createMock(Security::class);
        $field = TextField::make('name')->hideWhen(fn (Security $s) => true);
        self::assertTrue($field->isHidden($security));
    }

    public function testHideWhenReturnsFalseWhenConditionIsFalse(): void
    {
        $security = $this->createMock(Security::class);
        $field = TextField::make('name')->hideWhen(fn (Security $s) => false);
        self::assertFalse($field->isHidden($security));
    }

    public function testHideWhenPassesSecurityToCondition(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects(self::once())->method('isGranted')->with('ROLE_ADMIN')->willReturn(false);

        $field = TextField::make('name')->hideWhen(fn (Security $s) => !$s->isGranted('ROLE_ADMIN'));
        self::assertTrue($field->isHidden($security));
    }

    public function testIsReadOnlyDefaultsFalse(): void
    {
        $security = $this->createMock(Security::class);
        self::assertFalse(TextField::make('name')->isReadOnly($security));
    }

    public function testReadOnlyWhenReturnsTrueWhenConditionIsTrue(): void
    {
        $security = $this->createMock(Security::class);
        $field = TextField::make('name')->readOnlyWhen(fn (Security $s) => true);
        self::assertTrue($field->isReadOnly($security));
    }

    public function testReadOnlyWhenReturnsFalseWhenConditionIsFalse(): void
    {
        $security = $this->createMock(Security::class);
        $field = TextField::make('name')->readOnlyWhen(fn (Security $s) => false);
        self::assertFalse($field->isReadOnly($security));
    }

    public function testBadgeDefaultsFalse(): void
    {
        self::assertFalse(TextField::make('name')->isBadge());
    }

    public function testBadgeEnabledByBadgeMethod(): void
    {
        self::assertTrue(TextField::make('name')->badge()->isBadge());
    }

    public function testBadgeReturnsSelf(): void
    {
        $field = TextField::make('name');
        self::assertSame($field, $field->badge());
    }

    public function testColorsReturnsSelf(): void
    {
        $field = TextField::make('name');
        self::assertSame($field, $field->colors(['active' => 'green']));
    }

    public function testColorReturnsSelf(): void
    {
        $field = TextField::make('name');
        self::assertSame($field, $field->color(fn ($v) => 'blue'));
    }

    public function testRenderValueWithBadgeDefaultColorGray(): void
    {
        $html = TextField::make('name')->badge()->renderValue('hello');
        self::assertSame('<span class="badge badge-gray">hello</span>', $html);
    }

    public function testRenderValueWithBadgeStaticColorMap(): void
    {
        $html = TextField::make('name')->badge()->colors(['active' => 'green'])->renderValue('active');
        self::assertSame('<span class="badge badge-green">active</span>', $html);
    }

    public function testRenderValueWithBadgeCallbackColor(): void
    {
        $html = TextField::make('name')->badge()->color(fn ($v) => 'red')->renderValue('error');
        self::assertSame('<span class="badge badge-red">error</span>', $html);
    }

    public function testBadgeColorFallsBackToGrayOnUnknownColor(): void
    {
        $html = TextField::make('name')->badge()->colors(['foo' => 'unknown-color'])->renderValue('foo');
        self::assertSame('<span class="badge badge-gray">foo</span>', $html);
    }

    public function testBadgeNullAlwaysReturnsDash(): void
    {
        $html = TextField::make('name')->badge()->colors(['active' => 'green'])->renderValue(null);
        self::assertSame('<span class="text-gray-400">—</span>', $html);
    }

    public function testBadgeEscapesXssInLabel(): void
    {
        $html = TextField::make('name')->badge()->renderValue('<script>alert(1)</script>');
        self::assertSame('<span class="badge badge-gray">&lt;script&gt;alert(1)&lt;/script&gt;</span>', $html);
    }

    public function testColorsAutoEnablesBadgeMode(): void
    {
        $field = TextField::make('name')->colors(['active' => 'green']);
        self::assertTrue($field->isBadge());
        self::assertSame('<span class="badge badge-green">active</span>', $field->renderValue('active'));
    }

    public function testColorAutoEnablesBadgeMode(): void
    {
        $field = TextField::make('name')->color(fn ($v) => 'blue');
        self::assertTrue($field->isBadge());
        self::assertStringContainsString('badge-blue', $field->renderValue('x'));
    }

    public function testColorsAfterColorThrowsLogicException(): void
    {
        $this->expectException(\LogicException::class);
        TextField::make('name')->color(fn ($v) => 'red')->colors(['a' => 'green']);
    }

    public function testColorAfterColorsThrowsLogicException(): void
    {
        $this->expectException(\LogicException::class);
        TextField::make('name')->colors(['a' => 'green'])->color(fn ($v) => 'red');
    }

    public function testIconsAutoEnablesBadgeMode(): void
    {
        $field = TextField::make('name')->icons(['active' => 'tabler:check']);
        self::assertTrue($field->isBadge());
    }

    public function testIconsReturnsSelf(): void
    {
        $field = TextField::make('name');
        self::assertSame($field, $field->icons(['active' => 'tabler:check']));
    }

    public function testRenderValueWithoutIconRendererIgnoresIconMapping(): void
    {
        $html = TextField::make('name')->badge()->icons(['active' => 'tabler:check'])->renderValue('active');
        self::assertSame('<span class="badge badge-gray">active</span>', $html);
    }

    public function testRenderValueWithIconRendererInjectsMatchingIcon(): void
    {
        $iconRenderer = $this->createMock(IconRendererInterface::class);
        $iconRenderer->expects(self::once())
            ->method('renderIcon')
            ->with('tabler:check', self::isType('array'))
            ->willReturn('<svg data-icon="tabler:check"></svg>');

        $html = TextField::make('name')
            ->badge()
            ->colors(['active' => 'green'])
            ->icons(['active' => 'tabler:check'])
            ->withIconRenderer($iconRenderer)
            ->renderValue('active');

        self::assertSame(
            '<span class="badge badge-green"><svg data-icon="tabler:check"></svg>active</span>',
            $html,
        );
    }

    public function testRenderValueWithIconRendererSkipsIconWhenValueNotMapped(): void
    {
        $iconRenderer = $this->createMock(IconRendererInterface::class);
        $iconRenderer->expects(self::never())->method('renderIcon');

        $html = TextField::make('name')
            ->badge()
            ->icons(['active' => 'tabler:check'])
            ->withIconRenderer($iconRenderer)
            ->renderValue('inactive');

        self::assertSame('<span class="badge badge-gray">inactive</span>', $html);
    }

    public function testWithIconRendererReturnsSelf(): void
    {
        $field = TextField::make('name');
        $iconRenderer = $this->createMock(IconRendererInterface::class);
        self::assertSame($field, $field->withIconRenderer($iconRenderer));
    }

    public function testGetHelpDefaultsNull(): void
    {
        self::assertNull(TextField::make('name')->getHelp());
    }

    public function testWithHelpSetsText(): void
    {
        self::assertSame('Some hint', TextField::make('name')->withHelp('Some hint')->getHelp());
    }

    public function testWithHelpReturnsSelf(): void
    {
        $field = TextField::make('name');
        self::assertSame($field, $field->withHelp('x'));
    }

    public function testWithHelpIncludedInFormOptions(): void
    {
        $opts = TextField::make('name')->withHelp('Hint text')->getFormOptions();
        self::assertSame('Hint text', $opts['help']);
    }

    public function testWithoutHelpFormOptionsHasNoHelpKey(): void
    {
        self::assertArrayNotHasKey('help', TextField::make('name')->getFormOptions());
    }

    public function testRequiredDefaultsFalse(): void
    {
        self::assertFalse(TextField::make('name')->isRequired());
        self::assertFalse(TextField::make('name')->getFormOptions()['required']);
    }

    public function testRequiredSetsTrue(): void
    {
        $field = TextField::make('name')->required();
        self::assertTrue($field->isRequired());
        self::assertTrue($field->getFormOptions()['required']);
    }

    public function testRequiredReturnsSelf(): void
    {
        $field = TextField::make('name');
        self::assertSame($field, $field->required());
    }

    public function testGetDefaultSortDirectionIsAscForTextField(): void
    {
        self::assertSame('ASC', TextField::make('name')->getDefaultSortDirection());
    }
}
