<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ExportAction extends AbstractAction
{
    /** @var list<'csv'|'xlsx'> */
    private array $formats = ['csv'];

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

    public function getName(): string { return 'export'; }
    public function getLabel(): string { return 'action.export'; }
    public function getIcon(): string { return 'arrow-down-tray'; }
}
