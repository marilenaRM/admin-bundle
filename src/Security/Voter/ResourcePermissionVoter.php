<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Security\Voter;

use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ResourcePermissionVoter extends Voter
{
    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof AdminAuthorizationSubject
            && AdminPermission::tryFrom($attribute) !== null;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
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

        if (!$this->isGranted($resourcePermission, $token)) {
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

    private function isGranted(bool|string $permission, TokenInterface $token): bool
    {
        if (is_bool($permission)) {
            return $permission;
        }

        return $this->accessDecisionManager->decide($token, [$permission]);
    }
}
