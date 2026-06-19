<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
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
        private readonly EntityManagerInterface $em,
        private readonly Security $sfSecurity,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $security,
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
            $item = $resource->findDataItem($this->em, $id);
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

        $metadata = $this->em->getClassMetadata($resource->getEntityClass());
        $allowedFields = array_filter(
            $metadata->getFieldNames(),
            static fn (string $f) => in_array($metadata->getTypeOfField($f), ['string', 'text'], strict: true),
        );
        if (!in_array($field, $allowedFields, strict: true)) {
            throw $this->createNotFoundException(sprintf('Field "%s" is not a valid searchable string field.', $field));
        }

        $qb = $resource->findDataCollection($this->em);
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
