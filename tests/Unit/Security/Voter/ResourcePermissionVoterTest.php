<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Security\Voter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Sensiolabs\LumineAdminBundle\Security\Voter\ResourcePermissionVoter;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class ResourcePermissionVoterTest extends TestCase
{
    public function testAbstainsForUnsupportedAttributeOrSubject(): void
    {
        $accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $voter = new ResourcePermissionVoter($accessDecisionManager);
        $token = $this->createMock(TokenInterface::class);
        $resource = $this->createMock(AbstractResource::class);

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote($token, new \stdClass(), [AdminPermission::List->value]));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote($token, new AdminAuthorizationSubject($resource), ['UNRELATED_ATTRIBUTE']));
    }

    /**
     * @param non-empty-string $hook
     */
    #[DataProvider('resourcePermissionProvider')]
    public function testMapsResourcePermissionsToFallbackHooks(AdminPermission $permission, string $hook): void
    {
        $accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $accessDecisionManager->expects(self::never())->method('decide');

        $resource = $this->createMock(AbstractResource::class);
        $resource->expects(self::once())->method($hook)->willReturn(true);

        $voter = new ResourcePermissionVoter($accessDecisionManager);

        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote(
                $this->createMock(TokenInterface::class),
                new AdminAuthorizationSubject($resource),
                [$permission->value],
            ),
        );
    }

    /** @return iterable<string, array{AdminPermission, non-empty-string}> */
    public static function resourcePermissionProvider(): iterable
    {
        yield 'list' => [AdminPermission::List, 'canShow'];
        yield 'view' => [AdminPermission::View, 'canShow'];
        yield 'create' => [AdminPermission::Create, 'canCreate'];
        yield 'edit' => [AdminPermission::Edit, 'canEdit'];
        yield 'delete' => [AdminPermission::Delete, 'canDelete'];
        yield 'restore' => [AdminPermission::Restore, 'canDelete'];
        yield 'export' => [AdminPermission::Export, 'canShow'];
        yield 'import' => [AdminPermission::Import, 'canCreate'];
    }

    public function testDelegatesStringHookResultToAccessDecisionManager(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $accessDecisionManager->expects(self::once())
            ->method('decide')
            ->with($token, ['ROLE_EDITOR'])
            ->willReturn(false);

        $resource = $this->createMock(AbstractResource::class);
        $resource->method('canEdit')->willReturn('ROLE_EDITOR');

        $voter = new ResourcePermissionVoter($accessDecisionManager);

        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote($token, new AdminAuthorizationSubject($resource), [AdminPermission::Edit->value]),
        );
    }

    #[DataProvider('recordPermissionProvider')]
    public function testMapsRecordPermissionsToFallbackHooks(AdminPermission $permission, string $hook): void
    {
        $record = new \stdClass();
        $resource = $this->createMock(AbstractResource::class);
        $resource->method(match ($permission) {
            AdminPermission::View => 'canShow',
            AdminPermission::Edit => 'canEdit',
            AdminPermission::Delete, AdminPermission::Restore => 'canDelete',
            default => throw new \LogicException('Unsupported test permission.'),
        })->willReturn(true);
        $resource->expects(self::once())->method($hook)->with($record)->willReturn(false);

        $voter = new ResourcePermissionVoter($this->createMock(AccessDecisionManagerInterface::class));

        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote(
                $this->createMock(TokenInterface::class),
                new AdminAuthorizationSubject($resource, $record),
                [$permission->value],
            ),
        );
    }

    /** @return iterable<string, array{AdminPermission, non-empty-string}> */
    public static function recordPermissionProvider(): iterable
    {
        yield 'view' => [AdminPermission::View, 'canShowRecord'];
        yield 'edit' => [AdminPermission::Edit, 'canEditRecord'];
        yield 'delete' => [AdminPermission::Delete, 'canDeleteRecord'];
        yield 'restore' => [AdminPermission::Restore, 'canDeleteRecord'];
    }

    public function testNonRecordPermissionIgnoresRecordHooks(): void
    {
        $resource = $this->createMock(AbstractResource::class);
        $resource->method('canCreate')->willReturn(true);
        $resource->expects(self::never())->method('canEditRecord');
        $resource->expects(self::never())->method('canDeleteRecord');
        $resource->expects(self::never())->method('canShowRecord');

        $voter = new ResourcePermissionVoter($this->createMock(AccessDecisionManagerInterface::class));

        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote(
                $this->createMock(TokenInterface::class),
                new AdminAuthorizationSubject($resource, new \stdClass()),
                [AdminPermission::Create->value],
            ),
        );
    }
}
