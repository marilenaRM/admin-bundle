<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ExportAction extends AbstractAction implements LabelableActionInterface
{
    /** @var list<'csv'|'xlsx'> */
    private array $formats = ['csv'];
    private ?string $labelOverride = null;
    private ?string $iconOverride = null;

    /** @param list<'csv'|'xlsx'> $formats */
    public function withFormats(array $formats): static
    {
        $this->formats = $formats;
        return $this;
    }

    /** @return list<'csv'|'xlsx'> */
    public function getFormats(): array
    {
        return $this->formats;
    }

    public function hasFormat(string $format): bool
    {
        return in_array($format, $this->formats, true);
    }

    public function withLabel(string $label): static
    {
        $this->labelOverride = $label;
        return $this;
    }

    public function withIcon(string $icon): static
    {
        $this->iconOverride = $icon;
        return $this;
    }

    public function getName(): string { return 'export'; }
    public function getLabel(): string { return $this->labelOverride ?? 'action.export'; }
    public function getIcon(): string { return $this->iconOverride ?? 'arrow-down-tray'; }
}
