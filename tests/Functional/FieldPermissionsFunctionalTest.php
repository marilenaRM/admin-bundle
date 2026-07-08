<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Department;
use App\Entity\Employee;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-259 field-level permissions (SecuredFieldInterface::setPermission()).
 *
 * EmployeeResource restricts the "salary" field to ROLE_HR (string role form) and the
 * "hireDate" field to an Expression ("is_granted('ROLE_HR') or is_granted('ROLE_ADMIN')").
 * UserResource restricts "password" to ROLE_SUPER_ADMIN.
 *
 * Permission checks are applied in FieldCollection::getDetailFields()/getFormFields()
 * (used by AdminController::show()/buildEntityForm()), so an unauthorized field is
 * absent from both the show page and the create/edit form — not just hidden with CSS.
 */
final class FieldPermissionsFunctionalTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE department, employee, "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    // --- Employee.salary (string role "ROLE_HR") — show page ---

    public function testSalaryFieldVisibleOnShowForHrUser(): void
    {
        $dept = $this->createDepartment();
        $employee = $this->createEmployee($dept);
        $this->loginAs($this->createHrUser());

        $crawler = $this->client->request('GET', '/admin/employee/' . $employee->getId());

        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $crawler->filterXPath('//dt[contains(., "Salary")]')->count());
    }

    public function testSalaryFieldAbsentOnShowForPlainAdmin(): void
    {
        $dept = $this->createDepartment();
        $employee = $this->createEmployee($dept);
        $this->loginAs($this->createPlainAdminUser());

        $crawler = $this->client->request('GET', '/admin/employee/' . $employee->getId());

        $this->assertResponseIsSuccessful();
        $this->assertCount(0, $crawler->filterXPath('//dt[contains(., "Salary")]'));
    }

    // --- Employee.salary (string role "ROLE_HR") — edit form ---

    public function testSalaryFieldVisibleOnEditForHrUser(): void
    {
        $dept = $this->createDepartment();
        $employee = $this->createEmployee($dept);
        $this->loginAs($this->createHrUser());

        $this->client->request('GET', '/admin/employee/' . $employee->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="form[salary]"]');
    }

    public function testSalaryFieldAbsentOnEditForPlainAdmin(): void
    {
        $dept = $this->createDepartment();
        $employee = $this->createEmployee($dept);
        $this->loginAs($this->createPlainAdminUser());

        $this->client->request('GET', '/admin/employee/' . $employee->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('input[name="form[salary]"]');
    }

    // --- Employee.hireDate (Expression role form) ---

    public function testHireDateFieldVisibleOnEditForHrUser(): void
    {
        $dept = $this->createDepartment();
        $employee = $this->createEmployee($dept);
        $this->loginAs($this->createHrUser());

        $this->client->request('GET', '/admin/employee/' . $employee->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="form[hireDate]"]');
    }

    public function testHireDateFieldVisibleOnEditForPlainAdmin(): void
    {
        // The Expression is "is_granted('ROLE_HR') or is_granted('ROLE_ADMIN')": since
        // every /admin visitor already holds ROLE_ADMIN (guard_role), this field stays
        // visible for a plain admin too — this asserts the Expression form actually
        // evaluates via the security context rather than always denying.
        $dept = $this->createDepartment();
        $employee = $this->createEmployee($dept);
        $this->loginAs($this->createPlainAdminUser());

        $this->client->request('GET', '/admin/employee/' . $employee->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="form[hireDate]"]');
    }

    // --- User.password (string role "ROLE_SUPER_ADMIN") — edit form ---
    // PasswordField hides on index and detail, so it is only ever rendered on
    // the create/edit form; the permission check is exercised there.

    public function testPasswordFieldVisibleOnEditForSuperAdmin(): void
    {
        $user = $this->createUser('target@test.com');
        $this->loginAs($this->createPlainAdminUser(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'], 'super-admin@test.com'));

        $this->client->request('GET', '/admin/user/' . $user->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name^="form[password]"]');
    }

    public function testPasswordFieldAbsentOnEditForPlainAdmin(): void
    {
        $user = $this->createUser('target2@test.com');
        $this->loginAs($this->createPlainAdminUser());

        $this->client->request('GET', '/admin/user/' . $user->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('input[name^="form[password]"]');
    }

    // --- Helpers ---

    private function loginAs(User $user): void
    {
        $this->client->loginUser($user);
    }

    private function createHrUser(): User
    {
        $user = (new User())
            ->setName('HR User')
            ->setEmail('hr-fieldperm@test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_HR'])
            ->setPassword('hr');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    /** @param list<string> $roles */
    private function createPlainAdminUser(array $roles = ['ROLE_ADMIN'], string $email = 'plain-admin-fieldperm@test.com'): User
    {
        $user = (new User())
            ->setName('Plain Admin')
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createUser(string $email): User
    {
        $user = (new User())
            ->setName('Target User')
            ->setEmail($email)
            ->setRoles(['ROLE_USER'])
            ->setPassword('password');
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

    private function createEmployee(Department $dept): Employee
    {
        $emp = (new Employee())
            ->setFirstName('Jean')
            ->setLastName('Dupont')
            ->setEmail('jean.dupont-fieldperm@test.com')
            ->setHireDate(new \DateTimeImmutable('2020-01-01'))
            ->setSalary('50000.00')
            ->setIsActive(true)
            ->setDepartment($dept);
        $this->em->persist($emp);
        $this->em->flush();

        return $emp;
    }
}
