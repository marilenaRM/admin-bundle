<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\UX\Icons\IconRendererInterface;

abstract class AbstractField implements FieldInterface, ToggleableFieldInterface, CopyableFieldInterface, GroupableFieldInterface, SecuredFieldInterface
{
    use CopyableFieldTrait;
    use GroupableFieldTrait;
    use ReactiveFieldTrait;
    use SecuredFieldTrait;

    private const array BADGE_COLORS = ['gray', 'green', 'red', 'yellow', 'blue', 'indigo', 'purple', 'pink'];
    protected ?string $label = null;
    protected bool $sortable = false;
    protected bool $searchable = false;
    private bool $toggleable = false;
    /** @var LayoutTag[] */
    private array $layoutTags = [];
    private ?\Closure $hideWhenCondition = null;
    private ?\Closure $readOnlyWhenCondition = null;
    private bool $badgeMode = false;
    /** @var array<string, string> */
    private array $badgeColorMap = [];
    private ?\Closure $badgeColorCallback = null;
    /** @var array<string, string> */
    private array $icons = [];
    private ?IconRendererInterface $iconRenderer = null;
    private ?string $help = null;
    private bool $fieldRequired = false;

    final public function __construct(protected readonly string $name) {}

    public static function make(string $name): static
    {
        return new static($name);
    }

    /**
     * @deprecated since LumineAdminBundle 1.x, use make() instead.
     */
    public static function new(string $name): static
    {
        trigger_error(sprintf('Calling %s::new() is deprecated, use %s::make() instead.', static::class, static::class), \E_USER_DEPRECATED);

        return static::make($name);
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;
        return $this;
    }

    public function setSortable(bool $sortable = true): static
    {
        $this->sortable = $sortable;
        return $this;
    }

