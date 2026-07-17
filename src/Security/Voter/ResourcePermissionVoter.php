<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Security\Voter;

use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ResourcePermissionVoter extends Voter
{
    /** @var object|null ExpressionLanguage instance, created lazily */
    private object|null $expressionLanguage = null;

    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof AdminAuthorizationSubject
            && AdminPermission::tryFrom($attribute) !== null;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!$subject instanceof AdminAuthorizationSubject) {
            return false;
        }

        $permission = AdminPermission::from($attribute);
        $resource = $subject->resource;
        $record = $subject->record;

        $resourcePermission = match ($permission) {
            AdminPermission::List, AdminPermission::View, AdminPermission::Export => $resource->canShow(),
            AdminPermission::Create, AdminPermission::Import => $resource->canCreate(),
            AdminPermission::Edit, AdminPermission::Replicate => $resource->canEdit(),
            AdminPermission::Delete, AdminPermission::Restore => $resource->canDelete(),
            AdminPermission::ForceDelete => $resource->canForceDelete(),
        };

        if (!$this->isGranted($resourcePermission, $token, $subject)) {
            return false;
        }

        if ($record === null) {
            return true;
        }

        return match ($permission) {
            AdminPermission::View => $resource->canShowRecord($record),
            AdminPermission::Edit, AdminPermission::Replicate => $resource->canEditRecord($record),
            AdminPermission::Delete, AdminPermission::Restore => $resource->canDeleteRecord($record),
            AdminPermission::ForceDelete => $resource->canForceDeleteRecord($record),
            default => true,
        };
    }

    /**
     * @param bool|string|object $permission bool|string|\Symfony\Component\ExpressionLanguage\Expression
     */
    private function isGranted(bool|string|object $permission, TokenInterface $token, AdminAuthorizationSubject $subject): bool
    {
        if (is_bool($permission)) {
            return $permission;
        }

        if (is_string($permission)) {
            return $this->accessDecisionManager->decide($token, [$permission]);
        }

        // Expression object — evaluate via ExpressionLanguage
        return $this->evaluateExpression($permission, $token, $subject);
    }

    private function evaluateExpression(object $expression, TokenInterface $token, AdminAuthorizationSubject $subject): bool
    {
        if (!class_exists(\Symfony\Component\ExpressionLanguage\ExpressionLanguage::class)) {
            throw new \LogicException(
                'Using a Symfony Expression as a permission requires the "symfony/expression-language" package. '
                . 'Install it with: composer require symfony/expression-language'
            );
        }

        if ($this->expressionLanguage === null) {
            $adm = $this->accessDecisionManager;
            $this->expressionLanguage = new \Symfony\Component\ExpressionLanguage\ExpressionLanguage();
            $this->expressionLanguage->register(
                'is_granted',
                static fn (): never => throw new \BadMethodCallException('is_granted() is not supported in compiled expressions.'),
                static function (array $variables, mixed ...$roles) use ($adm): bool {
                    $roles = array_map(static fn (mixed $r): string => (string) $r, $roles);
                    return $adm->decide($variables['token'], $roles);
                },
            );
        }

        $user = $token->getUser();

        return (bool) $this->expressionLanguage->evaluate($expression, [
            'user' => $user,
            'subject' => $subject->record,
            'object' => $subject,
            'token' => $token,
        ]);
    }
}
