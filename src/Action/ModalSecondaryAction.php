<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;

final class ModalSecondaryAction
{
    private \Closure $handler;

    private function __construct(
        private readonly string $name,
        private string $label = '',
    ) {
        $this->handler = static function (): void {};
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function action(callable $handler): static
    {
        $this->handler = $handler(...);

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function execute(object $record, array $data, DataProviderInterface $dataProvider): void
    {
        ($this->handler)($record, $data, $dataProvider);
    }
}