    public function setSearchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;
        return $this;
    }

    public function toggleable(bool $toggleable = true): static
    {
        $this->toggleable = $toggleable;

        return $this;
    }

    public function isToggleable(): bool
    {
        return $this->toggleable;
    }

    public function hideOnIndex(): static
    {
        $this->layoutTags[] = LayoutTag::HIDE_ON_INDEX;
        return $this;
    }

    public function hideOnForm(): static
    {
        $this->layoutTags[] = LayoutTag::HIDE_ON_FORM;
        return $this;
    }

    public function onlyOnDetail(): static
    {
        $this->layoutTags[] = LayoutTag::ONLY_ON_DETAIL;
        return $this;
    }

    public function hideOnDetail(): static
    {
        $this->layoutTags[] = LayoutTag::HIDE_ON_DETAIL;
        return $this;
    }

    public function hideWhen(\Closure $condition): static
    {
        $this->hideWhenCondition = $condition;
        return $this;
    }

    public function readOnlyWhen(\Closure $condition): static
    {
        $this->readOnlyWhenCondition = $condition;
        return $this;
    }

    public function isHidden(Security $security): bool
    {
        return $this->hideWhenCondition !== null && ($this->hideWhenCondition)($security);
    }

    public function isReadOnly(Security $security): bool
    {
        return $this->readOnlyWhenCondition !== null && ($this->readOnlyWhenCondition)($security);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label ?? $this->generateLabel();
    }

    public function isSortable(): bool
    {
        return $this->sortable;
    }

    public function isSearchable(): bool
    {
        return $this->searchable;
    }

    public function isShownOnIndex(): bool
    {
        return !in_array(LayoutTag::HIDE_ON_INDEX, $this->layoutTags, true)
            && !in_array(LayoutTag::ONLY_ON_DETAIL, $this->layoutTags, true);
    }

    public function isShownOnForm(): bool
    {
        return !in_array(LayoutTag::HIDE_ON_FORM, $this->layoutTags, true)
            && !in_array(LayoutTag::ONLY_ON_DETAIL, $this->layoutTags, true);
    }

    public function isShownOnDetail(): bool
    {
        return !in_array(LayoutTag::HIDE_ON_DETAIL, $this->layoutTags, true);
    }

    public function withHelp(string $text): static
    {
        $this->help = $text;
        return $this;
    }

    public function getHelp(): ?string
    {
        return $this->help;
    }

    public function required(): static
    {
        $this->fieldRequired = true;
        return $this;
    }

    public function isRequired(): bool
    {
        return $this->fieldRequired;
    }

    public function getDefaultSortDirection(): string
    {
        return 'ASC';
    }

    public function getFormOptions(): array
    {
        $opts = ['label' => $this->getLabel(), 'required' => $this->fieldRequired];

        $reactiveAttr = $this->buildReactiveAttr();
        if ($reactiveAttr !== []) {
            $opts['attr'] = array_merge($opts['attr'] ?? [], $reactiveAttr);
        }

        if ($this->isComputed()) {
            $opts['disabled'] = true;
        }

        if ($this->help !== null) {
            $opts['help'] = $this->help;
        }

        return $opts;
    }

    public function badge(): static
    {
        $this->badgeMode = true;
        return $this;
    }

    /** @param array<string, string> $map */
    public function colors(array $map): static
    {
        if ($this->badgeColorCallback !== null) {
            throw new \LogicException('Cannot combine colors() with color() — use one or the other.');
        }
        $this->badgeColorMap = $map;
        $this->badgeMode = true;
        return $this;
    }

    public function color(\Closure $callback): static
    {
        if ($this->badgeColorMap !== []) {
            throw new \LogicException('Cannot combine color() with colors() — use one or the other.');
        }
        $this->badgeColorCallback = $callback;
        $this->badgeMode = true;
        return $this;
    }

    /** @param array<string, string> $map */
    public function icons(array $map): static
    {
        $this->icons = $map;
        $this->badgeMode = true;
        return $this;
    }

    public function withIconRenderer(IconRendererInterface $iconRenderer): static
    {
        $this->iconRenderer = $iconRenderer;
        return $this;
    }

    public function isBadge(): bool
    {
        return $this->badgeMode;
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        $escaped = htmlspecialchars((string) $value, ENT_QUOTES);

        if ($this->badgeMode) {
            return $this->wrapWithBadge($escaped, $value);
        }

        return $escaped;
    }

    protected function wrapWithBadge(string $escapedLabel, mixed $originalValue): string
    {
        $color = $this->resolveBadgeColor($originalValue);
        $icon = $this->resolveBadgeIcon($originalValue);
        $iconHtml = $icon !== null && $this->iconRenderer !== null
            ? $this->iconRenderer->renderIcon($icon, ['class' => 'inline-block h-4 w-4 mr-1 -mt-0.5'])
            : '';

        return sprintf('<span class="badge badge-%s">%s%s</span>', $color, $iconHtml, $escapedLabel);
    }

    private function resolveBadgeColor(mixed $value): string
    {
        if ($this->badgeColorCallback !== null) {
            $resolved = ($this->badgeColorCallback)($value);
        } else {
            $key = $value instanceof \BackedEnum ? $value->value
                : ($value instanceof \UnitEnum ? $value->name
                : (is_scalar($value) || $value instanceof \Stringable ? (string) $value : ''));
            $resolved = $this->badgeColorMap[$key] ?? 'gray';
        }

        return in_array($resolved, self::BADGE_COLORS, true) ? $resolved : 'gray';
    }

    private function resolveBadgeIcon(mixed $value): ?string
    {
        if ($this->icons === []) {
            return null;
        }

        $key = $value instanceof \BackedEnum ? $value->value
            : ($value instanceof \UnitEnum ? $value->name
            : (is_scalar($value) || $value instanceof \Stringable ? (string) $value : ''));

        return $this->icons[$key] ?? null;
    }

    private function generateLabel(): string
    {
        $words = preg_split('/(?<=[a-z])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', $this->name);
        return ucfirst(implode(' ', array_filter((array) $words)));
    }
}
