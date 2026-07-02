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

final class EmployeeSectionTest extends WebTestCase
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

    public function testEditFormRendersSectionGroupLabels(): void
    {
        $employee = $this->createEmployee();
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/employee/' . $employee->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        // The section title is a translation key resolved via |trans, not rendered raw.
        $editForm = 'form[data-controller~="lumine-form-guard"]';
        $this->assertSelectorTextContains($editForm, 'Contact details');
        $this->assertSelectorTextContains($editForm, 'Employment');
        $this->assertSelectorTextContains($editForm, 'Identity and email address used to reach the employee.');
        $this->assertStringNotContainsString('employee.section.contact', (string) $this->client->getResponse()->getContent());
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

    private function createEmployee(): Employee
    {
        $dept = (new Department())
            ->setName('Engineering')
            ->setCode('ENG')
            ->setDescription('Test department');
        $this->em->persist($dept);

        $employee = (new Employee())
            ->setFirstName('Jean')
            ->setLastName('Dupont')
            ->setEmail('jean.dupont@test.com')
            ->setHireDate(new \DateTimeImmutable('2020-01-01'))
            ->setSalary('45000.00')
            ->setDepartment($dept);
        $this->em->persist($employee);
        $this->em->flush();

        return $employee;
    }
}
