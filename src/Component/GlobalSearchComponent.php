<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Component;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;
use Sensiolabs\LumineAdminBundle\Doctrine\LikePattern;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PreReRender;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(name: 'Admin:GlobalSearch', template: '@LumineAdmin/components/GlobalSearch.html.twig')]
final class GlobalSearchComponent
{
    use DefaultActionTrait;

    #[LiveProp(writable: true)]
    public string $query = '';

    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly ?EntityManagerInterface $em,
        private readonly PropertyAccessorInterface $accessor,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Security $security,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $securityConfig,
        private readonly DataProviderInterface $dataProvider,
    ) {}

    #[PreReRender]
    public function checkGuardRole(): void
    {
        if (!$this->security->isGranted($this->securityConfig['guard_role'])) {
            throw new AccessDeniedException('Your role no longer grants access to this view.');
        }
    }

    /**
     * @return list<array{resource_label: string, resource_icon: string, items: list<array{label: string, url: string}>}>
     */
    public function getResults(): array
    {
        if (mb_strlen(trim($this->query)) < 2) {
            return [];
        }

        $term = trim($this->query);
        $groups = [];

        foreach ($this->registry->all() as $resource) {
            if (!$resource->isGloballySearchable()) {
                continue;
            }

            if (!$this->security->isGranted(
                AdminPermission::List->value,
                new AdminAuthorizationSubject($resource),
            )) {
                continue;
            }

            $fields = $resource->configureGlobalSearchFields();
            if ($fields === []) {
                continue;
            }

            // BKL-275: a transient resource (entity class not Doctrine-mapped)
            // routes through the agnostic branch even when $this->em is set.
            $isTransient = $this->em !== null && $this->em->getMetadataFactory()->isTransient($resource->getEntityClass());

            if ($this->em !== null && !$isTransient) {
                // Existing Doctrine path — byte-for-byte (validation via ClassMetadata,
                // createQueryBuilder OR-LIKE, setMaxResults(5), soft-delete guard):
                $classMetadata = $this->em->getClassMetadata($resource->getEntityClass());
                $invalidFields = array_filter($fields, fn (string $f) => !$classMetadata->hasField($f) && !$classMetadata->hasAssociation($f));
                if ($invalidFields !== []) {
                    throw new \InvalidArgumentException(sprintf(
                        'Resource "%s" declares invalid global search fields: %s.',
                        $resource->getSlug(),
                        implode(', ', $invalidFields),
                    ));
                }

                $qb = $this->em->createQueryBuilder()
                    ->select('e')
                    ->from($resource->getEntityClass(), 'e')
                    ->setMaxResults(5);

                if ($resource->isSoftDeletable()) {
                    $qb->andWhere('e.deletedAt IS NULL');
                }

                $orX = $qb->expr()->orX();
                foreach ($fields as $i => $field) {
                    $orX->add(sprintf('LOWER(e.%s) LIKE LOWER(:term_%d)', $field, $i));
                    $qb->setParameter(sprintf('term_%d', $i), LikePattern::contains($term));
                }
                $qb->andWhere($orX);

                $entities = $qb->getQuery()->getResult();
                $idField = $this->em->getClassMetadata($resource->getEntityClass())->getSingleIdentifierFieldName();
            } else {
                // BKL-266: ORM-agnostic path via the DataProvider + ResourceMetadataInterface.
                $metadata = $this->dataProvider->getResourceMetadata($resource->getEntityClass());
                $invalidFields = array_filter($fields, fn (string $f) => !in_array($f, $metadata->getFieldNames(), true) && !$metadata->isAssociation($f));
                if ($invalidFields !== []) {
                    throw new \InvalidArgumentException(sprintf(
                        'Resource "%s" declares invalid global search fields: %s.',
                        $resource->getSlug(),
                        implode(', ', $invalidFields),
                    ));
                }

                $query = new GenericDataQuery($resource->getEntityClass());
                if ($resource->isSoftDeletable()) {
                    $query->where(new Comparison('e.deletedAt', Operator::IsNull));
                }
                $searchExpressions = [];
                foreach ($fields as $field) {
                    $searchExpressions[] = new Comparison('e.' . $field, Operator::Contains, $term);
                }
                $query->where(new CompositeExpression(Combinator::Or, $searchExpressions));
                $query->setPage(1, 5);

                $entities = iterator_to_array($this->dataProvider->findCollection($query));
                $idField = $metadata->getIdentifierFieldNames()[0] ?? 'id';
            }

            if ($entities === []) {
                continue;
            }

            $items = [];

            foreach ($entities as $entity) {
                if (!$this->security->isGranted(
                    AdminPermission::View->value,
                    new AdminAuthorizationSubject($resource, $entity),
                )) {
                    continue;
                }

                $entityId = $this->accessor->getValue($entity, $idField);
                $firstField = $fields[0];
                try {
                    $label = (string) $this->accessor->getValue($entity, $firstField);
                } catch (\Throwable) {
                    $label = '#' . $entityId;
                }

                $items[] = [
                    'label' => $label,
                    'url'   => $this->urlGenerator->generate(
                        'admin_resource_show',
                        ['resourceSlug' => $resource->getSlug(), 'id' => $entityId]
                    ),
                ];
            }

            if ($items !== []) {
                $groups[] = [
                    'resource_label' => $resource->getLabel(),
                    'resource_icon'  => $resource->getIcon(),
                    'items'          => $items,
                ];
            }
        }

        return $groups;
    }
}
