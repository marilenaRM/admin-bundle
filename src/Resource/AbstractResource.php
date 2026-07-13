<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Resource;

use Doctrine\Inflector\InflectorFactory;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ActionGroupCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Action\RowActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Doctrine\LikePattern;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;
use Sensiolabs\LumineAdminBundle\Filter\AbstractFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\FilterLayout;
use Sensiolabs\LumineAdminBundle\Infolist\Infolist;
use Sensiolabs\LumineAdminBundle\SoftDelete\SoftDeletableInterface;
use Sensiolabs\LumineAdminBundle\Table\TableGroupCollection;
use Sensiolabs\LumineAdminBundle\TableTab\TableTabCollection;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Service\Attribute\Required;

abstract class AbstractResource implements LoggerAwareInterface
{
    use LoggerAwareTrait;
    private ?\Closure $badgeCallback = null;
    private string $badgeColor = 'primary';
    private bool $reorderable = false;
    private string $reorderField = 'position';
    private ?int $pollIntervalMs = null;
    /** @var list<string> */ private array $mercureTopics = [];
    protected bool $inlineModalEnabled = false;
    protected ?Security $security = null;
    protected ?EntityManagerInterface $em = null;
    protected ?DataProviderInterface $dataProvider = null;

    public function __construct() {}

    #[Required]
    public function setSecurity(Security $security): void
    {
        $this->security = $security;
    }

    #[Required]
    public function setEntityManager(EntityManagerInterface $em): void
    {
        $this->em = $em;
    }

    #[Required]
    public function setDataProvider(DataProviderInterface $dataProvider): void
    {
        $this->dataProvider = $dataProvider;
    }

    abstract public function getEntityClass(): string;
    abstract public function configureFields(): FieldCollection;
    abstract public function configureActions(): ActionCollection;

    public function configureInfolist(): ?Infolist
    {
        return null;
    }

    /**
     * Bundle capabilities this resource's pages demonstrate.
     *
     * Each descriptor is an associative array:
     *   - key:   stable identifier for the feature
     *   - label: translatable label (translation key or literal text)
     *   - doc:   optional URL to the related documentation page
     *
     * Returning an empty list (the default) renders no showcase callout, so the
     * hook is fully backward compatible.
     *
     * @return list<array{key: string, label: string, doc?: string}>
     */
    public function getShowcasedFeatures(): array
    {
        return [];
    }

    /**
     * Returns extra options merged into createForm() for the given operation.
     *
     * Override this method to pass validation groups or any other Symfony Form
     * options that differ between create and edit:
     *
     *   public function configureFormOptions(string $operation): array
     *   {
     *       return match ($operation) {
     *           'create' => ['validation_groups' => ['Default', 'create']],
     *           'edit'   => ['validation_groups' => ['Default', 'edit']],
     *           default  => [],
     *       };
     *   }
     *
     * @param string $operation One of 'create', 'edit', 'modal_create', 'modal_edit'
     * @return array<string, mixed>
     */
    public function configureFormOptions(string $operation): array
    {
        return [];
    }

    /**
     * @return bool|string|\Symfony\Component\ExpressionLanguage\Expression
     */
    public function canCreate(): bool|string|object
    {
        return true;
    }

    /**
     * @return bool|string|\Symfony\Component\ExpressionLanguage\Expression
     */
    public function canEdit(): bool|string|object
    {
        return true;
    }

    /**
     * @return bool|string|\Symfony\Component\ExpressionLanguage\Expression
     */
    public function canDelete(): bool|string|object
    {
        return true;
    }

    /**
     * @return bool|string|\Symfony\Component\ExpressionLanguage\Expression
     */
    public function canShow(): bool|string|object
    {
        return true;
    }

    public function canEditRecord(object $record): bool
    {
        return true;
    }

    public function canDeleteRecord(object $record): bool
    {
        return true;
    }

    /**
     * @return bool|string|\Symfony\Component\ExpressionLanguage\Expression
     */
    public function canForceDelete(): bool|string|object
    {
        return true;
    }

    public function canForceDeleteRecord(object $record): bool
    {
        return true;
    }

