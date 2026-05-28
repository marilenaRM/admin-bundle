<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Component;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Filter\EntityFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterInterface;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(name: 'Admin:ResourceList', template: '@LumineAdmin/components/ResourceList.html.twig')]
final class ResourceListComponent
{
    use DefaultActionTrait;

    private const int PER_PAGE = 15;

    #[LiveProp]
    public string $resourceSlug = '';

    #[LiveProp(writable: true, url: true)]
    public string $q = '';

    #[LiveProp(writable: true, url: true)]
    public int $page = 1;

    #[LiveProp(writable: true, url: true)]
    public string $sort = '';

    #[LiveProp(writable: true, url: true)]
    public string $dir = 'ASC';

    /** @var array<string, mixed> */
    #[LiveProp(writable: true, url: true)]
    public array $filters = [];

    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly EntityManagerInterface $em,
        private readonly PropertyAccessorInterface $accessor,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Security $security,
    ) {}

    public function getResource(): AbstractResource
    {
        return $this->registry->getBySlug($this->resourceSlug);
    }

    /** @return FieldInterface[] */
    public function getFields(): array
    {
        return $this->getResource()->configureFields()->getListFields($this->security);
    }

    public function getActions(): ActionCollection
    {
        return $this->getResource()->configureActions();
    }

    public function getBulkActions(): BulkActionCollection
    {
        return $this->getResource()->configureBulkActions();
    }

    /** @return RowAction[] */
    public function getRowActions(): array
    {
        return $this->getResource()->configureRowActions()->all();
    }

    public function getIdField(): string
    {
        return $this->em->getClassMetadata($this->getResource()->getEntityClass())
            ->getSingleIdentifierFieldName();
    }

    public function getTotal(): int
    {
        return (int) (clone $this->buildQueryBuilder())
            ->select('COUNT(e)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getRows(): array
    {
        $resource = $this->getResource();
        $idField = $this->getIdField();
        $entities = $this->buildQueryBuilder()
            ->setMaxResults(self::PER_PAGE)
            ->setFirstResult(($this->page - 1) * self::PER_PAGE)
            ->getQuery()
            ->getResult();

        $fields = $this->getFields();
        $rowActions = $this->getResource()->configureRowActions()->all();
        $rows = [];
        foreach ($entities as $entity) {
            $values = [];
            foreach ($fields as $field) {
                try {
                    $value = $this->accessor->getValue($entity, $field->getName());
                } catch (\Throwable) {
                    $value = null;
                }
                $values[$field->getName()] = $field->renderValue($value);
            }
            $rowActionUrls = [];
            foreach ($rowActions as $rowAction) {
                try {
                    $rowActionUrls[$rowAction->getName()] = $rowAction->generateUrl($entity, $this->urlGenerator);
                } catch (\Throwable) {
                    $rowActionUrls[$rowAction->getName()] = '#';
                }
            }
            $rows[] = [
                'id' => $this->accessor->getValue($entity, $idField),
                'values' => $values,
                'rowActionUrls' => $rowActionUrls,
            ];
        }

        return $rows;
    }

    public function getPerPage(): int
    {
        return self::PER_PAGE;
    }

    /** @return FilterInterface[] */
    public function getFilterDefinitions(): array
    {
        return $this->getResource()->configureFilters()->all();
    }

    public function getActiveFiltersCount(): int
    {
        $count = 0;
        foreach ($this->getResource()->configureFilters()->all() as $filter) {
            if (!$filter->isEmpty($this->filters[$filter->getName()] ?? null)) {
                ++$count;
            }
        }

        return $count;
    }

    /** @return array<string, array{choices: object[], idField: string}> */
    public function getEntityFilterChoicesMap(): array
    {
        $result = [];
        $resource = $this->getResource();
        $meta = $this->em->getClassMetadata($resource->getEntityClass());

        foreach ($resource->configureFilters()->all() as $filter) {
            if (!$filter instanceof EntityFilter) {
                continue;
            }
            try {
                $targetClass = $meta->getAssociationTargetClass($filter->getName());
            } catch (\Exception) {
                continue;
            }
            $targetMeta = $this->em->getClassMetadata($targetClass);
            try {
                $idField = $targetMeta->getSingleIdentifierFieldName();
            } catch (\Exception) {
                $idField = 'id';
            }
            $result[$filter->getName()] = [
                'choices' => $this->em->getRepository($targetClass)->findAll(),
                'idField' => $idField,
            ];
        }

        return $result;
    }

    #[LiveAction]
    public function resetFilters(): void
    {
        $this->filters = [];
        $this->page = 1;
    }

    private function buildQueryBuilder(): \Doctrine\ORM\QueryBuilder
    {
        $resource = $this->getResource();
        $fields = $resource->configureFields();
        $idField = $this->getIdField();

        $qb = $resource->findDataCollection($this->em);

        $search = trim($this->q);
        $searchableFields = $fields->getSearchableFields($this->security);
        if ($search !== '' && $searchableFields !== []) {
            $conditions = [];
            foreach ($searchableFields as $field) {
                $conditions[] = sprintf('e.%s LIKE :q', $field->getName());
            }
            $qb->andWhere(implode(' OR ', $conditions))->setParameter('q', '%' . $search . '%');
        }

        foreach ($resource->configureFilters()->all() as $filter) {
            $value = $this->filters[$filter->getName()] ?? null;
            if (!$filter->isEmpty($value)) {
                $filter->apply($qb, $value);
            }
        }

        $dir = strtoupper($this->dir) === 'DESC' ? 'DESC' : 'ASC';
        $sortField = $this->sort !== '' && $fields->has($this->sort) ? $fields->get($this->sort) : null;
        if ($sortField !== null && $sortField->isSortable() && !$sortField->isHidden($this->security)) {
            $qb->orderBy('e.' . $this->sort, $dir);
        } else {
            $qb->orderBy('e.' . $idField, 'DESC');
        }

        return $qb;
    }
}
