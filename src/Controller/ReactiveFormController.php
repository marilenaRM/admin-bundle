<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Controller;

use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ReactiveFormController extends AbstractController
{
    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly Security $sfSecurity,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $security,
    ) {}

    public function compute(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $body = json_decode($request->getContent(), true);

        if (!is_array($body) || !isset($body['resourceSlug'], $body['formValues'])) {
            return new JsonResponse(['error' => 'Missing resourceSlug or formValues.'], Response::HTTP_BAD_REQUEST);
        }

        $resourceSlug = $body['resourceSlug'];
        $formValues = $body['formValues'];

        if (!is_string($resourceSlug) || !is_array($formValues)) {
            return new JsonResponse(['error' => 'Invalid payload types.'], Response::HTTP_BAD_REQUEST);
        }

        if (!$this->registry->has($resourceSlug)) {
            return new JsonResponse(['error' => sprintf('Resource "%s" not found.', $resourceSlug)], Response::HTTP_NOT_FOUND);
        }

        $resource = $this->registry->getBySlug($resourceSlug);
        $results = [];

        foreach ($resource->configureFields()->getFormFields($this->sfSecurity) as $field) {
            if ($field->isComputed()) {
                $results[$field->getName()] = $field->computeValue($formValues);
            }
        }

        return new JsonResponse(['results' => $results]);
    }
}
