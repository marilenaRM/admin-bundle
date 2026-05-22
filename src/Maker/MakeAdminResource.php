<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Maker;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Question\Question;

final class MakeAdminResource extends AbstractMaker
{
    private bool $includeDelete = true;
    private ?string $requiredRole = 'ROLE_ADMIN';
    private bool $cancelled = false;

    public function __construct(private readonly EntityManagerInterface $em) {}

    public static function getCommandName(): string
    {
        return 'make:admin:resource';
    }

    public static function getCommandDescription(): string
    {
        return 'Create an AdminResource class for a Doctrine entity';
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command->addArgument('entity-class', InputArgument::OPTIONAL, 'Short entity class name (e.g. User)');
        $inputConfig->setArgumentAsNonInteractive('entity-class');
    }

    public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
    {
        if (!$input->getArgument('entity-class')) {
            $entityNames = $this->getEntityShortNames();

            $question = new Question('Target entity');
            $question->setAutocompleterValues($entityNames);
            $question->setValidator(function (?string $value) use ($entityNames): string {
                if (!$value || !in_array($value, $entityNames, true)) {
                    throw new \RuntimeException(sprintf('Entity "%s" not found. Available: %s', $value, implode(', ', $entityNames)));
                }
                return $value;
            });

            $input->setArgument('entity-class', $io->askQuestion($question));
        }

        $this->includeDelete = $io->confirm('Include DELETE action?', true);

        $role = $io->ask('Required role (leave empty for none)', 'ROLE_ADMIN');
        $this->requiredRole = $role ?: null;

        $io->definitionList(
            ['Entity' => $input->getArgument('entity-class')],
            ['Delete action' => $this->includeDelete ? 'yes' : 'no'],
            ['Role' => $this->requiredRole ?? 'none'],
        );

        $this->cancelled = !$io->confirm('Generate?', true);
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        if ($this->cancelled) {
            $io->warning('Generation cancelled.');
            return;
        }

        $entityShortName = $input->getArgument('entity-class');

        $metadata = $this->findEntityMetadata($entityShortName);
        if ($metadata === null) {
            $io->error(sprintf('Entity "%s" not found in Doctrine metadata.', $entityShortName));
            return;
        }

        $entityClass = $metadata->getName();
        $resourceClassName = $entityShortName . 'Resource';
        $fields = $this->generateFieldLines($metadata);

        $classNameDetails = $generator->createClassNameDetails(
            $resourceClassName,
            'Admin\\',
        );

        $generator->generateClass(
            $classNameDetails->getFullName(),
            __DIR__ . '/../../templates/skeleton/AdminResource.tpl.php',
            [
                'entity_class' => $entityClass,
                'entity_short_name' => $entityShortName,
                'resource_label' => $entityShortName . 's',
                'fields_code' => implode("\n            ", $fields),
                'include_delete' => $this->includeDelete,
                'required_role' => $this->requiredRole,
            ],
        );

        $generator->writeChanges();

        $io->success(sprintf('%s created successfully!', $classNameDetails->getFullName()));
        $io->text([
            'Next step: enable autoconfiguration in services.yaml:',
            '',
            '    App\\Admin\\:',
            '        resource: \'../src/Admin/\'',
            '        autoconfigure: true',
        ]);
    }

    public function configureDependencies(DependencyBuilder $dependencies): void {}

    private function getEntityShortNames(): array
    {
        return array_map(
            fn(ClassMetadata $m) => $m->getReflectionClass()->getShortName(),
            $this->em->getMetadataFactory()->getAllMetadata(),
        );
    }

    private function findEntityMetadata(string $entityShortName): ?ClassMetadata
    {
        foreach ($this->em->getMetadataFactory()->getAllMetadata() as $metadata) {
            if ($metadata->getReflectionClass()->getShortName() === $entityShortName) {
                return $metadata;
            }
        }

        return null;
    }

    private function generateFieldLines(ClassMetadata $metadata): array
    {
        $fieldTypeMap = [
            'string' => 'TextField',
            'text' => 'TextField',
            'integer' => 'NumberField',
            'float' => 'NumberField',
            'decimal' => 'NumberField',
            'boolean' => 'BooleanField',
            'datetime' => 'DateTimeField',
            'datetime_immutable' => 'DateTimeField',
            'date' => 'DateTimeField',
        ];

        $lines = [];
        foreach ($metadata->getFieldNames() as $fieldName) {
            if ($metadata->isIdentifier($fieldName)) {
                continue;
            }

            $doctrineType = $metadata->getTypeOfField($fieldName);
            $fieldClass = $fieldTypeMap[$doctrineType] ?? 'TextField';

            $suffix = '';
            if ($fieldName === 'email') {
                $fieldClass = 'EmailField';
            }

            if (in_array($fieldName, ['createdAt', 'updatedAt', 'deletedAt'], true)) {
                $suffix = "->hideOnForm()";
            }

            $lines[] = sprintf("%s::new('%s')%s,", $fieldClass, $fieldName, $suffix);
        }

        return $lines;
    }
}
