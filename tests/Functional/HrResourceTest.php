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

final class HrResourceTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE department, employee, leave_request, "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    // --- Department ---

    public function testDepartmentListIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/department');
        $this->assertResponseIsSuccessful();
    }

    public function testDepartmentListRedirectsWhenUnauthenticated(): void
    {
        $this->client->request('GET', '/admin/department');
        $this->assertResponseRedirects();
    }

    public function testDepartmentCreateIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/department/new');
        $this->assertResponseIsSuccessful();
    }

    public function testDepartmentShowIsAccessible(): void
    {
        $dept = $this->createDepartment();
        $this->loginAdmin();
        $this->client->request('GET', '/admin/department/' . $dept->getId());
        $this->assertResponseIsSuccessful();
    }

    // --- Employee ---

    public function testEmployeeListIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/employee');
        $this->assertResponseIsSuccessful();
    }

    public function testEmployeeListRedirectsWhenUnauthenticated(): void
    {
        $this->client->request('GET', '/admin/employee');
        $this->assertResponseRedirects();
    }

    public function testEmployeeCreateIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/employee/new');
        $this->assertResponseIsSuccessful();
    }

    public function testEmployeeShowIsAccessible(): void
    {
        $dept = $this->createDepartment();
        $emp = $this->createEmployee($dept);
        $this->loginAdmin();
        $this->client->request('GET', '/admin/employee/' . $emp->getId());
        $this->assertResponseIsSuccessful();
    }

    public function testEmployeeListShowsName(): void
    {
        $dept = $this->createDepartment();
        $this->createEmployee($dept, 'Pierre', 'Martin', 'pierre.martin@test.com');
        $this->loginAdmin();
        $this->client->request('GET', '/admin/employee');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Martin');
    }

    // --- LeaveRequest ---

    public function testLeaveRequestListIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/leave-request');
        $this->assertResponseIsSuccessful();
    }

    public function testLeaveRequestListRedirectsWhenUnauthenticated(): void
    {
        $this->client->request('GET', '/admin/leave-request');
        $this->assertResponseRedirects();
    }

    public function testLeaveRequestCreateIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/leave-request/new');
        $this->assertResponseIsSuccessful();
    }

    public function testLeaveRequestShowIsAccessible(): void
    {
        $dept = $this->createDepartment();
        $emp = $this->createEmployee($dept);
        $lr = $this->createLeaveRequest($emp);
        $this->loginAdmin();
        $this->client->request('GET', '/admin/leave-request/' . $lr->getId());
        $this->assertResponseIsSuccessful();
    }

    // --- Form guard (submit buttons disabled on invalid form) ---

    public function testEmployeeNewFormHasFormGuardController(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/employee/new');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form[data-controller~="lumine-form-guard"]');
        $this->assertSelectorExists('button[type="submit"][data-lumine-form-guard-target="submit"]');
    }

    public function testEmployeeInvalidSubmitDisablesSubmitButtons(): void
    {
        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/employee/new');

        $form = $crawler->selectButton('Create')->form([
            'form[firstName]' => '',
            'form[lastName]'  => '',
            'form[email]'     => '',
        ]);
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorExists('button[type="submit"][disabled]');
    }

    public function testEmployeeValidSubmitDoesNotDisableButtons(): void
    {
        $dept = $this->createDepartment();
        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/employee/new');

        $form = $crawler->selectButton('Create')->form([
            'form[firstName]'          => 'Jean',
            'form[lastName]'           => 'Dupont',
            'form[email]'              => 'jean.unique-guard@test.com',
            'form[hireDate]'           => '2024-01-15',
            'form[salary]'             => '45000',
            'form[department]'         => (string) $dept->getId(),
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/employee');
    }

    // --- Helpers ---

    private function loginAdmin(): void
    {
        $this->client->loginUser($this->createAdminUser());
    }

    private function createAdminUser(): User
    {
        $user = (new User())
            ->setName('HR Admin')
            ->setEmail('hr-admin@test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN', 'ROLE_HR'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();
        return $user;
    }

    private function createDepartment(string $name = 'Engineering', string $code = 'ENG'): Department
    {
        $dept = (new Department())
            ->setName($name)
            ->setCode($code)
            ->setDescription('Test department');
        $this->em->persist($dept);
        $this->em->flush();
        return $dept;
    }

    private function createEmployee(Department $dept, string $firstName = 'Jean', string $lastName = 'Dupont', string $email = 'jean.dupont@test.com'): Employee
    {
        $emp = (new Employee())
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setEmail($email)
            ->setHireDate(new \DateTimeImmutable('2020-01-01'))
            ->setSalary('50000.00')
            ->setIsActive(true)
            ->setDepartment($dept);
        $this->em->persist($emp);
        $this->em->flush();
        return $emp;
    }

    private function createLeaveRequest(Employee $emp, LeaveStatus $status = LeaveStatus::Pending): LeaveRequest
    {
        $lr = (new LeaveRequest())
            ->setEmployee($emp)
            ->setStartDate(new \DateTimeImmutable('2026-03-01'))
            ->setEndDate(new \DateTimeImmutable('2026-03-05'))
            ->setReason('Test leave reason')
            ->setStatus($status);
        $this->em->persist($lr);
        $this->em->flush();
        return $lr;
    }
}
