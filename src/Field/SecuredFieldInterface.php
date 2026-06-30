<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

/**
 * Interface for fields that support field-level permission control.
 *
 * Accepted values for $permission:
 *  - string: a Symfony role (e.g. 'ROLE_HR')
 *  - \Symfony\Component\ExpressionLanguage\Expression: an expression (requires symfony/expression-language)
 */
interface SecuredFieldInterface
{
    /**
     * Restricts field visibility to users who are granted the given role or expression.
     *
     * @param string|\Symfony\Component\ExpressionLanguage\Expression $permission
     */
    public function setPermission(string|object $permission): static;

    /**
     * Returns the permission required to view this field, or null if unrestricted.
     *
     * @return string|\Symfony\Component\ExpressionLanguage\Expression|null
     */
    public function getPermission(): string|object|null;
}