    public function canShowRecord(object $record): bool
    {
        return true;
    }

    public function configureFilters(): FilterCollection
    {
        return FilterCollection::make();
    }

    public function getFilterLayout(): FilterLayout
    {
        return FilterLayout::Inline;
    }

    /** @return list<StatsCard> */
    public function configureListWidgets(): array
    {
        return [];
    }

    public function configureTableTabs(): TableTabCollection
    {
        return TableTabCollection::make();
    }

    public function configureTableGroups(): TableGroupCollection
    {
        return TableGroupCollection::make();
    }

    public function configureBulkActions(): BulkActionCollection
    {
        return BulkActionCollection::make();
    }

    public function configureRowActions(): RowActionCollection
    {
        return RowActionCollection::make();
    }

    public function configureModalActions(): ModalActionCollection
    {
        return ModalActionCollection::make();
    }

    public function configureActionGroups(): ActionGroupCollection
    {
        return ActionGroupCollection::make();
    }

    /**
     * Returns the names of association fields to copy during replication.
     * By default no associations are copied (only scalar fields).
     *
     * @return list<string>
     */
    public function configureReplicateFields(): array
    {
        return [];
    }

    /** @return list<class-string<\Sensiolabs\LumineAdminBundle\Relation\AbstractRelationManager>> */
    public function configureRelationManagers(): array
    {
        return [];
    }

    public function findDataCollection(): \Doctrine\ORM\QueryBuilder
    {
        return $this->em->getRepository($this->getEntityClass())->createQueryBuilder('e');
    }

    public function findDataItem(int|string $id): ?object
    {
        return $this->dataProvider->findOne($this->getEntityClass(), $id);
    }

    public function getEntityIdentifier(object $entity): string|int
    {
        return $entity->getId() ?? throw new \LogicException(sprintf('Entity "%s" has no identifier.', $entity::class));
    }

    public function getEntityLabel(object $entity): string
    {
        if (method_exists($entity, '__toString')) {
            $label = trim((string) $entity);
            if ($label !== '') {
                return $label;
            }
        }

        foreach (['name', 'title', 'label', 'number', 'code', 'reference', 'email'] as $property) {
            $getter = 'get' . ucfirst($property);
            if (!method_exists($entity, $getter)) {
                continue;
            }

            $value = $entity->{$getter}();
            if (\is_scalar($value) || $value instanceof \Stringable) {
                $label = trim((string) $value);
                if ($label !== '') {
                    return $label;
                }
            }
        }

        return '#' . $this->getEntityIdentifier($entity);
    }

    public function isSoftDeletable(): bool
    {
        $entityClass = $this->getEntityClass();
        if (is_a($entityClass, SoftDeletableInterface::class, true)) {
            return true;
        }
        $ref = new \ReflectionClass($entityClass);
        if (!$ref->hasProperty('deletedAt')) {
            return false;
        }
        $type = $ref->getProperty('deletedAt')->getType();
        if (!$type instanceof \ReflectionNamedType) {
            return false;
        }

        return $type->allowsNull() && in_array($type->getName(), [\DateTimeImmutable::class, \DateTimeInterface::class], true);
    }

    public function isEntityDeleted(object $entity): bool
    {
        if ($entity instanceof SoftDeletableInterface) {
            return $entity->getDeletedAt() !== null;
        }
        $ref = new \ReflectionClass($entity);
        if (!$ref->hasProperty('deletedAt')) {
            return false;
        }
        return $ref->getProperty('deletedAt')->getValue($entity) !== null;
    }

    public function softDelete(object $entity): void
    {
        if ($entity instanceof SoftDeletableInterface) {
            $entity->setDeletedAt(new \DateTimeImmutable());
            return;
        }
        (new \ReflectionClass($entity))->getProperty('deletedAt')->setValue($entity, new \DateTimeImmutable());
    }

    public function restore(object $entity): void
    {
        if ($entity instanceof SoftDeletableInterface) {
            $entity->setDeletedAt(null);
            return;
        }
        (new \ReflectionClass($entity))->getProperty('deletedAt')->setValue($entity, null);
    }

