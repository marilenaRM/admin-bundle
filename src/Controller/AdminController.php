<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionInterruptedException;
use Sensiolabs\LumineAdminBundle\Action\BadgeCapableInterface;
use Sensiolabs\LumineAdminBundle\Action\BulkDeleteAction;
use Sensiolabs\LumineAdminBundle\Action\BulkForceDeleteAction;
use Sensiolabs\LumineAdminBundle\Action\ConditionalActionInterface;
use Sensiolabs\LumineAdminBundle\Action\ExportAction;
use Sensiolabs\LumineAdminBundle\Action\LifecycleActionInterface;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Dashboard\DashboardRegistry;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\AbstractTableWidget;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\Callout;
use Sensiolabs\LumineAdminBundle\Field\ChoiceField;
use Sensiolabs\LumineAdminBundle\Field\FileField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Field\Section;
use Sensiolabs\LumineAdminBundle\Field\Tabs;
use Sensiolabs\LumineAdminBundle\Field\Wizard;
use Sensiolabs\LumineAdminBundle\Infolist\BadgeEntry;
use Sensiolabs\LumineAdminBundle\Infolist\EntryInterface;
use Sensiolabs\LumineAdminBundle\Infolist\IconEntry;
use Sensiolabs\LumineAdminBundle\Infolist\ImageEntry;
use Sensiolabs\LumineAdminBundle\Infolist\Infolist;
use Sensiolabs\LumineAdminBundle\Infolist\KeyValueEntry;
use Sensiolabs\LumineAdminBundle\Infolist\MediaEntry;
use Sensiolabs\LumineAdminBundle\Infolist\RepeatableEntry;
use Sensiolabs\LumineAdminBundle\Infolist\RichTextEntry;
use Sensiolabs\LumineAdminBundle\Infolist\Section as InfolistSection;
use Sensiolabs\LumineAdminBundle\Infolist\TableEntry;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry;
use Sensiolabs\LumineAdminBundle\Event\AfterCreate;
use Sensiolabs\LumineAdminBundle\Event\AfterDelete;
use Sensiolabs\LumineAdminBundle\Event\AfterReplicate;
use Sensiolabs\LumineAdminBundle\Event\AfterUpdate;
use Sensiolabs\LumineAdminBundle\Event\BeforeCreate;
use Sensiolabs\LumineAdminBundle\Event\BeforeDelete;
use Sensiolabs\LumineAdminBundle\Event\BeforeReplicate;
use Sensiolabs\LumineAdminBundle\Event\BeforeUpdate;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Relation\AbstractRelationManager;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class AdminController extends AbstractController
{
    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly DashboardRegistry $dashboardRegistry,
        private readonly EntityManagerInterface $em,
        private readonly PropertyAccessorInterface $accessor,
        private readonly TranslatorInterface $translator,
        private readonly Security $sfSecurity,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $security,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        private readonly EventDispatcherInterface $eventDispatcher,
        #[Autowire(param: 'lumine_admin.events')]
        private readonly array $eventsConfig,
        private readonly AdminPageRegistry $pageRegistry,
    ) {}

    public function page(string $pageRouteName): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $page = $this->pageRegistry->get($pageRouteName);
        if (null !== $page->getRole()) {
            $this->denyAccessUnlessGranted($page->getRole());
        }

        return $this->render($page->getTemplate(), array_merge($page->getContext(), [
            'page' => $page,
            'navigationGroups' => $this->resolveNavigation(),
        ]));
    }

    public function dashboard(Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $dashboard = $this->dashboardRegistry->get();
        $resources = $this->getNavigableResources();
        $navigationGroups = $this->resolveNavigation();

        if ($dashboard !== null) {
            $filterDefinitions = $dashboard->configureFilters();
            $filters = $filterDefinitions !== []
                ? DashboardFilters::fromRequest($request->query->all(), $filterDefinitions)
                : null;

            $widgets = $dashboard->configureWidgets();
            foreach ($widgets as $widget) {
                if (method_exists($widget, 'resolveCallable')) {
                    $widget->resolveCallable($this->em, $filters);
                }
                if ($widget instanceof AbstractTableWidget) {
                    $widget->resolveRows($this->em, $this->registry, $this->accessor, $this->translator, $filters);
                }
            }

            return $this->render('@LumineAdmin/dashboard.html.twig', [
                'widgets' => $widgets,
                'filters' => $filterDefinitions,
                'filterOptions' => $this->resolveFilterOptions($filterDefinitions),
                'activeFilters' => $filters,
                'resources' => $resources,
                'navigationGroups' => $navigationGroups,
            ]);
        }

        $stats = [];
        foreach ($resources as $resource) {
            $stats[$resource->getSlug()] = $resource->countDataCollection($this->em);
        }

        return $this->render('@LumineAdmin/dashboard.html.twig', [
            'resources' => $resources,
            'stats' => $stats,
            'navigationGroups' => $navigationGroups,
        ]);
    }

    public function list(string $resourceSlug, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyResourcePermission(AdminPermission::List, $resource);

        return $this->render('@LumineAdmin/resource/list.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'navigationGroups' => $this->resolveNavigation(),
            'actions' => $resource->configureActions(),
        ]);
    }

    public function reorder(string $resourceSlug, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);

        if (!$resource->isReorderable()) {
            return new JsonResponse(['error' => 'Not reorderable.'], 422);
        }

        if (!$this->isResourceGranted(AdminPermission::Edit, $resource)) {
            throw $this->createAccessDeniedException(sprintf(
                'Access denied for admin permission "%s" on resource "%s".',
                AdminPermission::Edit->value,
                $resource->getSlug(),
            ));
        }

        $token = $request->headers->get('X-CSRF-Token', '');
        if (!$this->isCsrfTokenValid('reorder.' . $resourceSlug, $token)) {
            return new JsonResponse(['error' => 'Invalid CSRF token.'], 422);
        }

        $data = json_decode((string) $request->getContent(), true);
        $ids = $data['ids'] ?? null;
        if (!\is_array($ids) || $ids === []) {
            return new JsonResponse(['error' => 'Invalid payload.'], 422);
        }

        $field = $resource->getReorderField();

        foreach (array_values($ids) as $position => $id) {
            $entity = $resource->findDataItem($this->em, $id);
            if (null === $entity) {
                continue;
            }
            if (!$this->isResourceGranted(AdminPermission::Edit, $resource, $entity)) {
                continue;
            }
            $this->accessor->setValue($entity, $field, $position + 1);
        }

        $this->em->flush();

        return new JsonResponse([], 200);
    }

    public function new(string $resourceSlug, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'create');

        $entityClass = $resource->getEntityClass();
        $entity = new $entityClass();
        $fieldCollection = $resource->configureFields();
        $oldUploadFilenames = [];
        $form = $this->buildEntityForm($fieldCollection, $entity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->finalizeFileUploads($form, $fieldCollection, $entity, $oldUploadFilenames);
            $dispatchCreate = $this->shouldDispatch('create');
            if ($dispatchCreate) {
                $beforeCreate = new BeforeCreate($entity, $resource);
                $this->eventDispatcher->dispatch($beforeCreate);
                if ($beforeCreate->isPropagationStopped()) {
                    return $this->render('@LumineAdmin/resource/new.html.twig', [
                        'resource' => $resource,
                        'resources' => $this->registry->all(),
                        'form' => $form,
                        'fieldSections' => $this->buildFormSections($fieldCollection),
                        'navigationGroups' => $this->resolveNavigation(),
                    ]);
                }
            }
            $this->em->persist($entity);
            $this->em->flush();
            if ($dispatchCreate) {
                $this->eventDispatcher->dispatch(new AfterCreate($entity, $resource));
            }
            $this->addFlash('success', $this->translator->trans('flash.created', ['%label%' => $this->translator->trans($resource->getLabel())], 'LumineAdminBundle'));

            $redirectToken = $request->request->getString('_redirect', 'list');
            return $this->resolvePostSubmitRedirect($redirectToken, $resourceSlug, $entity, $resource, $resource->configureActions()->has('show'));
        }

        return $this->render('@LumineAdmin/resource/new.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'form' => $form,
            'fieldSections' => $this->buildFormSections($fieldCollection),
            'navigationGroups' => $this->resolveNavigation(),
        ]);
    }

    public function show(string $resourceSlug, int|string $id): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'show');

        $entity = $this->findEntityOrThrow($resource, $id);
        $entityId = $resource->getEntityIdentifier($entity);
        $this->denyConditionalAction($resource->configureActions()->get('show'), $entity);
        $this->denyResourcePermission(AdminPermission::View, $resource, $entity);

        $fieldSections = [];
        $values = [];
        $infolistSections = null;
        $infolist = $resource->configureInfolist();
        if (null === $infolist) {
            $fieldCollection = $resource->configureFields();
            $detailFields = $fieldCollection->getDetailFields($this->sfSecurity);
            $this->wireFieldTranslator($detailFields);
            $fieldSections = $this->buildDetailSections($fieldCollection);

            foreach ($detailFields as $field) {
                try {
                    $raw = $this->accessor->getValue($entity, $field->getName());
                } catch (\Throwable) {
                    $raw = null;
                }
                $values[$field->getName()] = method_exists($field, 'renderDetailValue')
                    ? $field->renderDetailValue($raw)
                    : $field->renderValue($raw);
            }
        } else {
            $infolistSections = $this->buildInfolistSections($infolist, $entity);
        }

        $rms = array_map(fn (string $class): AbstractRelationManager => new $class(), $resource->configureRelationManagers());
        foreach ($rms as $rm) {
            $this->getRelationAssociationMapping($resource, $rm);
        }
        $this->eagerLoadRelationships($entity, array_map(fn (AbstractRelationManager $rm): string => $rm->getRelationship(), $rms));
        $relationManagers = [];
        foreach ($rms as $rm) {
            $rows = $this->getRelatedEntities($entity, $rm->getRelationship());
            $relationManagers[] = [
                'manager'      => $rm,
                'relationship' => $rm->getRelationship(),
                'label'        => $rm->getLabel(),
                'fields'       => $rm->configureFields()->getListFields($this->sfSecurity),
                'actions'      => $rm->configureActions(),
                'rows'         => $rows,
            ];
        }

        $modalActions = ModalActionCollection::make(array_values(array_filter(
            $resource->configureModalActions()->all(),
            fn ($action): bool => (null === $action->getRequiredRole() || $this->isGranted($action->getRequiredRole()))
                && $action->isVisible($entity),
        )));
        $modalActionDisabled = [];
        foreach ($modalActions as $modalAction) {
            $modalActionDisabled[$modalAction->getName()] = $modalAction->isDisabled($entity);
        }
        $actions = $resource->configureActions();
        $canEdit = $actions->has('edit')
            && (null === $actions->get('edit')->getRequiredRole() || $this->isGranted($actions->get('edit')->getRequiredRole()))
            && $this->isConditionalActionAvailable($actions->get('edit'), $entity)
            && $this->isResourceGranted(AdminPermission::Edit, $resource, $entity);
        $canDelete = $actions->has('delete')
            && (null === $actions->get('delete')->getRequiredRole() || $this->isGranted($actions->get('delete')->getRequiredRole()))
            && $this->isConditionalActionAvailable($actions->get('delete'), $entity)
            && $this->isResourceGranted(AdminPermission::Delete, $resource, $entity);
        $canReplicate = $actions->has('replicate')
            && (null === $actions->get('replicate')->getRequiredRole() || $this->isGranted($actions->get('replicate')->getRequiredRole()))
            && $this->isConditionalActionAvailable($actions->get('replicate'), $entity)
            && $this->isResourceGranted(AdminPermission::Replicate, $resource, $entity);

        $actionBadges = [];
        foreach ($resource->configureActions()->all() as $action) {
            if ($action instanceof BadgeCapableInterface && $action->hasBadge()) {
                $actionBadges[$action->getName()] = $action->resolveBadge($this->em);
            }
        }

        return $this->render('@LumineAdmin/resource/show.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'entity' => $entity,
            'entityId' => $entityId,
            'fieldSections' => $fieldSections,
            'infolistSections' => $infolistSections,
            'values' => $values,
            'navigationGroups' => $this->resolveNavigation(),
            'relationManagers' => $relationManagers,
            'canEdit' => $canEdit,
            'canDelete' => $canDelete,
            'canReplicate' => $canReplicate,
            'modalActions' => $modalActions,
            'modalActionDisabled' => $modalActionDisabled,
            'actionBadges' => $actionBadges,
        ]);
    }

    public function edit(string $resourceSlug, int|string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'edit');

        $entity = $this->findEntityOrThrow($resource, $id);
        $this->denyConditionalAction($resource->configureActions()->get('edit'), $entity);
        $this->denyResourcePermission(AdminPermission::Edit, $resource, $entity);

        $fieldCollection = $resource->configureFields();
        $oldUploadFilenames = $this->snapshotFileFieldValues($fieldCollection, $entity);
        $form = $this->buildEntityForm($fieldCollection, $entity);
        $form->handleRequest($request);
        $hasShowAction = $resource->configureActions()->has('show');

        $entityId = $resource->getEntityIdentifier($entity);
        $editActions = $resource->configureActions();
        $canDelete = $editActions->has('delete')
            && (null === $editActions->get('delete')->getRequiredRole() || $this->isGranted($editActions->get('delete')->getRequiredRole()))
            && $this->isConditionalActionAvailable($editActions->get('delete'), $entity)
            && $this->isResourceGranted(AdminPermission::Delete, $resource, $entity);
        $canReplicate = $editActions->has('replicate')
            && (null === $editActions->get('replicate')->getRequiredRole() || $this->isGranted($editActions->get('replicate')->getRequiredRole()))
            && $this->isConditionalActionAvailable($editActions->get('replicate'), $entity)
            && $this->isResourceGranted(AdminPermission::Replicate, $resource, $entity);
        $rms = array_map(fn (string $class): AbstractRelationManager => new $class(), $resource->configureRelationManagers());
        foreach ($rms as $rm) {
            $this->getRelationAssociationMapping($resource, $rm);
        }
        $this->eagerLoadRelationships($entity, array_map(fn (AbstractRelationManager $rm): string => $rm->getRelationship(), $rms));
        $relationManagers = [];
        foreach ($rms as $rm) {
            $rows = $this->getRelatedEntities($entity, $rm->getRelationship());
            $relationManagers[] = [
                'manager'      => $rm,
                'relationship' => $rm->getRelationship(),
                'label'        => $rm->getLabel(),
                'fields'       => $rm->configureFields()->getListFields($this->sfSecurity),
                'actions'      => $rm->configureActions(),
                'rows'         => $rows,
            ];
        }

        $actionBadges = [];
        foreach ($resource->configureActions()->all() as $action) {
            if ($action instanceof BadgeCapableInterface && $action->hasBadge()) {
                $actionBadges[$action->getName()] = $action->resolveBadge($this->em);
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->finalizeFileUploads($form, $fieldCollection, $entity, $oldUploadFilenames);
            $dispatchUpdate = $this->shouldDispatch('update');
            if ($dispatchUpdate) {
                $beforeUpdate = new BeforeUpdate($entity, $resource);
                $this->eventDispatcher->dispatch($beforeUpdate);
                if ($beforeUpdate->isPropagationStopped()) {
                    return $this->render('@LumineAdmin/resource/edit.html.twig', [
                        'resource' => $resource,
                        'resources' => $this->registry->all(),
                        'form' => $form,
                        'entity' => $entity,
                        'entityId' => $entityId,
                        'fieldSections' => $this->buildFormSections($fieldCollection),
                        'navigationGroups' => $this->resolveNavigation(),
                        'redirectPath' => $this->getLocalRedirectPath($request),
                        'hasShowAction' => $hasShowAction,
                        'relationManagers' => $relationManagers,
                        'canDelete' => $canDelete,
                        'canReplicate' => $canReplicate,
                        'actionBadges' => $actionBadges,
                    ]);
                }
            }
            $this->em->flush();
            if ($dispatchUpdate) {
                $this->eventDispatcher->dispatch(new AfterUpdate($entity, $resource));
            }
            $this->addFlash('success', $this->translator->trans('flash.updated', ['%label%' => $this->translator->trans($resource->getLabel())], 'LumineAdminBundle'));

            if (($redirectPath = $this->getLocalRedirectPath($request)) !== null) {
                return $this->redirect($redirectPath);
            }

            $redirectToken = $request->request->getString('_redirect', 'list');
            return $this->resolvePostSubmitRedirect($redirectToken, $resourceSlug, $entity, $resource, $hasShowAction);
        }

        return $this->render('@LumineAdmin/resource/edit.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'form' => $form,
            'entity' => $entity,
            'entityId' => $entityId,
            'fieldSections' => $this->buildFormSections($fieldCollection),
            'navigationGroups' => $this->resolveNavigation(),
            'redirectPath' => $this->getLocalRedirectPath($request),
            'hasShowAction' => $hasShowAction,
            'relationManagers' => $relationManagers,
            'canDelete' => $canDelete,
            'canReplicate' => $canReplicate,
            'actionBadges' => $actionBadges,
        ]);
    }

    public function export(string $resourceSlug, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);

        $this->denyResourcePermission(AdminPermission::Export, $resource);

        $actions = $resource->configureActions();
        if (!$actions->has('export')) {
            throw $this->createAccessDeniedException('Action "export" is not configured for this resource.');
        }

        $action = $actions->get('export');
        if (!$action instanceof ExportAction) {
            throw new \LogicException(sprintf('Action "export" must be an instance of %s.', ExportAction::class));
        }

        $requiredRole = $action->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

        $this->denyConditionalAction($action);

        $format = $request->query->getString('format', 'csv');
        if (!$action->hasFormat($format)) {
            throw $this->createNotFoundException(sprintf('Export format "%s" is not allowed for this resource.', $format));
        }

        $allFields = $resource->configureFields();
        $fields = $allFields->getListFields($this->sfSecurity);
        $this->wireFieldTranslator($fields);

        $qb = $resource->buildFilteredQueryBuilder($this->em, $allFields, [
            'q' => $request->query->getString('q'),
            'sort' => $request->query->getString('sort'),
            'dir' => $request->query->getString('dir', 'ASC'),
            'filters' => $request->query->all('filters'),
            'showDeleted' => $request->query->getBoolean('showDeleted'),
            'tab' => $request->query->getString('tab'),
        ]);

        $headers = array_map(fn ($f) => $this->translator->trans($f->getLabel()), $fields);

        if ($format === 'xlsx') {
            if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
                throw new \Symfony\Component\HttpKernel\Exception\HttpException(
                    501,
                    'phpoffice/phpspreadsheet is not installed. Run: composer require phpoffice/phpspreadsheet'
                );
            }

            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            foreach ($headers as $col => $header) {
                $sheet->setCellValueExplicit([$col + 1, 1], $header, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }

            $rowIndex = 2;
            foreach ($qb->getQuery()->toIterable() as $entity) {
                $col = 1;
                foreach ($fields as $field) {
                    try {
                        $value = $this->accessor->getValue($entity, $field->getName());
                    } catch (\Throwable) {
                        $value = null;
                    }
                    $cellValue = $this->sanitizeExportCellValue(html_entity_decode(strip_tags($field->renderValue($value)), ENT_QUOTES | ENT_HTML5));
                    $sheet->setCellValueExplicit([$col, $rowIndex], $cellValue, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    ++$col;
                }
                $this->em->detach($entity);
                ++$rowIndex;
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $filename = sprintf('%s-%s.xlsx', $resource->getSlug(), date('Y-m-d'));

            $response = new StreamedResponse(static function () use ($writer): void {
                $writer->save('php://output');
            });
            $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename));
            $response->headers->set('Cache-Control', 'max-age=0');

            return $response;
        }

        $response = new StreamedResponse(function () use ($fields, $qb, $headers): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($qb->getQuery()->toIterable() as $entity) {
                $row = [];
                foreach ($fields as $field) {
                    try {
                        $value = $this->accessor->getValue($entity, $field->getName());
                    } catch (\Throwable) {
                        $value = null;
                    }
                    $row[] = $this->sanitizeExportCellValue(html_entity_decode(strip_tags($field->renderValue($value)), ENT_QUOTES | ENT_HTML5));
                }
                fputcsv($handle, $row);
                $this->em->detach($entity);
            }
            fclose($handle);
        });

        $filename = sprintf('%s-%s.csv', $resource->getSlug(), date('Y-m-d'));
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename));

        return $response;
    }

    private function sanitizeExportCellValue(string $value): string
    {
        if ($value === '') {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@'], true) ? '\'' . $value : $value;
    }

    /** @param iterable<FieldInterface> $fields */
    private function wireFieldTranslator(iterable $fields): void
    {
        foreach ($fields as $field) {
            if ($field instanceof BooleanField || $field instanceof ChoiceField) {
                $field->withTranslator($this->translator);
            }
        }
    }

    public function import(string $resourceSlug, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $actions = $resource->configureActions();

        if (!$actions->has('import')) {
            throw $this->createAccessDeniedException('Action "import" is not configured for this resource.');
        }

        $this->denyResourcePermission(AdminPermission::Import, $resource);

        $action = $actions->get('import');
        if (!$action instanceof \Sensiolabs\LumineAdminBundle\Action\ImportAction) {
            throw new \LogicException(sprintf('Action "import" must be an instance of %s.', \Sensiolabs\LumineAdminBundle\Action\ImportAction::class));
        }

        $requiredRole = $action->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

        $this->denyConditionalAction($action);

        $importAction = $action;
        $results = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('import_' . $resourceSlug, $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $file = $request->files->get('csv_file');
            $allowedMimeTypes = ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'];
            if ($file !== null && $file->isValid() && \in_array($file->getMimeType(), $allowedMimeTypes, true)) {
                $results = $this->processCsvImport($importAction, $file->getPathname());
                if ($results['success'] > 0) {
                    $this->addFlash('success', $this->translator->trans(
                        'flash.import_done',
                        ['%count%' => $results['success']],
                        'LumineAdminBundle'
                    ));
                }
            } else {
                $results = ['total' => 0, 'success' => 0, 'errors' => [[
                    'line' => null,
                    'message' => new TranslatableMessage('import.error.invalid_file', domain: 'LumineAdminBundle'),
                ]]];
            }
        }

        return $this->render('@LumineAdmin/resource/import.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'results' => $results,
            'navigationGroups' => $this->resolveNavigation(),
        ]);
    }

    /**
     * @return array{
     *     total: int,
     *     success: int,
     *     errors: list<array{line: int|null, message: string|TranslatableInterface}>
     * }
     */
    private function processCsvImport(\Sensiolabs\LumineAdminBundle\Action\ImportAction $importAction, string $filePath): array
    {
        $results = ['total' => 0, 'success' => 0, 'errors' => []];
        $columns = $importAction->getColumns();
        $handler = $importAction->getHandler();

        if ($handler === null || $columns === []) {
            $results['errors'][] = [
                'line' => null,
                'message' => new TranslatableMessage('import.error.invalid_configuration', domain: 'LumineAdminBundle'),
            ];
            return $results;
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            $results['errors'][] = [
                'line' => null,
                'message' => new TranslatableMessage('import.error.open_file', domain: 'LumineAdminBundle'),
            ];
            return $results;
        }

        $maxErrors = 100;
        $extraErrorCount = 0;
        $addError = function (string|TranslatableInterface $message, ?int $line = null) use (&$results, &$extraErrorCount, $maxErrors): void {
            if (count($results['errors']) < $maxErrors) {
                $results['errors'][] = ['line' => $line, 'message' => $message];
            } else {
                ++$extraErrorCount;
            }
        };

        try {
            fgetcsv($handle, length: 65536); // skip header row
            $lineNumber = 1;
            $pendingInBatch = 0;
            $chunkSize = $importAction->getChunkSize();
            $columnCount = count($columns);
            $aborted = false;

            while (!$aborted && ($row = fgetcsv($handle, length: 65536)) !== false) {
                ++$lineNumber;
                ++$results['total'];

                $mapped = array_combine($columns, array_slice(array_pad($row, $columnCount, ''), 0, $columnCount));

                try {
                    $error = $handler($mapped, $this->em);
                    if ($error !== null) {
                        if (!\is_string($error) && !$error instanceof TranslatableInterface) {
                            throw new \UnexpectedValueException(sprintf('Import handlers must return null, a string, or an instance of %s; %s returned.', TranslatableInterface::class, get_debug_type($error)));
                        }
                        $addError($error, $lineNumber);
                    } else {
                        ++$pendingInBatch;
                        if ($pendingInBatch >= $chunkSize) {
                            try {
                                $this->em->flush();
                                $results['success'] += $pendingInBatch;
                            } catch (\Exception $e) {
                                $addError(new TranslatableMessage('import.error.batch_flush_failed', [
                                    '%line%' => $lineNumber,
                                    '%message%' => $e->getMessage(),
                                ], 'LumineAdminBundle'));
                                $aborted = true;
                            }
                            $pendingInBatch = 0;
                        }
                    }
                } catch (\Exception $e) {
                    $addError($e->getMessage(), $lineNumber);
                }
            }

            if (!$aborted && $pendingInBatch > 0) {
                try {
                    $this->em->flush();
                    $results['success'] += $pendingInBatch;
                } catch (\Exception $e) {
                    $addError(new TranslatableMessage('import.error.final_flush_failed', [
                        '%message%' => $e->getMessage(),
                    ], 'LumineAdminBundle'));
                }
            }
        } finally {
            fclose($handle);
        }

        if ($extraErrorCount > 0) {
            $results['errors'][] = [
                'line' => null,
                'message' => new TranslatableMessage('import.error.more_errors', [
                    '%count%' => $extraErrorCount,
                ], 'LumineAdminBundle'),
            ];
        }

        return $results;
    }

    public function bulkAction(string $resourceSlug, string $action, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $bulkActions = $resource->configureBulkActions();

        if (!$bulkActions->has($action)) {
            throw $this->createNotFoundException(sprintf('Bulk action "%s" not found.', $action));
        }

        $bulkAction = $bulkActions->get($action);

        $requiredRole = $bulkAction->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

        if ($bulkAction instanceof BulkDeleteAction) {
            $this->denyResourcePermission(AdminPermission::Delete, $resource);

            $actions = $resource->configureActions();
            if ($actions->has('delete')) {
                $deleteRequiredRole = $actions->get('delete')->getRequiredRole();
                if ($deleteRequiredRole !== null) {
                    $this->denyAccessUnlessGranted($deleteRequiredRole);
                }
            }
        }

        if ($bulkAction instanceof BulkForceDeleteAction) {
            if (!$resource->isSoftDeletable()) {
                throw $this->createNotFoundException('This resource does not support soft delete.');
            }
            $this->denyResourcePermission(AdminPermission::ForceDelete, $resource);
            $actions = $resource->configureActions();
            if ($actions->has('force_delete')) {
                $forceDeleteRequiredRole = $actions->get('force_delete')->getRequiredRole();
                if ($forceDeleteRequiredRole !== null) {
                    $this->denyAccessUnlessGranted($forceDeleteRequiredRole);
                }
            }
        }

        if (!$this->isCsrfTokenValid('bulk_' . $resourceSlug . '_' . $action, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $ids = array_filter($request->request->all('ids'));
        $records = array_values(array_filter(array_map(
            fn (string $id): ?object => $resource->findDataItem($this->em, $id),
            $ids,
        )));
        $this->denyConditionalAction($bulkAction, $records);
        if ($bulkAction instanceof BulkDeleteAction) {
            $ids = array_values(array_filter($ids, function (string $id) use ($resource): bool {
                $record = $resource->findDataItem($this->em, $id);

                return $record !== null && $this->isResourceGranted(AdminPermission::Delete, $resource, $record);
            }));
        }
        if ($bulkAction instanceof BulkForceDeleteAction) {
            $ids = array_values(array_filter($ids, function (string $id) use ($resource): bool {
                $record = $resource->findDataItem($this->em, $id);

                return $record !== null && $this->isResourceGranted(AdminPermission::ForceDelete, $resource, $record);
            }));
        }
        try {
            $this->executeInTransaction(fn () => $bulkAction->execute($ids, $this->em, $resource));
        } catch (ActionInterruptedException $e) {
            $this->addFlash('error', $this->translateActionInterruption($e));

            return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            if (!$bulkAction instanceof LifecycleActionInterface) {
                throw $e;
            }

            $this->addFlash('error', $this->translator->trans('flash.bulk_action_error', [], 'LumineAdminBundle'));

            return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
        }

        $this->addFlash('success', $this->translator->trans('flash.bulk_done', [], 'LumineAdminBundle'));

        return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
    }

    public function delete(string $resourceSlug, int|string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $this->denyUnauthorizedAction($resource, 'delete');

        if (!$this->isCsrfTokenValid('delete.' . $resourceSlug . '.' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entity = $this->findEntityOrThrow($resource, $id);
        $this->denyConditionalAction($resource->configureActions()->get('delete'), $entity);
        $this->denyResourcePermission(AdminPermission::Delete, $resource, $entity);

        $dispatchDelete = $this->shouldDispatch('delete');
        if ($dispatchDelete) {
            $beforeDelete = new BeforeDelete($entity, $resource);
            $this->eventDispatcher->dispatch($beforeDelete);
            if ($beforeDelete->isPropagationStopped()) {
                return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
            }
        }

        if ($resource->isSoftDeletable()) {
            $resource->softDelete($entity);
            $this->em->flush();
            if ($dispatchDelete) {
                $this->eventDispatcher->dispatch(new AfterDelete($entity, $resource));
            }
            $this->addFlash('success', $this->translator->trans('flash.soft_deleted', [], 'LumineAdminBundle'));
        } else {
            $this->em->remove($entity);
            $this->em->flush();
            if ($dispatchDelete) {
                $this->eventDispatcher->dispatch(new AfterDelete($entity, $resource));
            }
            $this->addFlash('success', $this->translator->trans('flash.deleted', [], 'LumineAdminBundle'));
        }

        return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
    }

    public function restore(string $resourceSlug, int|string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);

        if (!$resource->isSoftDeletable()) {
            throw $this->createNotFoundException('This resource does not support soft delete.');
        }

        $actions = $resource->configureActions();
        if (!$actions->has('delete')) {
            throw $this->createAccessDeniedException('Action "delete" is not configured for this resource.');
        }

        $requiredRole = $actions->get('delete')->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

        if (!$this->isCsrfTokenValid('restore.' . $resourceSlug . '.' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entity = $this->findEntityOrThrow($resource, $id);
        $this->denyConditionalAction($actions->get('delete'), $entity);
        $this->denyResourcePermission(AdminPermission::Restore, $resource, $entity);
        $resource->restore($entity);
        $this->em->flush();
        $this->addFlash('success', $this->translator->trans('flash.restored', [], 'LumineAdminBundle'));

        return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
    }

    public function forceDelete(string $resourceSlug, int|string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        if (!$resource->isSoftDeletable()) {
            throw $this->createNotFoundException('This resource does not support soft delete.');
        }

        $actions = $resource->configureActions();
        if (!$actions->has('force_delete')) {
            throw $this->createAccessDeniedException('Action "force_delete" is not configured for this resource.');
        }

        $requiredRole = $actions->get('force_delete')->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

        $this->denyResourcePermission(AdminPermission::ForceDelete, $resource);

        if (!$this->isCsrfTokenValid('force_delete.' . $resourceSlug . '.' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entity = $this->findEntityOrThrow($resource, $id);

        if (!$resource->isEntityDeleted($entity)) {
            throw $this->createNotFoundException('This entity is not soft-deleted and cannot be force-deleted.');
        }

        $this->denyConditionalAction($actions->get('force_delete'), $entity);
        $this->denyResourcePermission(AdminPermission::ForceDelete, $resource, $entity);

        $this->em->remove($entity);
        $this->em->flush();

        $this->addFlash('success', $this->translator->trans('flash.force_deleted', [], 'LumineAdminBundle'));

        return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
    }

    public function replicate(string $resourceSlug, int|string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);

        $actions = $resource->configureActions();
        if (!$actions->has('replicate')) {
            throw $this->createAccessDeniedException('Action "replicate" is not configured for this resource.');
        }

        $requiredRole = $actions->get('replicate')->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

        if (!$this->isCsrfTokenValid('replicate.' . $resourceSlug . '.' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entity = $this->findEntityOrThrow($resource, $id);
        $this->denyConditionalAction($actions->get('replicate'), $entity);
        $this->denyResourcePermission(AdminPermission::Replicate, $resource, $entity);

        $clone = clone $entity;

        $meta = $this->em->getClassMetadata($entity::class);
        foreach ($meta->getIdentifierFieldNames() as $idField) {
            $meta->setFieldValue($clone, $idField, null);
        }

        $allowedRelations = $resource->configureReplicateFields();
        foreach ($meta->getAssociationMappings() as $fieldName => $mapping) {
            $isOwning = is_array($mapping) ? ($mapping['isOwningSide'] ?? true) : (method_exists($mapping, 'isOwningSide') ? $mapping->isOwningSide() : true);
            if (!$isOwning && !in_array($fieldName, $allowedRelations, true)) {
                $meta->setFieldValue($clone, $fieldName, new \Doctrine\Common\Collections\ArrayCollection());
            }
        }

        $dispatchReplicate = $this->shouldDispatch('replicate');
        if ($dispatchReplicate) {
            $beforeReplicate = new BeforeReplicate($entity, $clone, $resource);
            $this->eventDispatcher->dispatch($beforeReplicate);
            if ($beforeReplicate->isPropagationStopped()) {
                return $this->redirectToRoute('admin_resource_edit', ['resourceSlug' => $resourceSlug, 'id' => $id]);
            }
        }

        $this->em->persist($clone);
        $this->em->flush();

        if ($dispatchReplicate) {
            $this->eventDispatcher->dispatch(new AfterReplicate($entity, $clone, $resource));
        }

        $this->addFlash('success', $this->translator->trans(
            'flash.replicated',
            ['%label%' => $this->translator->trans($resource->getLabel())],
            'LumineAdminBundle'
        ));

        $cloneId = $resource->getEntityIdentifier($clone);

        return $this->redirectToRoute('admin_resource_edit', ['resourceSlug' => $resourceSlug, 'id' => $cloneId]);
    }

    public function relationList(string $resourceSlug, int|string $id, string $relationship, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $parent = $this->findEntityOrThrow($resource, $id);
        $rm = $this->resolveRelationManager($resource, $relationship);

        if (!$rm->hasDedicatedPage()) {
            throw $this->createNotFoundException();
        }

        $this->getRelationAssociationMapping($resource, $rm);
        $this->denyResourcePermission(AdminPermission::View, $resource, $parent);

        $rows = $this->getRelatedEntities($parent, $rm->getRelationship());
        $page = max(1, $request->query->getInt('page', 1));
        $perPage = 20;
        $allRows = is_array($rows) ? $rows : iterator_to_array($rows);
        $total = count($allRows);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $pagedRows = array_slice($allRows, ($page - 1) * $perPage, $perPage);

        $actions = $rm->configureActions();

        return $this->render('@LumineAdmin/relation/list.html.twig', [
            'resource' => $resource,
            'resources' => $this->registry->all(),
            'navigationGroups' => $this->resolveNavigation(),
            'parent' => $parent,
            'entityId' => $id,
            'relationManager' => $rm,
            'relationship' => $relationship,
            'label' => $rm->getLabel(),
            'fields' => $rm->configureFields()->getListFields($this->sfSecurity),
            'actions' => $actions,
            'rows' => $pagedRows,
            'page' => $page,
            'pageCount' => $pageCount,
            'total' => $total,
        ]);
    }

    public function relationNew(string $resourceSlug, int|string $id, string $relationship, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $parent = $this->findEntityOrThrow($resource, $id);
        $rm = $this->resolveRelationManager($resource, $relationship);
        $this->denyUnauthorizedRelationAction($rm, 'create', $resource, $parent);
        $assoc = $this->getRelationAssociationMapping($resource, $rm);

        $relatedClass = $rm->getRelatedEntityClass($this->em, $parent);
        $child = new $relatedClass();

        $mappedBy = $this->getAssociationOption($assoc, 'mappedBy');
        if ($mappedBy !== null) {
            $rmFields = $rm->configureFields();
            if ($rmFields->has($mappedBy)) {
                throw new \LogicException(sprintf(
                    'RelationManager "%s" must not expose the mapped-by field "%s" in configureFields().',
                    $rm::class,
                    $mappedBy
                ));
            }
            $this->accessor->setValue($child, $mappedBy, $parent);
        } else {
            $rmFields = $rm->configureFields();
        }

        $parentCollection = $this->accessor->getValue($parent, $relationship);
        if ($parentCollection instanceof \Doctrine\Common\Collections\Collection) {
            $parentCollection->add($child);
        }

        $rm->initializeNewEntity($child, $parent, $this->getUser());

        $form = $this->buildEntityForm($rmFields, $child);
        $form->handleRequest($request);

        $returnPage = $request->query->getString('returnPage', 'show');

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($child);
            $this->em->flush();
            $this->addFlash('success', $this->translator->trans('flash.relation_created', [], 'LumineAdminBundle'));

            if ($returnPage === 'edit') {
                return $this->redirectToRoute('admin_resource_edit', ['resourceSlug' => $resourceSlug, 'id' => $id, '_fragment' => 'relation-' . $relationship]);
            }

            return $this->redirectToRoute('admin_resource_show', ['resourceSlug' => $resourceSlug, 'id' => $id, '_fragment' => 'relation-' . $relationship]);
        }

        return $this->render('@LumineAdmin/relation/form.html.twig', [
            'resource'        => $resource,
            'resources'       => $this->registry->all(),
            'navigationGroups' => $this->resolveNavigation(),
            'parent'          => $parent,
            'relationManager' => $rm,
            'relationship'    => $relationship,
            'form'            => $form,
            'fieldSections'   => $this->buildFormSections($rmFields),
            'mode'            => 'new',
            'returnPage'      => $returnPage,
        ]);
    }

    public function relationEdit(string $resourceSlug, int|string $id, string $relationship, int|string $relId, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $parent = $this->findEntityOrThrow($resource, $id);
        $rm = $this->resolveRelationManager($resource, $relationship);
        $this->denyUnauthorizedRelationAction($rm, 'edit', $resource, $parent);

        $relatedClass = $rm->getRelatedEntityClass($this->em, $parent);
        $child = $this->em->getRepository($relatedClass)->find($relId)
            ?? throw $this->createNotFoundException();

        $this->assertChildBelongsToParent($resource, $rm, $child, $parent);

        $rmFields = $rm->configureFields();
        $form = $this->buildEntityForm($rmFields, $child);
        $form->handleRequest($request);

        $returnPage = $request->query->getString('returnPage', 'show');

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', $this->translator->trans('flash.relation_updated', [], 'LumineAdminBundle'));

            if ($returnPage === 'edit') {
                return $this->redirectToRoute('admin_resource_edit', ['resourceSlug' => $resourceSlug, 'id' => $id, '_fragment' => 'relation-' . $relationship]);
            }

            return $this->redirectToRoute('admin_resource_show', ['resourceSlug' => $resourceSlug, 'id' => $id, '_fragment' => 'relation-' . $relationship]);
        }

        return $this->render('@LumineAdmin/relation/form.html.twig', [
            'resource'        => $resource,
            'resources'       => $this->registry->all(),
            'navigationGroups' => $this->resolveNavigation(),
            'parent'          => $parent,
            'relationManager' => $rm,
            'relationship'    => $relationship,
            'form'            => $form,
            'fieldSections'   => $this->buildFormSections($rmFields),
            'mode'            => 'edit',
            'child'           => $child,
            'relId'           => $relId,
            'returnPage'      => $returnPage,
        ]);
    }

    public function relationDelete(string $resourceSlug, int|string $id, string $relationship, int|string $relId, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $parent = $this->findEntityOrThrow($resource, $id);
        $rm = $this->resolveRelationManager($resource, $relationship);
        $this->denyUnauthorizedRelationAction($rm, 'delete', $resource, $parent);

        $relatedClass = $rm->getRelatedEntityClass($this->em, $parent);
        $child = $this->em->getRepository($relatedClass)->find($relId)
            ?? throw $this->createNotFoundException();

        $this->assertChildBelongsToParent($resource, $rm, $child, $parent);

        if (!$this->isCsrfTokenValid('relation_delete.' . $resourceSlug . '.' . $relationship . '.' . $relId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $this->em->remove($child);
        $this->em->flush();
        $this->addFlash('success', $this->translator->trans('flash.relation_deleted', [], 'LumineAdminBundle'));

        $returnPage = $request->query->getString('returnPage', 'show');
        if ($returnPage === 'edit') {
            return $this->redirectToRoute('admin_resource_edit', ['resourceSlug' => $resourceSlug, 'id' => $id]);
        }

        return $this->redirectToRoute('admin_resource_show', ['resourceSlug' => $resourceSlug, 'id' => $id]);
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

        $permission = match($actionName) {
            'create'        => AdminPermission::Create,
            'edit'          => AdminPermission::Edit,
            'delete'        => AdminPermission::Delete,
            'show'          => AdminPermission::View,
            'force_delete'  => AdminPermission::ForceDelete,
        };
        $this->denyResourcePermission($permission, $resource);

        $requiredRole = $actions->get($actionName)->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

        if ('create' === $actionName) {
            $this->denyConditionalAction($actions->get($actionName));
        }
    }

    private function denyConditionalAction(object $action, mixed $subject = null): void
    {
        if (!$this->isConditionalActionAvailable($action, $subject)) {
            throw $this->createAccessDeniedException(sprintf('Action "%s" is not available in the current state.', $action->getName()));
        }
    }

    private function isConditionalActionAvailable(object $action, mixed $subject = null): bool
    {
        return !$action instanceof ConditionalActionInterface
            || ($action->isVisible($subject) && !$action->isDisabled($subject));
    }

    private function denyUnauthorizedRelationAction(
        AbstractRelationManager $rm,
        string $actionName,
        AbstractResource $resource,
        object $parent,
    ): void {
        $this->denyResourcePermission(AdminPermission::Edit, $resource, $parent);

        $actions = $rm->configureActions();

        if (!$actions->has($actionName)) {
            throw $this->createAccessDeniedException(
                sprintf('Action "%s" is not configured for this relation manager.', $actionName)
            );
        }

        $requiredRole = $actions->get($actionName)->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

    }

    private function resolveRelationManager(AbstractResource $resource, string $relationship): AbstractRelationManager
    {
        foreach ($resource->configureRelationManagers() as $rmClass) {
            $rm = new $rmClass();
            if ($rm->getRelationship() === $relationship) {
                return $rm;
            }
        }

        throw $this->createNotFoundException(sprintf('Relation manager "%s" not found.', $relationship));
    }

    private function assertChildBelongsToParent(AbstractResource $resource, AbstractRelationManager $rm, object $child, object $parent): void
    {
        $assoc = $this->getRelationAssociationMapping($resource, $rm);

        $mappedBy = $this->getAssociationOption($assoc, 'mappedBy');
        if ($mappedBy !== null && !$this->associationValueContainsParent($this->accessor->getValue($child, $mappedBy), $parent)) {
            throw $this->createNotFoundException();
        }

        $inversedBy = $this->getAssociationOption($assoc, 'inversedBy');
        if ($inversedBy !== null && !$this->associationValueContainsParent($this->accessor->getValue($child, $inversedBy), $parent)) {
            throw $this->createNotFoundException();
        }
    }

    private function getRelationAssociationMapping(AbstractResource $resource, AbstractRelationManager $rm): mixed
    {
        $relationship = $rm->getRelationship();
        $metadata = $this->em->getClassMetadata($resource->getEntityClass());

        if (!$metadata->hasAssociation($relationship)) {
            throw new \LogicException(sprintf(
                'RelationManager "%s" references unknown association "%s" on "%s".',
                $rm::class,
                $relationship,
                $resource->getEntityClass(),
            ));
        }

        return $metadata->getAssociationMapping($relationship);
    }

    private function getAssociationOption(mixed $associationMapping, string $option): mixed
    {
        if (is_array($associationMapping)) {
            return $associationMapping[$option] ?? null;
        }

        return $associationMapping->{$option} ?? null;
    }

    private function associationValueContainsParent(mixed $value, object $parent): bool
    {
        if ($value instanceof \Doctrine\Common\Collections\Collection) {
            return $value->contains($parent);
        }

        if (is_iterable($value)) {
            foreach ($value as $item) {
                if ($item === $parent) {
                    return true;
                }
            }

            return false;
        }

        return $value === $parent;
    }

    private function eagerLoadRelationships(object $entity, array $relationships): void
    {
        if ([] === $relationships) {
            return;
        }

        $class = $this->em->getClassMetadata($entity::class)->getName();
        $qb = $this->em->createQueryBuilder()
            ->select('e')
            ->from($class, 'e')
            ->where('e = :entity')
            ->setParameter('entity', $entity);

        foreach ($relationships as $relationship) {
            $qb->addSelect($relationship)
               ->leftJoin('e.'.$relationship, $relationship);
        }

        $qb->getQuery()->getResult();
    }

    private function getRelatedEntities(object $parentEntity, string $relationship): iterable
    {
        $value = $this->accessor->getValue($parentEntity, $relationship);
        if ($value instanceof \Doctrine\Common\Collections\Collection) {
            return $value->toArray();
        }

        return is_iterable($value) ? $value : [];
    }

    private ?array $resolvedNavigation = null;

    /**
     * Resolves DashboardFilter options into plain arrays for Twig rendering.
     * BackedEnum class-strings are expanded to [value => label] maps.
     *
     * @param \Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilter[] $filterDefinitions
     * @return array<string, array<string, string>>
     */
    private function resolveFilterOptions(array $filterDefinitions): array
    {
        $resolved = [];
        foreach ($filterDefinitions as $filter) {
            $options = $filter->getOptions();
            if (is_string($options) && enum_exists($options)) {
                /** @var class-string<\BackedEnum> $options */
                $map = [];
                foreach ($options::cases() as $case) {
                    $map[$case->value] = method_exists($case, 'label') ? $case->label() : $case->name;
                }
                $resolved[$filter->getName()] = $map;
            } elseif ($options instanceof \Closure) {
                $result = $options($this->em);
                $resolved[$filter->getName()] = is_array($result) ? $result : [];
            } elseif (is_array($options)) {
                $resolved[$filter->getName()] = $options;
            } else {
                $resolved[$filter->getName()] = [];
            }
        }
        return $resolved;
    }

    private function resolveNavigation(): array
    {
        return $this->resolvedNavigation ??= $this->computeNavigation();
    }

    private function computeNavigation(): array
    {
        $navigableResources = $this->getNavigableResources();
        $navigableSlugs = array_fill_keys(
            array_map(fn (AbstractResource $resource): string => $resource->getSlug(), $navigableResources),
            true,
        );

        $dashboard = $this->dashboardRegistry->get();
        if ($dashboard !== null) {
            $items = $dashboard->configureNavigation();
            if ($items !== []) {
                $resolved = [];
                $groupedSlugs = [];
                $hasGroup = false;

                foreach ($items as $item) {
                    if ($item instanceof NavigationGroup) {
                        $hasGroup = true;
                        $resources = array_values(array_filter(
                            array_map(
                                fn (string $class) => $this->registry->getByClass($class),
                                array_unique($item->getResourceClasses())
                            ),
                            fn (?AbstractResource $resource): bool => $resource !== null && isset($navigableSlugs[$resource->getSlug()]),
                        ));
                        $uniqueResources = [];
                        foreach ($resources as $resource) {
                            if (!isset($groupedSlugs[$resource->getSlug()])) {
                                $groupedSlugs[$resource->getSlug()] = true;
                                $uniqueResources[] = $resource;
                            }
                        }
                        if ($uniqueResources !== []) {
                            $resolved[] = ['type' => 'group', 'label' => $item->getLabel(), 'icon' => $item->getIcon(), 'resources' => array_map(
                                fn (AbstractResource $r) => ['resource' => $r, 'badge' => $r->resolveBadge($this->em), 'badgeColor' => $r->resolveBadgeColor()],
                                $uniqueResources,
                            )];
                        }
                    } elseif ($item instanceof NavigationLink) {
                        $resolved[] = ['type' => 'link', 'label' => $item->getLabel(), 'url' => $item->getUrl()];
                    } elseif ($item instanceof NavigationSeparator) {
                        $resolved[] = ['type' => 'separator'];
                    }
                }

                if ($hasGroup) {
                    $ungrouped = array_values(array_filter(
                        $navigableResources,
                        fn (AbstractResource $r) => !isset($groupedSlugs[$r->getSlug()])
                    ));

                    if ($ungrouped !== []) {
                        $resolved[] = ['type' => 'group', 'label' => '', 'icon' => '', 'resources' => array_map(
                            fn (AbstractResource $r) => ['resource' => $r, 'badge' => $r->resolveBadge($this->em), 'badgeColor' => $r->resolveBadgeColor()],
                            $ungrouped,
                        )];
                    }
                }

                return $this->addPagesToNavigation($resolved);
            }
        }

        return $this->addPagesToNavigation([['type' => 'group', 'label' => '', 'icon' => '', 'resources' => array_map(
            fn (AbstractResource $r) => ['resource' => $r, 'badge' => $r->resolveBadge($this->em), 'badgeColor' => $r->resolveBadgeColor()],
            $navigableResources,
        )]]);
    }

    /**
     * @param list<array<string, mixed>> $navigation
     *
     * @return list<array<string, mixed>>
     */
    private function addPagesToNavigation(array $navigation): array
    {
        foreach ($this->pageRegistry->all() as $page) {
            if (!$this->isPageGranted($page)) {
                continue;
            }

            $groupIndex = null;
            foreach ($navigation as $index => $item) {
                if ('group' === ($item['type'] ?? null) && $item['label'] === $page->getGroup()) {
                    $groupIndex = $index;
                    break;
                }
            }

            if (null === $groupIndex) {
                $navigation[] = [
                    'type' => 'group',
                    'label' => $page->getGroup(),
                    'icon' => '',
                    'resources' => [],
                    'pages' => [],
                ];
                $groupIndex = array_key_last($navigation);
            }

            $navigation[$groupIndex]['pages'] ??= [];
            $navigation[$groupIndex]['pages'][] = $page;
        }

        return $navigation;
    }

    private function isPageGranted(AbstractAdminPage $page): bool
    {
        return null === $page->getRole() || $this->sfSecurity->isGranted($page->getRole());
    }

    /** @return list<AbstractResource> */
    private function getNavigableResources(): array
    {
        return array_values(array_filter(
            $this->registry->all(),
            fn (AbstractResource $resource): bool => $this->isResourceGranted(AdminPermission::List, $resource),
        ));
    }

    private function isResourceGranted(AdminPermission $permission, AbstractResource $resource, ?object $record = null): bool
    {
        return $this->sfSecurity->isGranted(
            $permission->value,
            new AdminAuthorizationSubject($resource, $record),
        );
    }

    private function denyResourcePermission(AdminPermission $permission, AbstractResource $resource, ?object $record = null): void
    {
        if (!$this->isResourceGranted($permission, $resource, $record)) {
            throw $this->createAccessDeniedException(sprintf(
                'Access denied for admin permission "%s" on resource "%s".',
                $permission->value,
                $resource->getSlug(),
            ));
        }
    }

    private function buildFormSections(FieldCollection $collection): array
    {
        return $this->buildSections(
            $collection,
            fn (FieldInterface $f) => $f->isShownOnForm() && !$f->isHidden($this->sfSecurity),
        );
    }

    private function buildDetailSections(FieldCollection $collection): array
    {
        return $this->buildSections(
            $collection,
            fn (FieldInterface $f) => $f->isShownOnDetail() && !$f->isHidden($this->sfSecurity),
        );
    }

    /**
     * @return list<array{type: 'section'|'entry', section?: InfolistSection, entries?: list<array<string, mixed>>, entry?: array<string, mixed>}>
     */
    private function buildInfolistSections(Infolist $infolist, object $record): array
    {
        $sections = [];
        foreach ($infolist as $item) {
            if ($item instanceof InfolistSection) {
                $sections[] = [
                    'type' => 'section',
                    'section' => $item,
                    'entries' => array_map(
                        fn (EntryInterface $entry): array => $this->buildInfolistEntry($entry, $record),
                        $item->getEntries(),
                    ),
                ];
            } elseif ($item instanceof EntryInterface) {
                $sections[] = ['type' => 'entry', 'entry' => $this->buildInfolistEntry($item, $record)];
            }
        }

        return $sections;
    }

    /** @return array<string, mixed> */
    private function buildInfolistEntry(EntryInterface $entry, object $record): array
    {
        $state = $entry->resolveState($record, $this->accessor);
        $data = [
            'entry' => $entry,
            'state' => $this->normalizeInfolistState($state),
            'empty' => null === $state || '' === $state || [] === $state,
            'type' => 'text',
        ];

        if ($entry instanceof BadgeEntry) {
            $data['type'] = 'badge';
            $data['color'] = $entry->resolveColor($state);
        } elseif ($entry instanceof IconEntry) {
            $data['type'] = 'icon';
            $data['icon'] = $entry->resolveIcon($state);
            $data['color'] = $entry->resolveColor($state);
        } elseif ($entry instanceof ImageEntry) {
            $data['type'] = 'image';
            $data['url'] = $entry->resolveUrl($state, $record);
            $data['alt'] = $entry->resolveAlt($state, $record);
            $data['width'] = $entry->getWidth();
            $data['height'] = $entry->getHeight();
            $data['empty'] = null === $data['url'];
        } elseif ($entry instanceof MediaEntry) {
            $data['type'] = 'media';
            $data['url'] = $entry->resolveUrl($state, $record);
            $data['mediaType'] = $entry->getType();
            $data['empty'] = null === $data['url'];
        } elseif ($entry instanceof RichTextEntry) {
            $data['type'] = 'rich_text';
        } elseif ($entry instanceof KeyValueEntry) {
            $data['type'] = 'key_value';
            $data['pairs'] = $entry->pairs($state);
            $data['empty'] = [] === $data['pairs'];
        } elseif ($entry instanceof RepeatableEntry) {
            $data['type'] = 'repeatable';
            $data['rows'] = $this->buildInfolistRows($entry->items($state), $entry->getSchema());
            $data['empty'] = [] === $data['rows'];
        } elseif ($entry instanceof TableEntry) {
            $data['type'] = 'table';
            $data['columns'] = $entry->getColumns();
            $data['rows'] = $this->buildInfolistRows($entry->rows($state), $entry->getColumns());
            $data['empty'] = [] === $data['rows'];
        }

        return $data;
    }

    private function normalizeInfolistState(mixed $state): mixed
    {
        return match (true) {
            $state instanceof \BackedEnum => $state->value,
            $state instanceof \UnitEnum => $state->name,
            $state instanceof \DateTimeInterface => $state->format('Y-m-d H:i'),
            $state instanceof \Stringable => (string) $state,
            \is_bool($state) => $state ? 'true' : 'false',
            default => $state,
        };
    }

    /**
     * @param list<mixed> $rows
     * @param list<EntryInterface> $entries
     * @return list<list<array<string, mixed>>>
     */
    private function buildInfolistRows(array $rows, array $entries): array
    {
        return array_map(function (mixed $row) use ($entries): array {
            $record = match (true) {
                \is_object($row) => $row,
                \is_array($row) => (object) $row,
                default => (object) ['value' => $row],
            };

            return array_map(
                fn (EntryInterface $entry): array => $this->buildInfolistEntry($entry, $record),
                $entries,
            );
        }, $rows);
    }

    /**
     * @param callable(FieldInterface): bool $fieldFilter
     * @return list<array{type: string, section?: Section, tabs?: Tabs, wizard?: Wizard, fields?: FieldInterface[], tabsData?: array<array{tab: \Sensiolabs\LumineAdminBundle\Field\Tab, fields: FieldInterface[]}>, stepsData?: array<array{step: \Sensiolabs\LumineAdminBundle\Field\Step, fields: FieldInterface[]}>, field?: FieldInterface}>
     */
    private function buildSections(FieldCollection $collection, callable $fieldFilter): array
    {
        $sections = [];
        foreach ($collection as $item) {
            if ($item instanceof Section) {
                $visible = array_values(array_filter($item->getFields(), $fieldFilter));
                if ($visible !== []) {
                    $sections[] = ['type' => 'section', 'section' => $item, 'fields' => $visible];
                }
            } elseif ($item instanceof Tabs) {
                $tabsData = [];
                foreach ($item->getTabs() as $tab) {
                    $visible = array_values(array_filter($tab->getFields(), $fieldFilter));
                    if ($visible !== []) {
                        $tabsData[] = ['tab' => $tab, 'fields' => $visible];
                    }
                }
                if ($tabsData !== []) {
                    $sections[] = ['type' => 'tabs', 'tabs' => $item, 'tabsData' => $tabsData];
                }
            } elseif ($item instanceof Wizard) {
                $stepsData = [];
                foreach ($item->getSteps() as $step) {
                    $visible = array_values(array_filter($step->getFields(), $fieldFilter));
                    if ($visible !== []) {
                        $stepsData[] = ['step' => $step, 'fields' => $visible];
                    }
                }
                if ($stepsData !== []) {
                    $sections[] = ['type' => 'wizard', 'wizard' => $item, 'stepsData' => $stepsData];
                }
            } elseif ($item instanceof Callout) {
                $sections[] = ['type' => 'callout', 'callout' => $item];
            } elseif ($item instanceof FieldInterface && $fieldFilter($item)) {
                $sections[] = ['type' => 'field', 'field' => $item];
            }
        }

        return $sections;
    }

    public function modalCrudForm(string $resourceSlug, string $action, Request $request, int|string|null $id = null): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);

        if ($action === 'create') {
            $this->denyUnauthorizedAction($resource, 'create');
            $entityClass = $resource->getEntityClass();
            $entity = new $entityClass();
        } elseif ($action === 'edit') {
            $this->denyUnauthorizedAction($resource, 'edit');
            $entity = $this->findEntityOrThrow($resource, $id);
            $this->denyConditionalAction($resource->configureActions()->get('edit'), $entity);
            $this->denyResourcePermission(AdminPermission::Edit, $resource, $entity);
        } else {
            throw $this->createNotFoundException(sprintf('Unknown inline modal action "%s".', $action));
        }

        $fieldCollection = $resource->configureFields();
        $form = $this->buildEntityForm($fieldCollection, $entity);

        return $this->render('@LumineAdmin/resource/modal_crud_form.html.twig', [
            'form' => $form,
            'resource' => $resource,
            'resourceSlug' => $resourceSlug,
            'action' => $action,
            'id' => $id,
            'fieldSections' => $this->buildFormSections($fieldCollection),
        ]);
    }

    public function modalCrudSubmit(string $resourceSlug, string $action, Request $request, int|string|null $id = null): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);

        if ($action === 'create') {
            $this->denyUnauthorizedAction($resource, 'create');
            $entityClass = $resource->getEntityClass();
            $entity = new $entityClass();
            $oldUploadFilenames = [];
        } elseif ($action === 'edit') {
            $this->denyUnauthorizedAction($resource, 'edit');
            $entity = $this->findEntityOrThrow($resource, $id);
            $this->denyConditionalAction($resource->configureActions()->get('edit'), $entity);
            $this->denyResourcePermission(AdminPermission::Edit, $resource, $entity);
            $oldUploadFilenames = $this->snapshotFileFieldValues($resource->configureFields(), $entity);
        } else {
            throw $this->createNotFoundException(sprintf('Unknown inline modal action "%s".', $action));
        }

        $fieldCollection = $resource->configureFields();
        $form = $this->buildEntityForm($fieldCollection, $entity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->finalizeFileUploads($form, $fieldCollection, $entity, $oldUploadFilenames);

                if ($action === 'create') {
                    $this->em->persist($entity);
                }

                $this->em->flush();
            } catch (\LogicException|\InvalidArgumentException $e) {
                $this->em->clear();
                $this->addFlash('error', $e->getMessage());

                return $this->render('@LumineAdmin/resource/modal_crud_form.html.twig', [
                    'form' => $form,
                    'resource' => $resource,
                    'resourceSlug' => $resourceSlug,
                    'action' => $action,
                    'id' => $id,
                    'fieldSections' => $this->buildFormSections($fieldCollection),
                ], new Response(status: 422));
            }

            $flashKey = $action === 'create' ? 'flash.created' : 'flash.updated';
            $this->addFlash('success', $this->translator->trans($flashKey, ['%label%' => $this->translator->trans($resource->getLabel())], 'LumineAdminBundle'));

            return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
        }

        return $this->render('@LumineAdmin/resource/modal_crud_form.html.twig', [
            'form' => $form,
            'resource' => $resource,
            'resourceSlug' => $resourceSlug,
            'action' => $action,
            'id' => $id,
            'fieldSections' => $this->buildFormSections($fieldCollection),
        ], new Response(status: 422));
    }

    public function modalActionForm(string $resourceSlug, int|string $id, string $action, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $modalActions = $resource->configureModalActions();

        if (!$modalActions->has($action)) {
            throw $this->createNotFoundException(sprintf('Modal action "%s" not found.', $action));
        }

        $modalAction = $modalActions->get($action);

        $requiredRole = $modalAction->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

        $entity = $this->findEntityOrThrow($resource, $id);

        $this->denyConditionalAction($modalAction, $entity);

        if ($modalAction->checksRecordPermission()) {
            $this->denyResourcePermission(AdminPermission::Edit, $resource, $entity);
        }

        $form = $this->buildModalActionForm($modalAction->getFields(), $resourceSlug, $action, $id);

        return $this->render('@LumineAdmin/resource/modal_action_form.html.twig', [
            'form' => $form,
            'modalAction' => $modalAction,
            'resourceSlug' => $resourceSlug,
            'id' => $id,
            'action' => $action,
        ]);
    }

    public function modalActionSubmit(string $resourceSlug, int|string $id, string $action, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->security['guard_role']);

        $resource = $this->getResource($resourceSlug);
        $modalActions = $resource->configureModalActions();

        if (!$modalActions->has($action)) {
            throw $this->createNotFoundException(sprintf('Modal action "%s" not found.', $action));
        }

        $modalAction = $modalActions->get($action);

        $requiredRole = $modalAction->getRequiredRole();
        if ($requiredRole !== null) {
            $this->denyAccessUnlessGranted($requiredRole);
        }

        $entity = $this->findEntityOrThrow($resource, $id);

        $this->denyConditionalAction($modalAction, $entity);

        if ($modalAction->checksRecordPermission()) {
            $this->denyResourcePermission(AdminPermission::Edit, $resource, $entity);
        }

        $form = $this->buildModalActionForm($modalAction->getFields(), $resourceSlug, $action, $id);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $secondaryActionName = $request->request->getString('_secondary_action', '');
            try {
                $this->executeInTransaction(fn () => $modalAction->execute($entity, $form->getData(), $this->em, $secondaryActionName));
            } catch (ActionInterruptedException $e) {
                $this->addFlash('error', $this->translateActionInterruption($e));

                return $this->render('@LumineAdmin/resource/modal_action_form.html.twig', [
                    'form' => $form,
                    'modalAction' => $modalAction,
                    'resourceSlug' => $resourceSlug,
                    'id' => $id,
                    'action' => $action,
                ], new Response(status: 422));
            } catch (\LogicException|\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());

                return $this->render('@LumineAdmin/resource/modal_action_form.html.twig', [
                    'form' => $form,
                    'modalAction' => $modalAction,
                    'resourceSlug' => $resourceSlug,
                    'id' => $id,
                    'action' => $action,
                ], new Response(status: 422));
            } catch (\Throwable) {
                $this->addFlash('error', $this->translator->trans('flash.modal_action_error', [], 'LumineAdminBundle'));

                return $this->render('@LumineAdmin/resource/modal_action_form.html.twig', [
                    'form' => $form,
                    'modalAction' => $modalAction,
                    'resourceSlug' => $resourceSlug,
                    'id' => $id,
                    'action' => $action,
                ], new Response(status: 422));
            }

            $this->addFlash('success', $this->translator->trans('flash.modal_action_done', ['%label%' => $this->translator->trans($modalAction->getLabel())], 'LumineAdminBundle'));

            return $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]);
        }

        return $this->render('@LumineAdmin/resource/modal_action_form.html.twig', [
            'form' => $form,
            'modalAction' => $modalAction,
            'resourceSlug' => $resourceSlug,
            'id' => $id,
            'action' => $action,
        ], new Response(status: 422));
    }

    private function executeInTransaction(callable $action): void
    {
        try {
            $this->em->getConnection()->transactional(function () use ($action): void {
                $action();
                $this->em->flush();
            });
        } catch (\Throwable $e) {
            $this->em->clear();

            throw $e;
        }
    }

    private function translateActionInterruption(ActionInterruptedException $exception): string
    {
        $reason = $exception->getReason();

        return $reason instanceof TranslatableInterface ? $reason->trans($this->translator) : $reason;
    }

    private function buildModalActionForm(array $fields, string $resourceSlug, string $action, int|string $id): \Symfony\Component\Form\FormInterface
    {
        $builder = $this->createFormBuilder(null, [
            'attr' => ['novalidate' => 'novalidate'],
            'action' => $this->generateUrl('admin_modal_action_submit', [
                'resourceSlug' => $resourceSlug,
                'id' => $id,
                'action' => $action,
            ]),
        ]);

        foreach ($fields as $field) {
            $builder->add($field->getName(), $field->getFormType(), $field->getFormOptions());
        }

        return $builder->getForm();
    }

    private function buildEntityForm(FieldCollection $collection, object $entity): \Symfony\Component\Form\FormInterface
    {
        $builder = $this->createFormBuilder($entity, ['attr' => ['novalidate' => 'novalidate']]);

        foreach ($collection->getFormFields($this->sfSecurity) as $field) {
            $options = $field->getFormOptions();
            if ($field->isReadOnly($this->sfSecurity)) {
                $options['disabled'] = true;
            }
            $builder->add($field->getName(), $field->getFormType(), $options);
        }

        return $builder->getForm();
    }

    /** @return array<string, string|null> */
    private function snapshotFileFieldValues(FieldCollection $collection, object $entity): array
    {
        $filenames = [];

        foreach ($collection->getFormFields($this->sfSecurity) as $field) {
            if (!$field instanceof FileField) {
                continue;
            }

            try {
                $value = $this->accessor->getValue($entity, $field->getName());
            } catch (\Throwable) {
                $value = null;
            }

            $filenames[$field->getName()] = is_string($value) && $value !== '' ? $value : null;
        }

        return $filenames;
    }

    /** @param array<string, string|null> $oldFilenames */
    private function finalizeFileUploads(FormInterface $form, FieldCollection $collection, object $entity, array $oldFilenames): void
    {
        foreach ($collection->getFormFields($this->sfSecurity) as $field) {
            if (!$field instanceof FileField || !$form->has($field->getName())) {
                continue;
            }

            $uploadForm = $form->get($field->getName());
            if (!$uploadForm->has('file')) {
                continue;
            }

            $uploadedFile = $uploadForm->get('file')->getData();
            if (!$uploadedFile instanceof UploadedFile) {
                continue;
            }

            $filename = $this->accessor->getValue($entity, $field->getName());
            if (!is_string($filename) || $filename === '') {
                continue;
            }

            $options = $field->getFormOptions();
            $absoluteDir = $this->projectDir . '/public/' . $options['upload_dir'];
            $this->ensureUploadDirectory($absoluteDir);
            $uploadedFile->move($absoluteDir, $filename);

            if (($options['delete_orphans'] ?? false) && ($oldFilenames[$field->getName()] ?? null) !== null) {
                $oldPath = $absoluteDir . '/' . basename($oldFilenames[$field->getName()]);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
        }
    }

    private function ensureUploadDirectory(string $absoluteDir): void
    {
        if (!is_dir($absoluteDir) && !@mkdir($absoluteDir, 0o775, true) && !is_dir($absoluteDir)) {
            throw new \RuntimeException(sprintf(
                'Unable to create upload directory "%s". Ensure the directory exists and is writable by the PHP process.',
                $absoluteDir,
            ));
        }

        if (!is_writable($absoluteDir)) {
            throw new \RuntimeException(sprintf(
                'Upload directory "%s" is not writable by the PHP process.',
                $absoluteDir,
            ));
        }
    }

    private function resolvePostSubmitRedirect(
        string $redirectToken,
        string $resourceSlug,
        object $entity,
        AbstractResource $resource,
        bool $hasShowAction = false,
    ): Response {
        $entityId = $resource->getEntityIdentifier($entity);

        return match ($redirectToken) {
            'edit' => $this->redirectToRoute('admin_resource_edit', [
                'resourceSlug' => $resourceSlug,
                'id'           => $entityId,
            ]),
            'new' => $this->redirectToRoute('admin_resource_new', [
                'resourceSlug' => $resourceSlug,
            ]),
            'show' => $hasShowAction
                ? $this->redirectToRoute('admin_resource_show', [
                    'resourceSlug' => $resourceSlug,
                    'id'           => $entityId,
                  ])
                : $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]),
            default => $this->redirectToRoute('admin_resource_list', ['resourceSlug' => $resourceSlug]),
        };
    }

    private function getLocalRedirectPath(Request $request): ?string
    {
        $path = $request->query->getString('_redirect');

        if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, "\n") || str_contains($path, "\r")) {
            return null;
        }

        return $path;
    }

    private function shouldDispatch(string $operation): bool
    {
        return $this->eventsConfig['enabled'] && ($this->eventsConfig[$operation] ?? false);
    }
}
