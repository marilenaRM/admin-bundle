<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Department;
use App\Entity\Employee;
use App\Entity\LeaveRequest;
use App\Entity\LeaveStatus;
use Sensiolabs\LumineAdminBundle\Attribute\AsDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationDashboard;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

#[AsDashboard(slug: 'hr', label: 'dashboard.hr.label', icon: 'heroicons:users')]
final class HrDashboard extends AbstractDashboard
{
    public function getTitle(): string
    {
        return 'Ressources Humaines';
    }

    public function getSubtitle(): string
    {
        return 'Gestion des collaborateurs, contrats et congés';
    }

    public function configureWidgets(): array
    {
        return [
            StatsCard::new('dashboard.widget.departments')
                ->withIcon('building-office')
                ->withValue(fn ($em) => $em->getRepository(Department::class)->count([])),
            StatsCard::new('dashboard.widget.employees')
                ->withIcon('users')
                ->withValue(fn ($em) => $em->getRepository(Employee::class)->count([])),
            StatsCard::new('dashboard.widget.leave_pending')
                ->withIcon('clock')
                ->withValue(fn ($em) => $em->getRepository(LeaveRequest::class)->count(['status' => LeaveStatus::Pending])),
            StatsCard::new('dashboard.widget.leave_approved')
                ->withIcon('check-circle')
                ->withValue(fn ($em) => $em->getRepository(LeaveRequest::class)->count(['status' => LeaveStatus::Approved])),
            PendingLeaveRequestsWidget::class,
            RecentHiresWidget::class,
        ];
    }

    public function configureNavigation(): array
    {
        return [
            NavigationGroup::make('nav.group.hr')
                ->setIcon('briefcase')
                ->collapsible()
                ->add(DepartmentResource::class)
                ->add(EmployeeResource::class)
                ->add(LeaveRequestResource::class),
            NavigationSeparator::make(),
            NavigationDashboard::make(AppDashboard::class, label: 'nav.link.ecommerce_dashboard'),
        ];
    }
}
