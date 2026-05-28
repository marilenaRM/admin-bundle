<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class RowActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = RowAction::make('send_email');

        $this->assertSame('send_email', $action->getName());
        $this->assertSame('', $action->getLabel());
        $this->assertSame('arrow-right', $action->getIcon());
        $this->assertNull($action->getRequiredRole());
    }

    public function testFluentSetters(): void
    {
        $action = RowAction::make('view')
            ->setLabel('View')
            ->setIcon('eye')
            ->requireRole('ROLE_ADMIN');

        $this->assertSame('View', $action->getLabel());
        $this->assertSame('eye', $action->getIcon());
        $this->assertSame('ROLE_ADMIN', $action->getRequiredRole());
    }

    public function testGenerateUrl(): void
    {
        $entity = new class { public int $id = 42; };

        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects($this->once())
            ->method('generate')
            ->with('app_user_show', ['id' => 42])
            ->willReturn('/admin/user/42');

        $action = RowAction::make('view')
            ->setRoute('app_user_show', fn(object $e) => ['id' => $e->id]);

        $this->assertSame('/admin/user/42', $action->generateUrl($entity, $generator));
    }

    public function testGenerateUrlWithoutRouteThrows(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/RowAction "view" has no route configured/');

        $action = RowAction::make('view')->setLabel('View');
        $action->generateUrl(new \stdClass(), $this->createMock(UrlGeneratorInterface::class));
    }
}
