<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

trait SecuredFieldTrait
{
    /** @var string|\Symfony\Component\ExpressionLanguage\Expression|null */
    private string|object|null $permission = null;

    /**
     * @param string|\Symfony\Component\ExpressionLanguage\Expression $permission
     */
    public function setPermission(string|object $permission): static
    {
        if (
            !is_string($permission)
            && !(
                class_exists(\Symfony\Component\ExpressionLanguage\Expression::class)
                && $permission instanceof \Symfony\Component\ExpressionLanguage\Expression
            )
        ) {
            throw new \InvalidArgumentException(sprintf(
                'Expected a string role or a Symfony\Component\ExpressionLanguage\Expression instance, got "%s".',
                get_debug_type($permission),
            ));
        }

        $this->permission = $permission;

        return $this;
    }

    /**
     * @return string|\Symfony\Component\ExpressionLanguage\Expression|null
     */
    public function getPermission(): string|object|null
    {
        return $this->permission;
    }
}
