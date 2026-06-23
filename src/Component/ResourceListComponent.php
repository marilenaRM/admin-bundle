<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Component;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ActionGroupCollection;
use Sensiolabs\LumineAdminBundle\Action\ActionPlacement;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ConditionalActionInterface;
use Sensiolabs\LumineAdminBundle\Action\PlaceableActionInterface;
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Field\GroupableFieldInterface;
use Sensiolabs\LumineAdminBundle\Table\TableGroup;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\ChoiceField;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Field\GroupableFieldInterface;
use Sensiolabs\LumineAdminBundle\Field\MoneyField;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\CopyableFieldInterface;
use Sensiolabs\LumineAdminBundle\Field\ToggleableFieldInterface;
use Sensiolabs\LumineAdminBundle\Table\TableGroupCollection;
use Sensiolabs\LumineAdminBundle\Filter\DateRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\EntityFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterInterface;
use Sensiolabs\LumineAdminBundle\Filter\FilterLayout;
use Sensiolabs\LumineAdminBundle\Filter\NumberRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\QueryBuilderFilter;
use Sensiolabs\LumineAdminBundle\Filter\SelectFilter;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\TableTab\TableTabCollection;
use Sensiolabs\LumineAdminBundle\Resource\ResourceListState;
use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PreDehydrate;
use Symfony\UX\LiveComponent\Attribute\PreReRender;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(name: 'Admin:ResourceList', template: '@LumineAdmin/components/ResourceList.html.twig')]
final class ResourceListComponent
{
    use DefaultActionTrait;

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

    /** @var array<string, mixed> */
    #[LiveProp(writable: true, url: true)]
    public array $filters = [];

    #[LiveProp(writable: true, url: true)]
    public bool $showDeleted = false;

    #[LiveProp(writable: true, url: true)]
    public string $tab = '';

    #[LiveProp(writable: true, url: true)]
    public string $groupBy = '';

    #[LiveProp(writable: true, url: true)]
    public string $groupDir = 'asc';

    #[LiveProp(writable: true)]
    public bool $pollPaused = false;

    #[LiveProp(writable: true)]
    public string $groupBy = '';

    #[LiveProp(writable: true)]
    public string $groupDir = 'asc';

    private ?int $total = null;

    /** @var list<array<string, mixed>>|null */
    private ?array $rows = null;

    /** @var list<object>|null */
    private ?array $pageEntities = null;

