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

final class EmployeeTableSummaryTest extends WebTestCase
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

    public function testEmployeeListShowsSalarySummaryForPageAndTotal(): void
    {
        $dept = $this->createDepartment();

        $salaries = ['50000.00', '30000.00', '20000.00'];
        foreach ($salaries as $index => $salary) {
            $this->createEmployee($dept, 'Jean' . $index, 'Dupont' . $index, sprintf('jean.dupont%d@test.com', $index), $salary);
        }

        $expectedSum = number_format(array_sum(array_map('floatval', $salaries)), 2, '.', ',');

        $this->loginAdmin();
        $this->client->request('GET', '/admin/employee');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-table-summary="page"] [data-lumine-table-summary-value="salary"]');
        $this->assertSelectorExists('[data-lumine-table-summary="total"] [data-lumine-table-summary-value="salary"]');
        $this->assertSelectorTextContains('[data-lumine-table-summary="page"] [data-lumine-table-summary-value="salary"]', $expectedSum);
        $this->assertSelectorTextContains('[data-lumine-table-summary="total"] [data-lumine-table-summary-value="salary"]', $expectedSum);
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
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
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

    private function createEmployee(
        Department $dept,
        string $firstName,
        string $lastName,
        string $email,
        string $salary,
    ): Employee {
        $emp = (new Employee())
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setEmail($email)
            ->setHireDate(new \DateTimeImmutable('2020-01-01'))
            ->setSalary($salary)
            ->setIsActive(true)
            ->setDepartment($dept);
        $this->em->persist($emp);
        $this->em->flush();

        return $emp;
    }
}
