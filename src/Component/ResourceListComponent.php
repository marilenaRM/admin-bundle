<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Component;

use Doctrine\ORM\EntityManagerInterface;
use Maruf\AdminBundle\Action\ActionCollection;
use Maruf\AdminBundle\Field\FieldInterface;
use Maruf\AdminBundle\Registry\ResourceRegistry;
use Maruf\AdminBundle\Resource\AbstractResource;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(name: 'Admin:ResourceList', template: '@Admin/components/ResourceList.html.twig')]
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

    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly EntityManagerInterface $em,
        private readonly PropertyAccessorInterface $accessor,
    ) {}

    public function getResource(): AbstractResource
    {
        return $this->registry->getBySlug($this->resourceSlug);
    }

    /** @return FieldInterface[] */
    public function getFields(): array
    {
        return $this->getResource()->configureFields()->getListFields();
    }

    public function getActions(): ActionCollection
    {
        return $this->getResource()->configureActions();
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

        $rows = [];
        foreach ($entities as $entity) {
            $values = [];
            foreach ($resource->configureFields()->getListFields() as $field) {
                try {
                    $value = $this->accessor->getValue($entity, $field->getName());
                } catch (\Throwable) {
                    $value = null;
                }
                $values[$field->getName()] = $field->renderValue($value);
            }
            $rows[] = [
                'id' => $this->accessor->getValue($entity, $idField),
                'values' => $values,
            ];
        }

        return $rows;
    }

    public function getPerPage(): int
    {
        return self::PER_PAGE;
    }

    private function buildQueryBuilder(): \Doctrine\ORM\QueryBuilder
    {
        $resource = $this->getResource();
        $entityClass = $resource->getEntityClass();
        $fields = $resource->configureFields();
        $idField = $this->getIdField();

        $qb = $this->em->getRepository($entityClass)->createQueryBuilder('e');

        $search = trim($this->q);
        if ($search !== '' && $fields->getSearchableFields() !== []) {
            $conditions = [];
            foreach ($fields->getSearchableFields() as $field) {
                $conditions[] = sprintf('e.%s LIKE :q', $field->getName());
            }
            $qb->andWhere(implode(' OR ', $conditions))->setParameter('q', '%' . $search . '%');
        }

        $dir = strtoupper($this->dir) === 'DESC' ? 'DESC' : 'ASC';
        if ($this->sort !== '' && $fields->has($this->sort) && $fields->get($this->sort)->isSortable()) {
            $qb->orderBy('e.' . $this->sort, $dir);
        } else {
            $qb->orderBy('e.' . $idField, 'DESC');
        }

        return $qb;
    }
}
