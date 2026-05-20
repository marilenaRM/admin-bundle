<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Maruf\AdminBundle\Registry\ResourceRegistry;
use Maruf\AdminBundle\Resource\AbstractResource;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_')]
final class AdminController extends AbstractController
{
    private const int PER_PAGE = 15;

    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly EntityManagerInterface $em,
        private readonly PropertyAccessorInterface $accessor,
        #[Autowire(param: 'admin.security')]
        private readonly array $security,
    ) {}

    #[Route('', name: 'dashboard')]
    public function dashboard(): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resources = $this->registry->all();

        $stats = [];
        foreach ($resources as $resource) {
            $stats[$resource->getSlug()] = $this->em->getRepository($resource->getEntityClass())->count([]);
        }

        return $this->render('@Admin/dashboard.html.twig', [
            'resources' => $resources,
            'stats' => $stats,
        ]);
    }

    #[Route('/{resourceSlug}', name: 'resource_list')]
    public function list(string $resourceSlug, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);

        $fields = $resource->configureFields();
        $actions = $resource->configureActions();
        $entityClass = $resource->getEntityClass();
        $idField = $this->em->getClassMetadata($entityClass)->getSingleIdentifierFieldName();

        $page = max(1, $request->query->getInt('page', 1));
        $sort = $request->query->getString('sort');
        $dir = strtoupper($request->query->getString('dir', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $search = trim($request->query->getString('q'));

        $qb = $this->em->getRepository($entityClass)->createQueryBuilder('e');

        if ($search !== '' && $fields->getSearchableFields() !== []) {
            $conditions = [];
            foreach ($fields->getSearchableFields() as $field) {
                $conditions[] = sprintf('e.%s LIKE :search', $field->getName());
            }
            $qb->andWhere(implode(' OR ', $conditions))->setParameter('search', '%' . $search . '%');
        }

        if ($sort !== '' && $fields->has($sort) && $fields->get($sort)->isSortable()) {
            $qb->orderBy('e.' . $sort, $dir);
        } else {
            $qb->orderBy('e.' . $idField, 'DESC');
        }

        $total = (int) (clone $qb)->select('COUNT(e)')->resetDQLPart('orderBy')->getQuery()->getSingleScalarResult();
        $entities = $qb
            ->setMaxResults(self::PER_PAGE)
            ->setFirstResult(($page - 1) * self::PER_PAGE)
            ->getQuery()
            ->getResult();

        return $this->render('@Admin/resource/list.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'fields' => $fields->getListFields(),
            'actions' => $actions,
            'rows' => $this->buildRows($entities, $fields->getListFields(), $idField),
            'id_field' => $idField,
            'page' => $page,
            'per_page' => self::PER_PAGE,
            'total' => $total,
            'sort' => $sort,
            'dir' => $dir,
            'search' => $search,
        ]);
    }

    #[Route('/{resourceSlug}/new', name: 'resource_new')]
    public function new(string $resourceSlug, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'create');

        $entityClass = $resource->getEntityClass();
        $entity = new $entityClass();
        $form = $this->buildEntityForm($resource, $entity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($entity);
            $this->em->flush();
            $this->addFlash('success', sprintf('"%s" créé avec succès.', $resource->getLabel()));

            return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
        }

        return $this->render('@Admin/resource/new.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'form' => $form,
        ]);
    }

    #[Route('/{resourceSlug}/{id}/edit', name: 'resource_edit')]
    public function edit(string $resourceSlug, int|string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'edit');

        $entity = $this->findEntityOrThrow($resource->getEntityClass(), $id);
        $form = $this->buildEntityForm($resource, $entity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', sprintf('"%s" modifié avec succès.', $resource->getLabel()));

            return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
        }

        return $this->render('@Admin/resource/edit.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'form' => $form,
            'entity' => $entity,
        ]);
    }

    #[Route('/{resourceSlug}/{id}/delete', name: 'resource_delete', methods: ['POST'])]
    public function delete(string $resourceSlug, int|string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'delete');

        if (!$this->isCsrfTokenValid('delete_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('CSRF token invalide.');
        }

        $this->em->remove($this->findEntityOrThrow($resource->getEntityClass(), $id));
        $this->em->flush();
        $this->addFlash('success', sprintf('Entrée supprimée avec succès.'));

        return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
    }

    private function getResource(string $slug): AbstractResource
    {
        if (!$this->registry->has($slug)) {
            throw $this->createNotFoundException(sprintf('Resource "%s" introuvable.', $slug));
        }

        return $this->registry->getBySlug($slug);
    }

    private function findEntityOrThrow(string $entityClass, int|string $id): object
    {
        return $this->em->getRepository($entityClass)->find($id)
            ?? throw $this->createNotFoundException();
    }

    private function denyUnauthorizedAction(AbstractResource $resource, string $actionName): void
    {
        $actions = $resource->configureActions();

        if (!$actions->has($actionName)) {
            throw $this->createAccessDeniedException(sprintf('Action "%s" non configurée pour cette ressource.', $actionName));
        }

        $requiredRole = $actions->get($actionName)->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }
    }

    private function buildEntityForm(AbstractResource $resource, object $entity): \Symfony\Component\Form\FormInterface
    {
        $builder = $this->createFormBuilder($entity, ['attr' => ['novalidate' => 'novalidate']]);

        foreach ($resource->configureFields()->getFormFields() as $field) {
            $builder->add($field->getName(), $field->getFormType(), $field->getFormOptions());
        }

        return $builder->getForm();
    }

    private function buildRows(array $entities, array $listFields, string $idField): array
    {
        $rows = [];
        foreach ($entities as $entity) {
            $values = [];
            foreach ($listFields as $field) {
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
}
