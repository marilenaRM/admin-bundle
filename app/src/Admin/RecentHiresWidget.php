<?php

declare(strict_types=1);

namespace App\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\AbstractTableWidget;
use Sensiolabs\LumineAdminBundle\Field\DateField;
use Sensiolabs\LumineAdminBundle\Field\TextField;

final class RecentHiresWidget extends AbstractTableWidget
{
    public function getLabel(): string
    {
        return 'dashboard.widget.recent_hires';
    }

    protected function configureResource(): string
    {
        return EmployeeResource::class;
    }

    protected function configureLimit(): int
    {
        return 5;
    }

    protected function configureQueryBuilder(QueryBuilder $qb, EntityManagerInterface $em): void
    {
        $qb->orderBy('e.hireDate', 'DESC');
    }

    public function configureColumns(): array
    {
        return [
            TextField::new('firstName')->setLabel('employee.field.first_name'),
            TextField::new('lastName')->setLabel('employee.field.last_name'),
            TextField::new('department.name')->setLabel('employee.field.department'),
            DateField::new('hireDate')->setLabel('employee.field.hire_date'),
        ];
    }
}
