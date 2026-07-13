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

        $usedFieldClasses = [];
        $extraEntityImports = [];
        $fieldLines = $this->generateFieldLines($metadata, $usedFieldClasses, $extraEntityImports);

        $usedFilterClasses = [];
        $filterLines = $this->generateFilterLines($metadata, $usedFilterClasses, $extraEntityImports);

        $fieldNamespace = 'Sensiolabs\\LumineAdminBundle\\Field\\';
        $filterNamespace = 'Sensiolabs\\LumineAdminBundle\\Filter\\';

        $fieldImports = array_values(array_map(
            static fn(string $short) => $fieldNamespace . $short,
            array_unique(array_merge(['FieldCollection'], $usedFieldClasses)),
        ));
        sort($fieldImports);

        $filterImports = [];
        if ($filterLines !== []) {
            $filterImports = array_values(array_map(
                static fn(string $short) => $filterNamespace . $short,
                array_unique(array_merge(['FilterCollection'], $usedFilterClasses)),
            ));
            sort($filterImports);
        }

        $extraEntityImports = array_values(array_unique($extraEntityImports));
        sort($extraEntityImports);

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
                'fields_code' => implode("\n            ", $fieldLines),
                'include_delete' => $this->includeDelete,
                'required_role' => $this->requiredRole,
                'filters_code' => $filterLines !== [] ? implode("\n            ", $filterLines) : '',
                'has_filters' => $filterLines !== [],
                'field_imports' => $fieldImports,
                'filter_imports' => $filterImports,
                'extra_entity_imports' => $extraEntityImports,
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

    /**
     * @param string[] $usedFieldClasses    Populated with short field class names actually used.
     * @param string[] $extraEntityImports  Populated with FQCNs of related entities and backed enums.
     *
     * @return string[]
     */
    private function generateFieldLines(ClassMetadata $metadata, array &$usedFieldClasses, array &$extraEntityImports): array
    {
        $lines = [];

        foreach ($metadata->getFieldNames() as $fieldName) {
            if ($metadata->isIdentifier($fieldName)) {
                continue;
            }

            $doctrineType = $metadata->getTypeOfField($fieldName);

            // Backed enum detection: applies to string/integer Doctrine types
            if (in_array($doctrineType, ['string', 'integer'], true)) {
                $phpTypeName = $this->resolvePhpTypeName($metadata, $fieldName);
                if ($phpTypeName !== null && is_a($phpTypeName, \BackedEnum::class, true)) {
                    $shortEnum = $this->shortName($phpTypeName);
                    $lines[] = sprintf("EnumField::forEnum('%s', %s::class),", $fieldName, $shortEnum);
                    $usedFieldClasses[] = 'EnumField';
                    $extraEntityImports[] = $phpTypeName;
                    continue;
                }
            }

            [$fieldClass, $suffix] = $this->resolveFieldClassAndSuffix($fieldName, $doctrineType);

            $lines[] = sprintf("%s::make('%s')%s,", $fieldClass, $fieldName, $suffix !== '' ? $suffix : '');
            $usedFieldClasses[] = $fieldClass;
        }

        // ManyToOne / OneToOne (owning side) associations
        foreach ($metadata->getAssociationMappings() as $assocName => $mapping) {
            if (!$metadata->isSingleValuedAssociation($assocName)) {
                continue;
            }

            $targetClass = $metadata->getAssociationTargetClass($assocName);
            $shortTarget = $this->shortName($targetClass);

            $lines[] = sprintf("RelationField::forEntity('%s', %s::class),", $assocName, $shortTarget);
            $usedFieldClasses[] = 'RelationField';
            $extraEntityImports[] = $targetClass;
        }

        return $lines;
    }

    /**
     * @param string[] $usedFilterClasses   Populated with short filter class names actually used.
     * @param string[] $extraEntityImports  Populated with FQCNs of backed enums (shared with field tracking).
     *
     * @return string[]
     */
    private function generateFilterLines(ClassMetadata $metadata, array &$usedFilterClasses, array &$extraEntityImports): array
    {
        $lines = [];

        foreach ($metadata->getFieldNames() as $fieldName) {
            if ($metadata->isIdentifier($fieldName)) {
                continue;
            }

            $doctrineType = $metadata->getTypeOfField($fieldName);

            // Skip text and time types
            if (in_array($doctrineType, ['text', 'time', 'time_immutable'], true)) {
                continue;
            }

            // Skip email field
            if ($fieldName === 'email') {
                continue;
            }

            // Backed enum detection (string or integer Doctrine types)
            if (in_array($doctrineType, ['string', 'integer'], true)) {
                $phpTypeName = $this->resolvePhpTypeName($metadata, $fieldName);
                if ($phpTypeName !== null && is_a($phpTypeName, \BackedEnum::class, true)) {
                    $shortEnum = $this->shortName($phpTypeName);
                    $lines[] = sprintf("SelectFilter::make('%s')->options(%s::class),", $fieldName, $shortEnum);
                    $usedFilterClasses[] = 'SelectFilter';
                    $extraEntityImports[] = $phpTypeName;
                    continue;
                }
            }

            $filterClass = match ($doctrineType) {
                'string' => 'TextFilter',
                'boolean' => 'BooleanFilter',
                'datetime', 'datetime_immutable', 'date', 'date_immutable' => 'DateRangeFilter',
                'integer', 'smallint', 'bigint', 'float', 'decimal' => 'NumberRangeFilter',
                default => null,
            };

            if ($filterClass === null) {
                continue;
            }

            $lines[] = sprintf("%s::make('%s'),", $filterClass, $fieldName);
            $usedFilterClasses[] = $filterClass;
        }

        // ManyToOne / OneToOne (owning side) associations
        foreach ($metadata->getAssociationMappings() as $assocName => $mapping) {
            if (!$metadata->isSingleValuedAssociation($assocName)) {
                continue;
            }

            $lines[] = sprintf("EntityFilter::make('%s'),", $assocName);
            $usedFilterClasses[] = 'EntityFilter';
        }

        return $lines;
    }

    /**
     * Returns [fieldClass, suffix] for a given field name and Doctrine type.
     * Does not handle backed enums (caller must check before calling).
     *
     * @return array{string, string}
     */
    private function resolveFieldClassAndSuffix(string $fieldName, string $doctrineType): array
    {
        $suffix = '';

        if ($fieldName === 'email') {
            return ['EmailField', $suffix];
        }

        $fieldClass = match ($doctrineType) {
            'string' => 'TextField',
            'text' => 'TextareaField',
            'integer', 'smallint', 'bigint', 'float', 'decimal' => 'NumberField',
            'boolean' => 'BooleanField',
            'datetime', 'datetime_immutable' => 'DateTimeField',
            'date', 'date_immutable' => 'DateField',
            'time', 'time_immutable' => 'TimeField',
            default => 'TextField',
        };

        if (in_array($doctrineType, ['datetime', 'datetime_immutable', 'date', 'date_immutable'], true)
            && in_array($fieldName, ['createdAt', 'updatedAt', 'deletedAt'], true)
        ) {
            $suffix = '->hideOnForm()';
        }

        return [$fieldClass, $suffix];
    }

    /**
     * Resolves the PHP class name of the type hint for a given field, if any.
     * Returns null if no named type hint exists or the property is not accessible.
     */
    private function resolvePhpTypeName(ClassMetadata $metadata, string $fieldName): ?string
    {
        try {
            $property = $metadata->getReflectionClass()->getProperty($fieldName);
            $type = $property->getType();

            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                return $type->getName();
            }
        } catch (\ReflectionException) {
            // property may not exist on the reflection class
        }

        return null;
    }

    private function shortName(string $fqcn): string
    {
        $parts = explode('\\', $fqcn);

        return end($parts);
    }
}
