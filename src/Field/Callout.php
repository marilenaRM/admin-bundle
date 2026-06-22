<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

final class Callout implements FieldOrSectionInterface
{
    private const VARIANTS = ['info', 'warning', 'danger', 'success'];

    private string $variant = 'info';
    private ?string $title = null;
    private bool $icon = true;

    private function __construct(private string $message) {}

    public static function make(string $message): self
    {
        return new self($message);
    }

    public function withVariant(string $variant): self
    {
        if (!in_array($variant, self::VARIANTS, strict: true)) {
            throw new \InvalidArgumentException(sprintf('Invalid Callout variant "%s". Accepted: %s.', $variant, implode(', ', self::VARIANTS)));
        }
        $this->variant = $variant;

        return $this;
    }

    public function withTitle(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function withIcon(bool $icon = true): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function getMessage(): string { return $this->message; }
    public function getVariant(): string { return $this->variant; }
    public function getTitle(): ?string { return $this->title; }
    public function showIcon(): bool { return $this->icon; }
}
