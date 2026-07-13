<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

final class InlineCreateController extends AbstractController
{
    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly DataProviderInterface $dataProvider,
        // BKL-264: optional so the container boots without doctrine/orm; only
        // used for Doctrine-specific error recovery (clear()).
        private readonly ?EntityManagerInterface $em,
        private readonly Security $sfSecurity,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $securityConfig,
        private readonly TranslatorInterface $translator,
    ) {}

    public function inlineCreateForm(string $resourceSlug, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->securityConfig['guard_role']);

        if (!$this->registry->has($resourceSlug)) {
            throw $this->createNotFoundException(sprintf('Resource "%s" not found.', $resourceSlug));
        }

        $resource = $this->registry->getBySlug($resourceSlug);

        $this->denyInlineCreateAccess($resource, $resourceSlug);

        $entityClass = $resource->getEntityClass();
        $entity = new $entityClass();

        $formFields = $resource->configureFields()->getFormFields($this->sfSecurity);
        $form = $this->buildInlineCreateForm($resource, $entity, $resourceSlug, $formFields);

        return $this->render('@LumineAdmin/resource/inline_create_form.html.twig', [
            'form' => $form,
            'resource' => $resource,
            'formFields' => $formFields,
        ]);
    }

    public function inlineCreateSubmit(string $resourceSlug, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->securityConfig['guard_role']);

        if (!$this->registry->has($resourceSlug)) {
            throw $this->createNotFoundException(sprintf('Resource "%s" not found.', $resourceSlug));
        }

        $resource = $this->registry->getBySlug($resourceSlug);

        $this->denyInlineCreateAccess($resource, $resourceSlug);

        $entityClass = $resource->getEntityClass();
        $entity = new $entityClass();

        $formFields = $resource->configureFields()->getFormFields($this->sfSecurity);
        $form = $this->buildInlineCreateForm($resource, $entity, $resourceSlug, $formFields);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->dataProvider->persist($entity);
                $this->dataProvider->flush();
            } catch (\LogicException|\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
                $this->em?->clear();

                return $this->render('@LumineAdmin/resource/inline_create_form.html.twig', [
                    'form' => $form,
                    'resource' => $resource,
                    'formFields' => $formFields,
                ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
            } catch (\Exception $e) {
                $this->addFlash('error', $this->translator->trans('flash.modal_action_error', [], 'LumineAdminBundle'));
                $this->em?->clear();

                return $this->render('@LumineAdmin/resource/inline_create_form.html.twig', [
                    'form' => $form,
                    'resource' => $resource,
                    'formFields' => $formFields,
                ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
            }

            $id = $resource->getEntityIdentifier($entity);
            $label = (string) $entity;

            return new JsonResponse(['id' => $id, 'label' => $label], Response::HTTP_CREATED);
        }

        return $this->render('@LumineAdmin/resource/inline_create_form.html.twig', [
            'form' => $form,
            'resource' => $resource,
            'formFields' => $formFields,
        ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    private function denyInlineCreateAccess(object $resource, string $resourceSlug): void
    {
        if (!$this->sfSecurity->isGranted(AdminPermission::Create->value, new AdminAuthorizationSubject($resource))) {
            throw $this->createAccessDeniedException(sprintf(
                'Access denied for admin permission "%s" on resource "%s".',
                AdminPermission::Create->value,
                $resourceSlug,
            ));
        }

        $canCreate = $resource->canCreate();
        if ($canCreate === false) {
            throw $this->createAccessDeniedException(sprintf('Creation is not allowed for resource "%s".', $resourceSlug));
        }
        if (is_string($canCreate)) {
            $this->denyAccessUnlessGranted($canCreate);
        }

        if (!$resource->configureActions()->has('create')) {
            throw $this->createAccessDeniedException(sprintf('Action "create" is not configured for resource "%s".', $resourceSlug));
        }
    }

    private function buildInlineCreateForm(object $resource, object $entity, string $resourceSlug, array $formFields): FormInterface
    {
        $builder = $this->createFormBuilder($entity, [
            'attr' => ['novalidate' => 'novalidate'],
            'action' => $this->generateUrl('admin_inline_create_submit', ['resourceSlug' => $resourceSlug]),
        ]);

        foreach ($formFields as $field) {
            $builder->add($field->getName(), $field->getFormType(), $field->getFormOptions());
        }

        return $builder->getForm();
    }
}
