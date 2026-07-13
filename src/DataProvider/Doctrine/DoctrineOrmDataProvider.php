<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface;

final class DoctrineOrmDataProvider implements DataProviderInterface
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function findCollection(DataQueryInterface $query): iterable
    {
        if (!$query instanceof DoctrineDataQuery) {
            throw new \InvalidArgumentException(sprintf('%s only supports %s, got %s.', self::class, DoctrineDataQuery::class, $query::class));
        }

        return $query->getQueryBuilder()->getQuery()->getResult();
    }

    public function countCollection(DataQueryInterface $query): int
    {
        if (!$query instanceof DoctrineDataQuery) {
            throw new \InvalidArgumentException(sprintf('%s only supports %s, got %s.', self::class, DoctrineDataQuery::class, $query::class));
        }

        $qb = clone $query->getQueryBuilder();
        $alias = $qb->getRootAliases()[0] ?? 'e';

        return (int) $qb
            ->select(sprintf('COUNT(%s)', $alias))
            ->resetDQLPart('orderBy')
            ->setFirstResult(null)
            ->setMaxResults(null)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findOne(string $resourceClass, mixed $id): ?object
    {
        return $this->em->getRepository($resourceClass)->find($id);
    }

    public function persist(object $record): void
    {
        $this->em->persist($record);
    }

    public function remove(object $record): void
    {
        $this->em->remove($record);
    }

    public function flush(): void
    {
        $this->em->flush();
    }

    public function getResourceMetadata(string $resourceClass): ResourceMetadataInterface
    {
        return new DoctrineResourceMetadata($this->em->getClassMetadata($resourceClass));
    }
}
