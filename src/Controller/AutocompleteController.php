<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;
use Sensiolabs\LumineAdminBundle\Doctrine\LikePattern;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class AutocompleteController extends AbstractController
{
    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly ?EntityManagerInterface $em,
        private readonly Security $sfSecurity,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $security,
        private readonly DataProviderInterface $dataProvider,
    ) {}

    public function autocomplete(string $resourceSlug, string $field, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        if (!$this->registry->has($resourceSlug)) {
            throw $this->createNotFoundException(sprintf('Resource "%s" not found.', $resourceSlug));
        }

        $resource = $this->registry->getBySlug($resourceSlug);

        if (!$this->sfSecurity->isGranted(AdminPermission::List->value, new AdminAuthorizationSubject($resource))) {
            throw $this->createAccessDeniedException(sprintf(
                'Access denied for admin permission "%s" on resource "%s".',
                AdminPermission::List->value,
                $resourceSlug,
            ));
        }

        $limit = $request->query->getInt('limit', 10);

        if ($limit < 1) {
            return new JsonResponse(['error' => 'Limit must be >= 1.'], Response::HTTP_BAD_REQUEST);
        }

        $id = $request->query->get('id');

        // Single-item mode
        if ($id !== null) {
            $item = $resource->findDataItem($id);
            if ($item === null) {
                return new JsonResponse(['results' => [], 'hasMore' => false], Response::HTTP_NOT_FOUND);
            }

            return new JsonResponse([
                'results' => [[
                    'id' => $resource->getEntityIdentifier($item),
                    'label' => $resource->getEntityLabel($item),
                ]],
                'hasMore' => false,
            ]);
        }

        // Search mode
        $q = trim($request->query->getString('q', ''));
        $page = max(1, $request->query->getInt('page', 1));
        $offset = ($page - 1) * $limit;

        // BKL-275: a transient resource (entity class not Doctrine-mapped)
        // routes through the agnostic branch even when $this->em is set.
        if ($this->em !== null && !$this->em->getMetadataFactory()->isTransient($resource->getEntityClass())) {
            // Existing Doctrine path — byte-for-byte:
            $metadata = $this->em->getClassMetadata($resource->getEntityClass());
            $allowedFields = array_filter(
                $metadata->getFieldNames(),
                static fn (string $f) => in_array($metadata->getTypeOfField($f), ['string', 'text'], strict: true),
            );
            if (!in_array($field, $allowedFields, strict: true)) {
                throw $this->createNotFoundException(sprintf('Field "%s" is not a valid searchable string field.', $field));
            }

            $qb = $resource->findDataCollection();
            $rootAliases = $qb->getRootAliases();
            $alias = $rootAliases[0] ?? 'e';

            $idField = $metadata->getSingleIdentifierFieldName();

            if ($q !== '') {
                $qb
                    ->andWhere(sprintf('LOWER(%s.%s) LIKE LOWER(:q)', $alias, $field))
                    ->setParameter('q', LikePattern::contains($q));
            }

            $qb->orderBy($alias . '.' . $idField, 'ASC');
            $qb->setFirstResult($offset);
            $qb->setMaxResults($limit + 1);

            $results = $qb->getQuery()->getResult();

            $hasMore = count($results) > $limit;
            if ($hasMore) {
                array_pop($results);
            }
        } else {
            // BKL-266: ORM-agnostic path. Validate the field against neutral metadata
            // (must be a known text-searchable field — preserves the anti-injection
            // allowlist and, since BKL-267, matches the Doctrine path by excluding
            // non-text scalar fields such as int/bool/datetime), then query + paginate
            // through the DataProvider. hasMore is derived from countCollection so it
            // is correct on every page.
            $metadata = $this->dataProvider->getResourceMetadata($resource->getEntityClass());
            $allowedFields = array_values(array_filter($metadata->getFieldNames(), static fn (string $f) => $metadata->isTextSearchable($f)));
            if (!in_array($field, $allowedFields, strict: true)) {
                throw $this->createNotFoundException(sprintf('Field "%s" is not a valid searchable string field.', $field));
            }

            $idField = $metadata->getIdentifierFieldNames()[0] ?? 'id';
            $query = new GenericDataQuery($resource->getEntityClass());
            if ($q !== '') {
                $query->where(new Comparison('e.' . $field, Operator::Contains, $q));
            }
            $query->addSort('e.' . $idField, 'ASC');
            $query->setPage($page, $limit);

            $results = array_values(iterator_to_array($this->dataProvider->findCollection($query)));
            $hasMore = $this->dataProvider->countCollection($query) > $page * $limit;
        }

        return new JsonResponse([
            'results' => array_map(
                fn (object $item) => [
                    'id' => $resource->getEntityIdentifier($item),
                    'label' => $resource->getEntityLabel($item),
                ],
                $results,
            ),
            'hasMore' => $hasMore,
        ]);
    }
}
