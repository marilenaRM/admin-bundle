<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Admin\EmployeeResource;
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

        // More employees than getPerPage() so that the PHP-side "page" aggregation
        // (current page entities) and the SQL-side "total" aggregation (SUM() over
        // the whole result set) operate on different datasets and can diverge.
        $perPage = (new EmployeeResource())->getPerPage();
        $employeeCount = $perPage + 3;

        $salaries = [];
        for ($i = 0; $i < $employeeCount; ++$i) {
            $salary = sprintf('%d.00', 1000 * ($i + 1));
            $salaries[] = $salary;
            $this->createEmployee($dept, 'Jean' . $i, 'Dupont' . $i, sprintf('jean.dupont%d@test.com', $i), $salary);
        }

        // Default listing order is id DESC, so the first page holds the last
        // $perPage created employees; the remaining ones are only reflected in "total".
        $pageSalaries = array_slice($salaries, -$perPage);

        $expectedTotal = number_format(array_sum(array_map('floatval', $salaries)), 2, '.', ',');
        $expectedPage = number_format(array_sum(array_map('floatval', $pageSalaries)), 2, '.', ',');

        self::assertNotSame($expectedPage, $expectedTotal, 'Test setup must make page and total sums diverge.');

        $this->loginAdmin();
        $this->client->request('GET', '/admin/employee');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-table-summary="page"] [data-lumine-table-summary-value="salary"]');
        $this->assertSelectorExists('[data-lumine-table-summary="total"] [data-lumine-table-summary-value="salary"]');
        $this->assertSelectorTextContains('[data-lumine-table-summary="page"] [data-lumine-table-summary-value="salary"]', $expectedPage);
        $this->assertSelectorTextContains('[data-lumine-table-summary="total"] [data-lumine-table-summary-value="salary"]', $expectedTotal);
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
