<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Maker;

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

final class MakeAdminResource extends AbstractMaker
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public static function getCommandName(): string
    {
        return 'make:admin:resource';
    }

    public static function getCommandDescription(): string
    {
        return 'Crée une classe AdminResource pour une entité Doctrine';
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command->addArgument('entity-class', InputArgument::REQUIRED, 'Nom court de l\'entité (ex: User)');
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $entityShortName = $input->getArgument('entity-class');

        $metadata = $this->findEntityMetadata($entityShortName);
        if ($metadata === null) {
            $io->error(sprintf('Entité "%s" introuvable dans les métadonnées Doctrine.', $entityShortName));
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
            ],
        );

        $generator->writeChanges();

        $io->success(sprintf('%s créé avec succès !', $classNameDetails->getFullName()));
        $io->text([
            'Prochaine étape : activez l\'autoconfiguration dans services.yaml :',
            '',
            '    App\\Admin\\:',
            '        resource: \'../src/Admin/\'',
            '        autoconfigure: true',
        ]);
    }

    public function configureDependencies(DependencyBuilder $dependencies): void {}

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
                $suffix = "->hideInForm()";
            }

            $lines[] = sprintf("%s::new('%s')%s,", $fieldClass, $fieldName, $suffix);
        }

        return $lines;
    }
}
