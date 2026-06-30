<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\ChoiceField;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

abstract class AbstractTableWidget implements WidgetInterface
{
    private array $rows = [];
    private string $resourceSlug = '';
    protected ?DashboardFilters $dashboardFilters = null;

    /** @return class-string */
    abstract protected function configureResource(): string;

    abstract protected function configureLimit(): int;

    /** @return FieldInterface[] */
    abstract public function configureColumns(): array;

    public function getType(): string
    {
        return 'table_widget';
    }

    public function getTemplate(): string
    {
        return '@LumineAdmin/components/widgets/table_widget.html.twig';
    }

    public function getLabel(): string
    {
        $shortName = (new \ReflectionClass($this))->getShortName();

        return preg_replace('/Widget$/', '', $shortName) ?? $shortName;
    }

    public function resolveRows(EntityManagerInterface $em, ResourceRegistry $registry, PropertyAccessorInterface $accessor, ?TranslatorInterface $translator = null, ?DashboardFilters $filters = null): void
    {
        $this->dashboardFilters = $filters;
        $resourceClass = $this->configureResource();
        $resource = $registry->getByClass($resourceClass);
        if ($resource === null) {
            throw new \RuntimeException(sprintf(
                'Widget "%s" references resource class "%s" which is not registered in the ResourceRegistry.',
                static::class,
                $resourceClass,
            ));
        }

        $this->resourceSlug = $resource->getSlug();
        $entityClass = $resource->getEntityClass();
        $idField = $em->getClassMetadata($entityClass)->getSingleIdentifierFieldName();

        $qb = $em->getRepository($entityClass)->createQueryBuilder('e');
        $this->configureQueryBuilder($qb, $em);
        if ([] === $qb->getDQLPart('orderBy')) {
            $qb->orderBy('e.' . $idField, 'DESC');
        }
        $qb->setMaxResults($this->configureLimit());
        $entities = $qb->getQuery()->getResult();

        $columns = $this->configureColumns();
        if ($translator !== null) {
            foreach ($columns as $column) {
                if ($column instanceof BooleanField || $column instanceof ChoiceField) {
                    $column->withTranslator($translator);
                }
            }
        }

        $rows = [];
        foreach ($entities as $entity) {
            $values = [];
            foreach ($columns as $field) {
                try {
                    $value = $accessor->getValue($entity, $field->getName());
                } catch (\Throwable) {
                    $value = null;
                }
                $values[$field->getName()] = $field->renderValue($value);
            }
            $rows[] = [
                'id' => $accessor->getValue($entity, $idField),
                'values' => $values,
            ];
        }

        $this->rows = $rows;
    }

    public function getRows(): array
    {
        return $this->rows;
    }

    public function getResourceSlug(): string
    {
        return $this->resourceSlug;
    }

    protected function getDashboardFilters(): ?DashboardFilters
    {
        return $this->dashboardFilters;
    }

    /**
     * Override to customize the query (add WHERE clauses, change ordering, etc.).
     * If no orderBy is added here, the default (id DESC) is applied automatically.
     */
    protected function configureQueryBuilder(QueryBuilder $qb, EntityManagerInterface $em): void
    {
    }
}
