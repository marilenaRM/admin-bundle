<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Maruf\AdminBundle\Dashboard\DashboardRegistry;
use Maruf\AdminBundle\Registry\ResourceRegistry;
use Maruf\AdminBundle\Resource\AbstractResource;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class AdminController extends AbstractController
{
    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly DashboardRegistry $dashboardRegistry,
        private readonly EntityManagerInterface $em,
        private readonly PropertyAccessorInterface $accessor,
        private readonly TranslatorInterface $translator,
        #[Autowire(param: 'admin.security')]
        private readonly array $security,
    ) {}

    public function dashboard(): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $dashboard = $this->dashboardRegistry->get();

        if ($dashboard !== null) {
            return $this->render('@Admin/dashboard.html.twig', [
                'widgets' => $dashboard->configureWidgets(),
            ]);
        }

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

    public function list(string $resourceSlug, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        return $this->render('@Admin/resource/list.html.twig', [
            'resource' => $this->getResource($resourceSlug),
            'resources' => $this->registry->all(),
        ]);
    }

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
            $this->addFlash('success', $this->translator->trans('flash.created', ['%label%' => $resource->getLabel()], 'AdminBundle'));

            return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
        }

        return $this->render('@Admin/resource/new.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'form' => $form,
        ]);
    }

    public function show(string $resourceSlug, int|string $id): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'show');

        $entity = $this->findEntityOrThrow($resource, $id);
        $fields = iterator_to_array($resource->configureFields());

        $values = [];
        foreach ($fields as $field) {
            try {
                $raw = $this->accessor->getValue($entity, $field->getName());
            } catch (\Throwable) {
                $raw = null;
            }
            $values[$field->getName()] = $field->renderValue($raw);
        }

        return $this->render('@Admin/resource/show.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'entity' => $entity,
            'fields' => $fields,
            'values' => $values,
        ]);
    }

    public function edit(string $resourceSlug, int|string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'edit');

        $entity = $this->findEntityOrThrow($resource, $id);
        $form = $this->buildEntityForm($resource, $entity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', $this->translator->trans('flash.updated', ['%label%' => $resource->getLabel()], 'AdminBundle'));

            return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
        }

        return $this->render('@Admin/resource/edit.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'form' => $form,
            'entity' => $entity,
        ]);
    }

    public function delete(string $resourceSlug, int|string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'delete');

        if (!$this->isCsrfTokenValid('delete_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $this->em->remove($this->findEntityOrThrow($resource, $id));
        $this->em->flush();
        $this->addFlash('success', $this->translator->trans('flash.deleted', [], 'AdminBundle'));

        return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
    }

    private function getResource(string $slug): AbstractResource
    {
        if (!$this->registry->has($slug)) {
            throw $this->createNotFoundException(sprintf('Resource "%s" not found.', $slug));
        }

        return $this->registry->getBySlug($slug);
    }

    private function findEntityOrThrow(AbstractResource $resource, int|string $id): object
    {
        return $resource->findDataItem($this->em, $id)
            ?? throw $this->createNotFoundException();
    }

    private function denyUnauthorizedAction(AbstractResource $resource, string $actionName): void
    {
        $actions = $resource->configureActions();

        if (!$actions->has($actionName)) {
            throw $this->createAccessDeniedException(sprintf('Action "%s" is not configured for this resource.', $actionName));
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
