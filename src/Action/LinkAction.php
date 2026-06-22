<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class LinkAction extends AbstractAction implements ExternalUrlActionInterface
{
    private string $name = 'link';
    private string $label = '';
    private string $icon = 'external-link';
    private string $url = '';
    private string $target = '_blank';

    public static function make(string $name = 'link'): static
    {
        $action = new static();
        $action->name = $name;

        return $action;
    }

    public function withLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function withIcon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function withUrl(string $url): static
    {
        if (false === filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a valid URL.', $url));
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (!in_array($scheme, ['http', 'https'], strict: true)) {
            throw new \InvalidArgumentException(sprintf('URL scheme "%s" is not allowed. Only "http" and "https" are accepted.', $scheme));
        }

        $this->url = $url;

        return $this;
    }

    public function withTarget(string $target): static
    {
        if (!in_array($target, ['_blank', '_self', '_parent', '_top'], strict: true)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a valid link target. Allowed values: _blank, _self, _parent, _top.', $target));
        }

        $this->target = $target;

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

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function getUrl(): string
    {
        if ('' === $this->url) {
            throw new \LogicException('LinkAction requires a URL. Call ->withUrl() before rendering.');
        }

        return $this->url;
    }

    public function getTarget(): string
    {
        return $this->target;
    }
}