    public function countDataCollection(): int
    {
        $qb = $this->findDataCollection();
        $alias = $this->resolveRootAlias($qb);

        if ($this->isSoftDeletable()) {
            $qb->andWhere($alias . '.deletedAt IS NULL');
        }

        return $this->dataProvider->countCollection(new DoctrineDataQuery($qb));
    }

    /**
     * @param array{q?: string, sort?: string, dir?: string, filters?: array<string, mixed>, showDeleted?: bool, tab?: string} $criteria
     */
    public function buildFilteredQueryBuilder(
        EntityManagerInterface $em,
        FieldCollection $fields,
        array $criteria,
    ): QueryBuilder {
        $idField = $em->getClassMetadata($this->getEntityClass())->getSingleIdentifierFieldName();
        $qb = $this->findDataCollection();
        $alias = $this->resolveRootAlias($qb);

        /** @var array<string, string> $joinRegistry */
        $joinRegistry = [];
        $ensureJoin = function (string $relation) use ($qb, $alias, &$joinRegistry): string {
            $key = $alias . '.' . $relation;
            if (!isset($joinRegistry[$key])) {
                $joinAlias = 'rel_' . $relation;
                $qb->leftJoin($key, $joinAlias);
                $joinRegistry[$key] = $joinAlias;
            }
            return $joinRegistry[$key];
        };

        if ($this->isSoftDeletable() && !($criteria['showDeleted'] ?? false)) {
            $qb->andWhere($alias . '.deletedAt IS NULL');
        }

        $activeTabName = (string) ($criteria['tab'] ?? '');
        if ($activeTabName !== '') {
            $tabs = $this->configureTableTabs();
            if ($tabs->has($activeTabName)) {
                $callback = $tabs->get($activeTabName)->getQueryCallback();
                if ($callback !== null) {
                    $callback($qb);
                }
            }
        }

        $q = trim($criteria['q'] ?? '');
        $searchableFields = $fields->getSearchableFields($this->security);
        if ($q !== '' && $searchableFields !== []) {
            $conditions = [];
            foreach ($searchableFields as $field) {
                $conditions[] = sprintf('LOWER(%s.%s) LIKE LOWER(:q)', $alias, $field->getName());
            }
            $qb->andWhere(implode(' OR ', $conditions))->setParameter('q', LikePattern::contains($q));
        }

        $activeFilters = $criteria['filters'] ?? [];
        foreach ($this->configureFilters()->all() as $filter) {
            $value = $filter->extractFromFilters($activeFilters);
            if (!$filter->isEmpty($value)) {
                if ($filter instanceof AbstractFilter) {
                    $filterField = $filter->getField();
                    if (str_contains($filterField, '.')) {
                        [$relation, $relField] = explode('.', $filterField, 2);
                        $meta = $em->getClassMetadata($this->getEntityClass());
                        if ($meta->hasAssociation($relation)) {
                            $joinAlias = $ensureJoin($relation);
                            $filter = $filter->withAlias($joinAlias)->withField($relField);
                        } else {
                            continue;
                        }
                    } elseif ($filter->getAlias() === 'e') {
                        $filter = $filter->withAlias($alias);
                    }
                }
                $filter->apply(new DoctrineDataQuery($qb), $value);
            }
        }

        $sort = (string) ($criteria['sort'] ?? '');
        $dir = strtoupper((string) ($criteria['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        if ($sort !== '') {
            if (str_contains($sort, '.')) {
                [$relation, $relField] = explode('.', $sort, 2);
                $meta = $em->getClassMetadata($this->getEntityClass());
                if ($meta->hasAssociation($relation)) {
                    $joinAlias = $ensureJoin($relation);
                    $qb->orderBy($joinAlias . '.' . $relField, $dir);
                } else {
                    $qb->orderBy($alias . '.' . $idField, 'DESC');
                }
            } elseif ($fields->has($sort)) {
                $sortField = $fields->get($sort);
                if ($sortField->isSortable() && !$sortField->isHidden($this->security)) {
                    $qb->orderBy($alias . '.' . $sort, $dir);
                } else {
                    $qb->orderBy($alias . '.' . $idField, 'DESC');
                }
            } else {
                $qb->orderBy($alias . '.' . $idField, 'DESC');
            }
        } else {
            $qb->orderBy($alias . '.' . $idField, 'DESC');
        }

        return $qb;
    }

    /**
     * BKL-268: extracted from the near-identical blocks in
     * ResourceListComponent::buildGenericDataQuery() and the `$em === null`
     * branch of AdminController::export() (review-debt BKL-266, finding 3).
     * ORM-agnostic counterpart to {@see buildFilteredQueryBuilder()}, used when
     * no EntityManager is available: same soft-delete guard, OR/Contains
     * free-text search, filter loop, and sort resolution, expressed as a
     * neutral {@see GenericDataQuery} instead of a Doctrine QueryBuilder.
     *
     * Like buildFilteredQueryBuilder(), this method is agnostic of reorderable
     * defaults and table tabs — callers that need the reorderable fallback
     * (ResourceListComponent) must resolve `sort`/`dir` before building
     * $criteria, exactly as buildQueryBuilder() does for the Doctrine path.
     * Table tabs and relation filters/sorts (field containing '.') require a
     * Doctrine join and are unsupported on this path — same degradation as
     * before extraction.
     *
     * @param array{q?: string, sort?: string, dir?: string, filters?: array<string, mixed>, showDeleted?: bool} $criteria
     */
    public function buildGenericDataQuery(FieldCollection $fields, array $criteria): GenericDataQuery
    {
        $query = new GenericDataQuery($this->getEntityClass());

        if ($this->isSoftDeletable() && !($criteria['showDeleted'] ?? false)) {
            $query->where(new Comparison('e.deletedAt', Operator::IsNull));
        }

        $q = trim($criteria['q'] ?? '');
        $searchableFields = $fields->getSearchableFields($this->security);
        if ($q !== '' && $searchableFields !== []) {
            $conditions = [];
            foreach ($searchableFields as $field) {
                $conditions[] = new Comparison('e.' . $field->getName(), Operator::Contains, $q);
            }
            $query->where(new CompositeExpression(Combinator::Or, $conditions));
        }

        $activeFilters = $criteria['filters'] ?? [];
        foreach ($this->configureFilters()->all() as $filter) {
            $value = $filter->extractFromFilters($activeFilters);
            if (!$filter->isEmpty($value)) {
                $filter->apply($query, $value);
            }
        }

        $sort = (string) ($criteria['sort'] ?? '');
        $dir = strtoupper((string) ($criteria['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $applied = false;
        if ($sort !== '' && !str_contains($sort, '.') && $fields->has($sort)) {
            $sortField = $fields->get($sort);
            if ($sortField->isSortable() && !$sortField->isHidden($this->security)) {
                $query->addSort('e.' . $sort, $dir);
                $applied = true;
            }
        }
        if (!$applied) {
            $query->addSort('e.id', 'DESC');
        }

        return $query;
    }

    private function resolveRootAlias(QueryBuilder $qb): string
    {
        $rootAliases = $qb->getRootAliases();
        $alias = $rootAliases[0] ?? null;
        if ($alias === null || $alias === '') {
            throw new \LogicException(sprintf(
                'Resource "%s" returned a QueryBuilder from findDataCollection() without any usable root alias. The query builder must define a root entity (e.g. createQueryBuilder(\'product\')).',
                static::class,
            ));
        }

        return $alias;
    }

    public function poll(int $intervalMs): static
    {
        if ($this->mercureTopics !== [] || ($this->readAttribute()?->mercureTopics ?? []) !== []) {
            throw new \LogicException('Cannot use poll() and mercure() on the same resource. Choose one refresh strategy.');
        }
        if ($intervalMs < 5_000) {
            throw new \InvalidArgumentException('Poll interval must be at least 5000ms.');
        }
        $this->pollIntervalMs = $intervalMs;

        return $this;
    }

    public function getPollInterval(): ?int
    {
        return $this->pollIntervalMs;
    }

    public function mercure(string ...$topics): static
    {
        if ([] === $topics) {
            throw new \InvalidArgumentException('mercure() requires at least one topic.');
        }
        if ($this->pollIntervalMs !== null) {
            throw new \LogicException('Cannot use mercure() and poll() on the same resource. Choose one refresh strategy.');
        }
        if (\class_exists(\Symfony\Component\Mercure\HubInterface::class) === false) {
            throw new \LogicException('mercure() requires the Mercure hub. Install symfony/mercure-bundle (or symfony/ux-mercure) to use it.');
        }
        $this->mercureTopics = array_values($topics);

        return $this;
    }

    /** @return list<string> */
    public function getMercureTopics(): array
    {
        if ($this->mercureTopics !== []) {
            return $this->mercureTopics;
        }

        $attrTopics = $this->readAttribute()?->mercureTopics ?? [];
        if ($attrTopics === []) {
            return [];
        }

        if (\class_exists(\Symfony\Component\Mercure\HubInterface::class) === false) {
            throw new \LogicException('mercureTopics in #[AsAdminResource] requires the Mercure hub. Install symfony/mercure-bundle (or symfony/ux-mercure) to use it.');
        }
        if ($this->pollIntervalMs !== null) {
            throw new \LogicException('Cannot use mercureTopics and poll() on the same resource. Choose one refresh strategy.');
        }

        return $attrTopics;
    }

    public function inlineModal(): static
    {
        $this->inlineModalEnabled = true;

        return $this;
    }

    public function isInlineModal(): bool
    {
        return $this->inlineModalEnabled;
    }

    public function reorderable(string $field = 'position'): static
    {
        $this->reorderable = true;
        $this->reorderField = $field;

        return $this;
    }

    public function isReorderable(): bool
    {
        return $this->reorderable;
    }

    public function getReorderField(): string
    {
        return $this->reorderField;
    }

    protected function setBadge(callable $callback): self
    {
        $this->badgeCallback = $callback(...);

        return $this;
    }

    protected function setBadgeColor(string $color): self
    {
        $this->badgeColor = $color;

        return $this;
    }

    public function resolveBadgeColor(): string
    {
        return $this->badgeColor;
    }

    public function resolveBadge(): int
    {
        if ($this->badgeCallback === null) {
            return 0;
        }

        try {
            return (int) ($this->badgeCallback)($this->em);
        } catch (\Throwable $e) {
            $this->logger?->warning('resolveBadge() threw an exception in resource "{resource}": {message}', [
                'resource' => static::class,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            return 0;
        }
    }

    public function getLabel(): string
    {
        return $this->getPluralLabel();
    }

    public function getPluralLabel(): string
    {
        $attr = $this->readAttribute();

        if ($attr !== null && $attr->pluralLabel !== '') {
            return $attr->pluralLabel;
        }

        if ($attr !== null && $attr->label !== '') {
            return $attr->label;
        }

        $shortName = (new \ReflectionClass($this))->getShortName();
        $name = preg_replace('/Resource$/', '', $shortName) ?? $shortName;

        return InflectorFactory::create()->build()->pluralize($name);
    }

    public function getSlug(): string
    {
        $attr = $this->readAttribute();
        if ($attr !== null && $attr->slug !== '') {
            return $attr->slug;
        }

        $entityShortName = (new \ReflectionClass($this->getEntityClass()))->getShortName();
        return strtolower($entityShortName);
    }

    public function getIcon(): string
    {
        return $this->readAttribute()?->icon ?? 'squares-2x2';
    }

    public function getOrder(): int
    {
        return $this->readAttribute()?->order ?? 0;
    }

    public function getPerPage(): int
    {
        $perPage = $this->readAttribute()?->perPage ?? 15;
        if ($perPage < 1) {
            throw new \LogicException(sprintf('Resource "%s" must configure a positive per-page value.', static::class));
        }

        return $perPage;
    }

    public function isGloballySearchable(): bool
    {
        return false;
    }

    /** @return list<string> */
    public function configureGlobalSearchFields(): array
    {
        return [];
    }

    private function readAttribute(): ?AsAdminResource
    {
        $attrs = (new \ReflectionClass($this))->getAttributes(AsAdminResource::class);
        return $attrs !== [] ? $attrs[0]->newInstance() : null;
    }
}