    /** @var array<string, array{page: string, total: string}>|null */
    private ?array $summaries = null;

    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly EntityManagerInterface $em,
        private readonly PropertyAccessorInterface $accessor,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
        #[Autowire(param: 'lumine_admin.security')]
        private readonly array $securityConfig,
    ) {}

    #[PreReRender]
    public function checkGuardRole(): void
    {
        if (!$this->security->isGranted($this->securityConfig['guard_role'])) {
            throw new AccessDeniedException('Your role no longer grants access to this view.');
        }
    }

    #[PreReRender]
    public function checkResourcePermission(): void
    {
        if (!$this->isResourceGranted(AdminPermission::List, $this->getResource())) {
            throw new AccessDeniedException('You no longer have access to this resource.');
        }
    }

    #[PreReRender]
    public function normalizeQueryBuilderRules(): void
    {
        foreach ($this->getResource()->configureFilters()->all() as $filter) {
            if (!$filter instanceof QueryBuilderFilter || !\is_array($this->filters[$filter->getName()] ?? null)) {
                continue;
            }
            $state = $this->filters[$filter->getName()];
            $rules = \is_array($state['rules'] ?? null) ? array_values($state['rules']) : [];
            foreach ($rules as $index => $rule) {
                if (!\is_array($rule)) {
                    continue;
                }
                $field = \is_scalar($rule['field'] ?? null) ? (string) $rule['field'] : '';
                $operators = $filter->getOperatorsFor($field);
                if ($operators === []) {
                    continue;
                }
                if (!\in_array($rule['operator'] ?? null, $operators, true)) {
                    $rules[$index]['operator'] = $operators[0];
                    $rules[$index]['value'] = '';
                }
            }
            $state['rules'] = $rules;
            $state['combinator'] = ($state['combinator'] ?? 'and') === 'or' ? 'or' : 'and';
            $this->filters[$filter->getName()] = $state;
        }
    }

    #[PreDehydrate]
    public function initFilterDefaults(): void
    {
        foreach ($this->getResource()->configureFilters()->all() as $filter) {
            if ($filter instanceof QueryBuilderFilter) {
                $this->filters[$filter->getName()] ??= $filter->getDefaultValue();
            } elseif ($filter instanceof DateRangeFilter) {
                $this->filters[$filter->getName() . '_from'] ??= '';
                $this->filters[$filter->getName() . '_to'] ??= '';
            } elseif ($filter instanceof NumberRangeFilter) {
                $this->filters[$filter->getName() . '_min'] ??= '';
                $this->filters[$filter->getName() . '_max'] ??= '';
            } elseif ($filter instanceof SelectFilter && $filter->isMultiple()) {
                $this->filters[$filter->getName()] ??= [];
            } else {
                $this->filters[$filter->getName()] ??= '';
            }
        }
    }

    public function getResource(): AbstractResource
    {
        return $this->registry->getBySlug($this->resourceSlug);
    }

    public function getTableTabs(): TableTabCollection
    {
        return $this->getResource()->configureTableTabs();
    }

    public function getTableGroups(): TableGroupCollection
    {
        return $this->getResource()->configureTableGroups();
    }

    public function getActiveGroup(): ?string
    {
        $groupBy = $this->groupBy;
        if ($groupBy === '') {
            return null;
        }

        $meta = $this->em->getClassMetadata($this->getResource()->getEntityClass());
        $validFields = array_merge($meta->getFieldNames(), $meta->getAssociationNames());
        if (!in_array($groupBy, $validFields, true)) {
            return null;
        }

        $fields = $this->getGroupableFields();
        if (!isset($fields[$groupBy])) {
            return null;
        }

        return $groupBy;
    }

    /** @return array<string, GroupableFieldInterface&FieldInterface> */
    public function getGroupableFields(): array
    {
        $result = [];
        foreach ($this->getFields() as $field) {
            if ($field instanceof GroupableFieldInterface && $field->isGroupable()) {
                $result[$field->getName()] = $field;
            }
        }

        return $result;
    }

    /**
     * Returns rows annotated with group metadata.
     * Each row gains two extra keys:
     *   - groupKey: string sort/group key for this row
     *   - groupLabel: human-readable label for the group header
     * Rows are ordered by groupKey according to groupDir.
     *
     * @return list<array<string, mixed>>
     */
    public function getRowGroups(): array
    {
        $activeGroup = $this->getActiveGroup();
        if ($activeGroup === null) {
            return $this->getRows();
        }

        $fields = $this->getGroupableFields();
        $field = $fields[$activeGroup] ?? null;
        if ($field === null) {
            return $this->getRows();
        }

        $rows = $this->getRows();
        $entities = $this->getPageEntities();
        $entityMap = [];
        foreach ($entities as $entity) {
            $key = $this->getResource()->getEntityIdentifier($entity);
            $entityMap[(string) $key] = $entity;
        }

        $annotated = [];
        foreach ($rows as $row) {
            $entity = $entityMap[(string) $row['id']] ?? null;
            $rawValue = null;
            if ($entity !== null) {
                try {
                    $rawValue = $this->accessor->getValue($entity, $activeGroup);
                } catch (\Throwable) {
                    $rawValue = null;
                }
            }
            $row['groupKey'] = $field->getGroupSortValue($rawValue);
            $row['groupLabel'] = $field->getGroupLabelFor($rawValue);
            $annotated[] = $row;
        }

        $dir = strtolower($this->groupDir) === 'desc' ? 'desc' : 'asc';
        usort($annotated, static function (array $a, array $b) use ($dir): int {
            $cmp = strcmp($a['groupKey'], $b['groupKey']);
            return $dir === 'desc' ? -$cmp : $cmp;
        });

        return $annotated;
    }

    /** @return array<string, int> */
    public function getTabBadgeCounts(): array
    {
        $counts = [];
        $resource = $this->getResource();
        $tabs = $resource->configureTableTabs();
        foreach ($tabs->all() as $tableTab) {
            if (!$tableTab->showBadge()) {
                continue;
            }
            $qb = $resource->buildFilteredQueryBuilder($this->em, $resource->configureFields(), [
                'showDeleted' => $this->showDeleted,
                'tab' => $tableTab->getName(),
            ]);
            $alias = $qb->getRootAliases()[0];
            $counts[$tableTab->getName()] = (int) (clone $qb)
                ->select(sprintf('COUNT(%s)', $alias))
                ->resetDQLPart('orderBy')
                ->getQuery()
                ->getSingleScalarResult();
        }

        return $counts;
    }

    /** @return FieldInterface[] */
    public function getFields(): array
    {
        return $this->getResource()->configureFields()->getListFields($this->security);
    }

    /** @return list<\Sensiolabs\LumineAdminBundle\Field\FieldInterface|\Sensiolabs\LumineAdminBundle\Field\StackedColumnInterface> */
    public function getColumnLayout(): array
    {
        return $this->getResource()->configureFields()->getColumnLayout($this->security);
    }

    /** @return FieldInterface[] */
    public function getToggleableFields(): array
    {
        return array_values(array_filter(
            $this->getFields(),
            static fn (FieldInterface $field): bool => $field instanceof ToggleableFieldInterface && $field->isToggleable(),
        ));
    }

    /** @return list<string> */
    public function getToggleableFieldNames(): array
    {
        return array_map(
            static fn (FieldInterface $field): string => $field->getName(),
            $this->getToggleableFields(),
        );
    }

    public function getActions(): ActionCollection
    {
        return ActionCollection::make(array_values(array_filter(
            $this->getResource()->configureActions()->all(),
            fn ($action): bool => $this->isRoleGranted($action->getRequiredRole()),
        )));
    }

    /** @return array<string, array{visible: bool, disabled: bool}> */
    public function getPageActionStates(): array
    {
        $states = [];
        $actions = $this->getActions();
        foreach (['create', 'export', 'import'] as $name) {
            if (!$actions->has($name)) {
                continue;
            }
            $action = $actions->get($name);
            if ($action instanceof PlaceableActionInterface && $action->getPlacement() === ActionPlacement::Header) {
                continue;
            }
            $states[$name] = [
                'visible' => !$action instanceof ConditionalActionInterface || $action->isVisible(),
                'disabled' => $action instanceof ConditionalActionInterface && $action->isDisabled(),
            ];
        }

        return $states;
    }

    /** @return list<StatsCard> */
    public function getListWidgets(): array
    {
        $widgets = $this->getResource()->configureListWidgets();
        $state = new ResourceListState($this->q, $this->filters, $this->showDeleted);

        foreach ($widgets as $widget) {
            if (!$widget instanceof StatsCard) {
                throw new \UnexpectedValueException(sprintf(
                    '%s::configureListWidgets() must return only %s instances, got %s.',
                    $this->getResource()::class,
                    StatsCard::class,
                    get_debug_type($widget),
                ));
            }

            $widget->resolveResourceCallable($this->em, $state);
        }

        return $widgets;
    }

    public function getBulkActions(): BulkActionCollection
    {
        return BulkActionCollection::make(array_values(array_filter(
            $this->getResource()->configureBulkActions()->all(),
            fn ($action): bool => $this->isActionVisible($action, []) && $this->isRoleGranted($action->getRequiredRole()),
        )));
    }

    /** @return RowAction[] */
    public function getRowActions(): array
    {
        return array_values(array_filter(
            $this->getResource()->configureRowActions()->all(),
            fn (RowAction $action): bool => $this->isRoleGranted($action->getRequiredRole()),
        ));
    }

    public function getModalActions(): \Sensiolabs\LumineAdminBundle\Action\ModalActionCollection
    {
        return \Sensiolabs\LumineAdminBundle\Action\ModalActionCollection::make(array_values(array_filter(
            $this->getResource()->configureModalActions()->all(),
            fn ($action): bool => $this->isRoleGranted($action->getRequiredRole()),
        )));
    }

    public function getActionGroups(): ActionGroupCollection
    {
        return $this->getResource()->configureActionGroups();
    }

    public function getIdField(): string
    {
        return $this->em->getClassMetadata($this->getResource()->getEntityClass())
            ->getSingleIdentifierFieldName();
    }

    public function getTotal(): int
    {
        if (null !== $this->total) {
            return $this->total;
        }

        $countQb = clone $this->buildQueryBuilder();
        $alias = $countQb->getRootAliases()[0];

        return $this->total = (int) $countQb
            ->select(sprintf('COUNT(%s)', $alias))
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getRows(): array
    {
        if (null !== $this->rows) {
            return $this->rows;
        }

        $this->normalizePage();

        $resource = $this->getResource();
        $entities = $this->getPageEntities();

        $fields = $this->getFields();
        foreach ($fields as $field) {
            if ($field instanceof BooleanField || $field instanceof ChoiceField) {
                $field->withTranslator($this->translator);
            }
        }

        $rowActions = $this->getRowActions();
        $modalActions = $this->getModalActions();
        $actions = $this->getActions();
        $actionGroups = $this->getResource()->configureActionGroups()->all();
        $rows = [];
        foreach ($entities as $entity) {
            $renderedValues = [];
            $copyValues = [];
            foreach ($fields as $field) {
                try {
                    $value = $this->accessor->getValue($entity, $field->getName());
                } catch (\Throwable) {
                    $value = null;
                }
                $renderedValues[$field->getName()] = $field->renderValue($value);
                $copyValues[$field->getName()] = $field instanceof CopyableFieldInterface && $field->isCopyable()
                    ? $field->getCopyValue($value)
                    : null;
            }
            $rowActionUrls = [];
            $rowActionStates = [];
            foreach ($rowActions as $rowAction) {
                $rowActionStates[$rowAction->getName()] = [
                    'visible' => $rowAction->isVisible($entity),
                    'disabled' => $rowAction->isDisabled($entity),
                ];
                try {
                    $rowActionUrls[$rowAction->getName()] = $rowAction->generateUrl($entity, $this->urlGenerator);
                } catch (\Throwable) {
                    $rowActionUrls[$rowAction->getName()] = '#';
                }
            }
            $groupItemUrls = [];
            $groupItemStates = [];
            foreach ($actionGroups as $group) {
                foreach ($group->getItems() as $item) {
                    $groupItemStates[$group->getName()][$item->getName()] = [
                        'visible' => $this->isRoleGranted($item->getRequiredRole()) && $item->isVisible($entity),
                        'disabled' => $item->isDisabled($entity),
                    ];
                    if ($item instanceof RowAction) {
                        try {
                            $groupItemUrls[$group->getName()][$item->getName()] = $item->generateUrl($entity, $this->urlGenerator);
                        } catch (\Throwable) {
                            $groupItemUrls[$group->getName()][$item->getName()] = '#';
                        }
                    }
                }
            }
            $modalActionStates = [];
            foreach ($modalActions as $modalAction) {
                $modalActionStates[$modalAction->getName()] = [
                    'visible' => $modalAction->isVisible($entity),
                    'disabled' => $modalAction->isDisabled($entity),
                ];
            }
            $actionStates = [];
            foreach ($actions->all() as $action) {
                if (!$action instanceof ConditionalActionInterface || !\in_array($action->getName(), ['show', 'edit', 'delete'], true)) {
                    continue;
                }
                $actionStates[$action->getName()] = [
                    'visible' => $action->isVisible($entity),
                    'disabled' => $action->isDisabled($entity),
                ];
            }
            $rows[] = [
                'id' => $resource->getEntityIdentifier($entity),
                'values' => $renderedValues,
                'copyValues' => $copyValues,
                'rowActionUrls' => $rowActionUrls,
                'groupItemUrls' => $groupItemUrls,
                'groupItemStates' => $groupItemStates,
                'rowActionStates' => $rowActionStates,
                'modalActionStates' => $modalActionStates,
                'actionStates' => $actionStates,
                'isDeleted' => $resource->isEntityDeleted($entity),
                'canEdit' => $this->isResourceGranted(AdminPermission::Edit, $resource, $entity),
                'canDelete' => $this->isResourceGranted(AdminPermission::Delete, $resource, $entity),
                'canRestore' => $this->isResourceGranted(AdminPermission::Restore, $resource, $entity),
                'canForceDelete' => $this->isResourceGranted(AdminPermission::ForceDelete, $resource, $entity),
                'canShow' => $this->isResourceGranted(AdminPermission::View, $resource, $entity),
            ];
        }

        return $this->rows = $rows;
    }

    private function isRoleGranted(?string $role): bool
    {
        return null === $role || $this->security->isGranted($role);
    }

    private function isActionVisible(object $action, mixed $subject = null): bool
    {
        return !$action instanceof ConditionalActionInterface || $action->isVisible($subject);
    }

    /** @return array<string, array{page: string, total: string}> */
    public function getSummaries(): array
    {
        if (null !== $this->summaries) {
            return $this->summaries;
        }

        $fields = array_values(array_filter(
            $this->getFields(),
            static fn (FieldInterface $field): bool => ($field instanceof NumberField || $field instanceof MoneyField)
                && null !== $field->getSummary(),
        ));
        if ([] === $fields) {
            return $this->summaries = [];
        }

        $pageValues = array_fill_keys(array_map(static fn (FieldInterface $field): string => $field->getName(), $fields), []);
        foreach ($this->getPageEntities() as $entity) {
            foreach ($fields as $field) {
                try {
                    $pageValues[$field->getName()][] = $this->accessor->getValue($entity, $field->getName());
                } catch (\Throwable) {
                    $pageValues[$field->getName()][] = null;
                }
            }
        }

        $aggregateQb = clone $this->buildQueryBuilder();
        $alias = $aggregateQb->getRootAliases()[0];
        $selects = [];
        foreach ($fields as $index => $field) {
            $selects[] = sprintf(
                '%s(%s.%s) AS summary_%d',
                $field->getSummary()?->getDoctrineFunction(),
                $alias,
                $field->getName(),
                $index,
            );
        }
        $totals = $aggregateQb
            ->select(implode(', ', $selects))
            ->resetDQLPart('orderBy')
            ->setFirstResult(null)
            ->setMaxResults(null)
            ->getQuery()
            ->getSingleResult();

        $summaries = [];
        foreach ($fields as $index => $field) {
            $summary = $field->getSummary();
            $summaries[$field->getName()] = [
                'page' => $field->renderValue($summary?->summarize($pageValues[$field->getName()])),
                'total' => $field->renderValue($totals['summary_' . $index] ?? null),
            ];
        }

        return $this->summaries = $summaries;
    }

    public function getPerPage(): int
    {
        return $this->getResource()->getPerPage();
    }

    private function isResourceGranted(AdminPermission $permission, AbstractResource $resource, ?object $record = null): bool
    {
        return $this->security->isGranted(
            $permission->value,
            new AdminAuthorizationSubject($resource, $record),
        );
    }

    public function getCurrentPage(): int
    {
        $this->normalizePage();

        return $this->page;
    }

    public function getActiveGroup(): ?TableGroup
    {
        if ($this->groupBy === '') {
            return null;
        }

        $resource = $this->getResource();
        $groups = $resource->configureTableGroups();

        if (!$groups->has($this->groupBy)) {
            return null;
        }

        $field = null;
        foreach ($resource->configureFields()->getListFields($this->security) as $f) {
            if ($f->getName() === $this->groupBy) {
                $field = $f;
                break;
            }
        }

        if (!$field instanceof GroupableFieldInterface || !$field->isGroupable()) {
            return null;
        }

        return $groups->get($this->groupBy);
    }

    /** @return list<array<string, mixed>>|null */
    public function getRowGroups(): ?array
    {
        $activeGroup = $this->getActiveGroup();
        if ($activeGroup === null) {
            return null;
        }

        $resource = $this->getResource();

        $field = null;
        foreach ($resource->configureFields()->getListFields($this->security) as $f) {
            if ($f->getName() === $this->groupBy) {
                $field = $f;
                break;
            }
        }

        if (!$field instanceof GroupableFieldInterface) {
            return null;
        }

        $this->normalizePage();
        $entities = $this->buildQueryBuilder()
            ->setMaxResults($this->getPerPage())
            ->setFirstResult(($this->page - 1) * $this->getPerPage())
            ->getQuery()
            ->getResult();

        // Build rows with group metadata
        $rowsWithGroups = [];
        foreach ($entities as $entity) {
            try {
                $value = $this->accessor->getValue($entity, $this->groupBy);
            } catch (\Throwable) {
                $value = null;
            }
            $groupKey = $field->getGroupSortValue($value);
            $rowsWithGroups[] = ['entity' => $entity, 'groupKey' => $groupKey, 'groupLabel' => $field->getGroupLabelFor($value)];
        }

        // Sort by groupKey
        usort($rowsWithGroups, static fn (array $a, array $b): int => $a['groupKey'] <=> $b['groupKey']);

        if (strtolower($this->groupDir) === 'desc') {
            $rowsWithGroups = array_reverse($rowsWithGroups);
        }

        // Now build full row data same way as getRows()
        $fields = $this->getFields();
        foreach ($fields as $f) {
            if ($f instanceof BooleanField || $f instanceof ChoiceField) {
                $f->withTranslator($this->translator);
            }
        }

        $rowActions = $this->getRowActions();
        $modalActions = $this->getModalActions();
        $actions = $this->getActions();
        $actionGroups = $resource->configureActionGroups()->all();

        $rows = [];
        foreach ($rowsWithGroups as $item) {
            $entity = $item['entity'];
            $renderedValues = [];
            $copyValues = [];
            foreach ($fields as $f) {
                try {
                    $value = $this->accessor->getValue($entity, $f->getName());
                } catch (\Throwable) {
                    $value = null;
                }
                $renderedValues[$f->getName()] = $f->renderValue($value);
                $copyValues[$f->getName()] = $f instanceof CopyableFieldInterface && $f->isCopyable()
                    ? $f->getCopyValue($value)
                    : null;
            }
            $rowActionUrls = [];
            $rowActionStates = [];
            foreach ($rowActions as $rowAction) {
                $rowActionStates[$rowAction->getName()] = [
                    'visible' => $rowAction->isVisible($entity),
                    'disabled' => $rowAction->isDisabled($entity),
                ];
                try {
                    $rowActionUrls[$rowAction->getName()] = $rowAction->generateUrl($entity, $this->urlGenerator);
                } catch (\Throwable) {
                    $rowActionUrls[$rowAction->getName()] = '#';
                }
            }
            $groupItemUrls = [];
            $groupItemStates = [];
            foreach ($actionGroups as $group) {
                foreach ($group->getItems() as $groupItem) {
                    $groupItemStates[$group->getName()][$groupItem->getName()] = [
                        'visible' => $this->isRoleGranted($groupItem->getRequiredRole()) && $groupItem->isVisible($entity),
                        'disabled' => $groupItem->isDisabled($entity),
                    ];
                    if ($groupItem instanceof RowAction) {
                        try {
                            $groupItemUrls[$group->getName()][$groupItem->getName()] = $groupItem->generateUrl($entity, $this->urlGenerator);
                        } catch (\Throwable) {
                            $groupItemUrls[$group->getName()][$groupItem->getName()] = '#';
                        }
                    }
                }
            }
            $modalActionStates = [];
            foreach ($modalActions as $modalAction) {
                $modalActionStates[$modalAction->getName()] = [
                    'visible' => $modalAction->isVisible($entity),
                    'disabled' => $modalAction->isDisabled($entity),
                ];
            }
            $actionStates = [];
            foreach ($actions->all() as $action) {
                if (!$action instanceof ConditionalActionInterface || !\in_array($action->getName(), ['show', 'edit', 'delete'], true)) {
                    continue;
                }
                $actionStates[$action->getName()] = [
                    'visible' => $action->isVisible($entity),
                    'disabled' => $action->isDisabled($entity),
                ];
            }
            $rows[] = [
                'id' => $resource->getEntityIdentifier($entity),
                'values' => $renderedValues,
                'copyValues' => $copyValues,
                'rowActionUrls' => $rowActionUrls,
                'groupItemUrls' => $groupItemUrls,
                'groupItemStates' => $groupItemStates,
                'rowActionStates' => $rowActionStates,
                'modalActionStates' => $modalActionStates,
                'actionStates' => $actionStates,
                'isDeleted' => $resource->isEntityDeleted($entity),
                'canEdit' => $this->isResourceGranted(AdminPermission::Edit, $resource, $entity),
                'canDelete' => $this->isResourceGranted(AdminPermission::Delete, $resource, $entity),
                'canRestore' => $this->isResourceGranted(AdminPermission::Restore, $resource, $entity),
                'canForceDelete' => $this->isResourceGranted(AdminPermission::ForceDelete, $resource, $entity),
                'canShow' => $this->isResourceGranted(AdminPermission::View, $resource, $entity),
                'groupKey' => $item['groupKey'],
                'groupLabel' => $item['groupLabel'],
            ];
        }

        return $rows;
    }

    public function isSoftDeletable(): bool
    {
        return $this->getResource()->isSoftDeletable();
    }

    public function isInlineModal(): bool
    {
        return $this->getResource()->isInlineModal();
    }

    public function isReorderable(): bool
    {
        return $this->getResource()->isReorderable();
    }

    public function getPollInterval(): ?int
    {
        return $this->getResource()->getPollInterval();
    }

    /** @return FilterInterface[] */
    public function getFilterDefinitions(): array
    {
        return $this->getResource()->configureFilters()->all();
    }

    public function getFilterLayout(): FilterLayout
    {
        return $this->getResource()->getFilterLayout();
    }

    public function getActiveFiltersCount(): int
    {
        $count = 0;
        foreach ($this->getResource()->configureFilters()->all() as $filter) {
            if (!$filter->isEmpty($filter->extractFromFilters($this->filters))) {
                ++$count;
            }
        }

        return $count;
    }

    /** @return array<string, array{choices: object[], idField: string}> */
    public function getEntityFilterChoicesMap(): array
    {
        $result = [];
        $resource = $this->getResource();
        $meta = $this->em->getClassMetadata($resource->getEntityClass());

        foreach ($resource->configureFilters()->all() as $filter) {
            if (!$filter instanceof EntityFilter) {
                continue;
            }
            try {
                $targetClass = $meta->getAssociationTargetClass($filter->getName());
            } catch (\Exception) {
                continue;
            }
            $targetMeta = $this->em->getClassMetadata($targetClass);
            try {
                $idField = $targetMeta->getSingleIdentifierFieldName();
            } catch (\Exception) {
                $idField = 'id';
            }
            $result[$filter->getName()] = [
                'choices' => $this->em->getRepository($targetClass)
                    ->createQueryBuilder('e')
                    ->orderBy('e.id', 'ASC')
                    ->setMaxResults($filter->getMaxResults())
                    ->getQuery()
                    ->getResult(),
                'idField' => $idField,
            ];
        }

        return $result;
    }

    /** @return array<string, array<int|string, string>> */
    public function getSelectFilterChoicesMap(): array
    {
        $result = [];
        foreach ($this->getResource()->configureFilters()->all() as $filter) {
            if (!$filter instanceof SelectFilter) {
                continue;
            }
            $result[$filter->getName()] = $this->resolveSelectChoices($filter);
        }

        return $result;
    }

    /** @return array<string, array<string, list<string>>> */
    public function getQueryBuilderOperatorsMap(): array
    {
        $result = [];
        foreach ($this->getResource()->configureFilters()->all() as $filter) {
            if (!$filter instanceof QueryBuilderFilter) {
                continue;
            }
            foreach ($filter->getFields() as $field) {
                $result[$filter->getName()][$field['name']] = $filter->getOperatorsFor($field['name']);
            }
        }

        return $result;
    }

    /** @return array<string, array<string, array{choices: object[], idField: string, choiceLabel: string}>> */
    public function getQueryBuilderRelationChoicesMap(): array
    {
        $result = [];
        $meta = $this->em->getClassMetadata($this->getResource()->getEntityClass());

        foreach ($this->getResource()->configureFilters()->all() as $filter) {
            if (!$filter instanceof QueryBuilderFilter) {
                continue;
            }
            foreach ($filter->getFields() as $field) {
                if ($field['type'] !== 'relation') {
                    continue;
                }
                try {
                    $targetClass = $meta->getAssociationTargetClass($field['name']);
                    $targetMeta = $this->em->getClassMetadata($targetClass);
                    $idField = $targetMeta->getSingleIdentifierFieldName();
                    $choices = $this->em->getRepository($targetClass)
                        ->createQueryBuilder('choice')
                        ->orderBy('choice.' . $idField, 'ASC')
                        ->setMaxResults($field['maxResults'])
                        ->getQuery()
                        ->getResult();
                } catch (\Throwable) {
                    $idField = 'id';
                    $choices = [];
                }

                $result[$filter->getName()][$field['name']] = [
                    'choices' => $choices,
                    'idField' => $idField,
                    'choiceLabel' => $field['choiceLabel'],
                ];
            }
        }

        return $result;
    }

    /** @return array<int|string, string> */
    private function resolveSelectChoices(SelectFilter $filter): array
    {
        $raw = $filter->getRawOptions();

        if (\is_array($raw)) {
            return $raw;
        }

        if (\is_string($raw) && \is_a($raw, \BackedEnum::class, true)) {
            $choices = [];
            foreach ($raw::cases() as $case) {
                $choices[$case->value] = \method_exists($case, 'label') ? $case->label() : $case->name;
            }

            return $choices;
        }

        if ($raw instanceof \Closure) {
            try {
                $resolved = $raw($this->em);
            } catch (\Throwable) {
                return [];
            }
            if (!\is_array($resolved) || $resolved === []) {
                return [];
            }
            $first = \reset($resolved);
            if (!\is_object($first)) {
                return $resolved;
            }
            try {
                $idField = $this->em->getClassMetadata($first::class)->getSingleIdentifierFieldName();
            } catch (\Exception) {
                $idField = 'id';
            }
            $choices = [];
            foreach ($resolved as $entity) {
                try {
                    $id = $this->accessor->getValue($entity, $idField);
                } catch (\Throwable) {
                    continue;
                }
                $choices[$id] = (string) $entity;
            }

            return $choices;
        }

        return [];
    }

    #[LiveAction]
    public function togglePoll(): void
    {
        $this->pollPaused = !$this->pollPaused;
    }

    #[LiveAction]
    public function resetFilters(): void
    {
        $this->filters = [];
        $this->page = 1;
        $this->showDeleted = false;
        $this->tab = '';
        $this->groupBy = '';
        $this->groupDir = 'asc';
        $this->total = null;
    }

    #[LiveAction]
    public function switchTab(string $tab): void
    {
        $this->tab = $tab;
        $this->page = 1;
        $this->total = null;
    }

    #[LiveAction]
    public function setGroup(string $field): void
    {
        if ($this->groupBy === $field) {
            $this->groupDir = $this->groupDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->groupBy = $field;
            $this->groupDir = 'asc';
        }
        $this->page = 1;
        $this->total = null;
    }

    #[LiveAction]
    public function addQueryBuilderRule(#[LiveArg] string $filter): void
    {
        $definition = $this->getQueryBuilderFilter($filter);
        $state = $this->filters[$filter] ?? $definition->getDefaultValue();
        if (!\is_array($state)) {
            $state = $definition->getDefaultValue();
        }
        $default = $definition->getDefaultValue();
        $state['combinator'] = ($state['combinator'] ?? 'and') === 'or' ? 'or' : 'and';
        $state['rules'] = \is_array($state['rules'] ?? null) ? array_values($state['rules']) : [];
        if ($default['rules'] !== []) {
            $state['rules'][] = $default['rules'][0];
        }
        $this->filters[$filter] = $state;
        $this->page = 1;
        $this->total = null;
    }

    #[LiveAction]
    public function removeQueryBuilderRule(#[LiveArg] string $filter, #[LiveArg] int $index): void
    {
        $this->getQueryBuilderFilter($filter);
        $state = $this->filters[$filter] ?? null;
        if (!\is_array($state) || !\is_array($state['rules'] ?? null)) {
            return;
        }

        unset($state['rules'][$index]);
        $state['rules'] = array_values($state['rules']);
        $this->filters[$filter] = $state;
        $this->page = 1;
        $this->total = null;
    }

    private function getQueryBuilderFilter(string $name): QueryBuilderFilter
    {
        $filters = $this->getResource()->configureFilters();
        $filter = $filters->has($name) ? $filters->get($name) : null;
        if (!$filter instanceof QueryBuilderFilter) {
            throw new \InvalidArgumentException(sprintf('Query builder filter "%s" is not configured.', $name));
        }

        return $filter;
    }

    private function buildQueryBuilder(): \Doctrine\ORM\QueryBuilder
    {
        $resource = $this->getResource();

        $sort = $this->sort;
        $dir = $this->dir;
        if ($resource->isReorderable() && $sort === '') {
            $sort = $resource->getReorderField();
            $dir = 'ASC';
        }

        return $resource->buildFilteredQueryBuilder($this->em, $resource->configureFields(), [
            'q' => $this->q,
            'sort' => $sort,
            'dir' => $dir,
            'filters' => $this->filters,
            'showDeleted' => $this->showDeleted,
            'tab' => $this->tab,
        ]);
    }

    /** @return list<object> */
    private function getPageEntities(): array
    {
        if (null !== $this->pageEntities) {
            return $this->pageEntities;
        }

        $this->normalizePage();

        return $this->pageEntities = $this->buildQueryBuilder()
            ->setMaxResults($this->getPerPage())
            ->setFirstResult(($this->page - 1) * $this->getPerPage())
            ->getQuery()
            ->getResult();
    }

    private function normalizePage(): void
    {
        $this->page = max(1, $this->page);
        $this->page = min($this->page, $this->getLastPage());
    }

    private function getLastPage(): int
    {
        return max(1, (int) ceil($this->getTotal() / $this->getPerPage()));
    }
}
