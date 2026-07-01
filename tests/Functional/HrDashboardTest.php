<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Department;
use App\Entity\Employee;
use App\Entity\LeaveRequest;
use App\Entity\LeaveStatus;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-231: HrDashboard enriched widgets.
 */
final class HrDashboardTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    public static function setUpBeforeClass(): void
    {
        static::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $em->getConnection();
        $conn->executeStatement('DROP SCHEMA IF EXISTS public CASCADE');
        $conn->executeStatement('CREATE SCHEMA public');
        $conn->executeStatement('GRANT ALL ON SCHEMA public TO PUBLIC');
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
        static::ensureKernelShutdown();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE leave_request RESTART IDENTITY CASCADE');
        $conn->executeStatement('TRUNCATE TABLE employee RESTART IDENTITY CASCADE');
        $conn->executeStatement('TRUNCATE TABLE department RESTART IDENTITY CASCADE');
        $conn->executeStatement('TRUNCATE TABLE "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testHrDashboardReturnsSuccessful(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
    }

    public function testHrDashboardContainsRowLinkControllerWhenLeaveRequestsExist(): void
    {
        $user = $this->createAdminUser();
        $dept = $this->createDepartment();
        $employee = $this->createEmployee($dept);
        $this->createLeaveRequest($employee, LeaveStatus::Pending);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-row-link"]');
    }

    public function testHrDashboardContainsRowLinkControllerWhenEmployeesExist(): void
    {
        $user = $this->createAdminUser();
        $dept = $this->createDepartment();
        $this->createEmployee($dept);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-row-link"]');
    }

    public function testHrDashboardContainsPendingLeaveRequestsColumnLabels(): void
    {
        $user = $this->createAdminUser();
        $dept = $this->createDepartment();
        $employee = $this->createEmployee($dept);
        $this->createLeaveRequest($employee, LeaveStatus::Pending);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Pending leave requests', $content);
        self::assertStringContainsString('Start date', $content);
        self::assertStringContainsString('End date', $content);
    }

    public function testHrDashboardContainsRecentHiresColumnLabels(): void
    {
        $user = $this->createAdminUser();
        $dept = $this->createDepartment();
        $this->createEmployee($dept);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Recent hires', $content);
        self::assertStringContainsString('Hire date', $content);
    }

    public function testPendingLeaveRequestsWidgetOnlyShowsPendingEntries(): void
    {
        $user = $this->createAdminUser();
        $dept = $this->createDepartment();
        $employee = $this->createEmployee($dept);
        $this->createLeaveRequest($employee, LeaveStatus::Pending, new \DateTimeImmutable('2025-01-10'));
        $this->createLeaveRequest($employee, LeaveStatus::Approved, new \DateTimeImmutable('2025-01-05'));

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        // The approved request is NOT shown in the pending widget (only 1 row with lumine-row-link
        // since the approved one is absent from the pending widget).
        // At least 1 row link present (pending leave request).
        $this->assertSelectorCount(1, '[data-lumine-row-link-url-value*="/admin/leave-request/"]');
    }

    public function testHrDashboardFiltersEmployeesByDepartment(): void
    {
        $user = $this->createAdminUser();
        $engineering = $this->createDepartment('Engineering');
        $sales = $this->createDepartment('Sales');
        $this->createEmployee($engineering, 'Jane', 'Smith');
        $this->createEmployee($engineering, 'John', 'Doe');
        $this->createEmployee($sales, 'Alice', 'Martin');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/admin/dashboard/hr', ['df' => ['department' => (string) $engineering->getId()]]);

        $this->assertResponseIsSuccessful();
        // Widget order in configureWidgets(): departments(0), employees(1), leave_pending(2), leave_approved(3).
        self::assertSame('2', trim($crawler->filter('[data-lumine-stats-card-value]')->eq(1)->text()));
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin@hr-dashboard-test.com',
        array $roles = ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'],
    ): User {
        $user = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createDepartment(string $name = 'Engineering'): Department
    {
        $dept = new Department();
        $dept->setName($name)->setCode(strtoupper(substr($name, 0, 3)));
        $this->em->persist($dept);
        $this->em->flush();

        return $dept;
    }

    private function createEmployee(Department $department, string $firstName = 'Jane', string $lastName = 'Smith'): Employee
    {
        $employee = (new Employee())
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setEmail(sprintf('%s.%s@example.com', strtolower($firstName), strtolower($lastName)))
            ->setHireDate(new \DateTimeImmutable('2024-06-01'))
            ->setSalary('50000.00')
            ->setIsActive(true)
            ->setDepartment($department);
        $this->em->persist($employee);
        $this->em->flush();

        return $employee;
    }

    private function createLeaveRequest(
        Employee $employee,
        LeaveStatus $status = LeaveStatus::Pending,
        ?\DateTimeImmutable $startDate = null,
    ): LeaveRequest {
        $request = (new LeaveRequest())
            ->setEmployee($employee)
            ->setStartDate($startDate ?? new \DateTimeImmutable('2025-07-01'))
            ->setEndDate(new \DateTimeImmutable('2025-07-05'))
            ->setReason('Vacation')
            ->setStatus($status);
        $this->em->persist($request);
        $this->em->flush();

        return $request;
    }
}
