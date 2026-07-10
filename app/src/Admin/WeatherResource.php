<?php

declare(strict_types=1);

namespace App\Admin;

use App\Admin\Showcase\ShowcaseFeature;
use App\Weather\WeatherCondition;
use App\Weather\WeatherDataProvider;
use App\Weather\WeatherForecast;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\DateField;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\SelectFilter;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

/**
 * Admin resource for WeatherForecast DTOs.
 *
 * Demonstrates a custom DataProvider without Doctrine ORM — data is served
 * entirely in-memory by WeatherDataProvider.
 *
 * @see \App\Weather\WeatherDataProvider
 */
#[AsAdminResource(label: 'Weather Forecasts', icon: 'tabler:cloud-sun', order: 90, slug: 'weatherforecast')]
final class WeatherResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return WeatherForecast::class;
    }

    public function getShowcasedFeatures(): array
    {
        return ShowcaseFeature::descriptors(
            ShowcaseFeature::CustomDataProvider,
            ShowcaseFeature::Filters,
        );
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('city')
                ->setLabel('City')
                ->setSortable()
                ->setSearchable(),
            TextField::make('country')
                ->setLabel('Country')
                ->setSortable()
                ->setSearchable(),
            DateField::make('date')
                ->setLabel('Date')
                ->setSortable(),
            NumberField::make('minTemp')
                ->setLabel('Min °C')
                ->setSortable(),
            NumberField::make('maxTemp')
                ->setLabel('Max °C')
                ->setSortable(),
            EnumField::forEnum('condition', WeatherCondition::class)
                ->setLabel('Condition')
                ->setSortable(),
            NumberField::make('humidity')
                ->setLabel('Humidity %')
                ->setSortable(),
            NumberField::make('windSpeed')
                ->setLabel('Wind km/h')
                ->setSortable(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }

    public function configureFilters(): FilterCollection
    {
        return FilterCollection::make([
            SelectFilter::make('condition')
                ->setLabel('Condition')
                ->options(WeatherCondition::class),
            TextFilter::make('city')
                ->setLabel('City'),
        ]);
    }

    /**
     * Stores the list criteria in WeatherDataProvider and returns an empty QueryBuilder
     * as a marker for the non-Doctrine flow.
     *
     * WeatherDataProvider detects the empty QB (no root entities) and applies
     * the stored criteria in-memory.
     */
    public function buildFilteredQueryBuilder(
        EntityManagerInterface $em,
        FieldCollection $fields,
        array $criteria,
    ): QueryBuilder {
        if ($this->dataProvider instanceof WeatherDataProvider) {
            $this->dataProvider->setWeatherCriteria($criteria);
        }

        // Return an empty QB (no FROM clause) as a non-Doctrine marker.
        return $em->createQueryBuilder();
    }

    /**
     * WeatherForecast is not a Doctrine entity — this method must never be called.
     * Override to prevent AbstractResource from calling $em->getRepository().
     */
    public function findDataCollection(): QueryBuilder
    {
        throw new \LogicException(
            'WeatherForecast is not a Doctrine entity. '
            . 'Use buildFilteredQueryBuilder() which delegates to WeatherDataProvider.'
        );
    }

    /**
     * Counts all forecasts via WeatherDataProvider (no Doctrine metadata needed).
     */
    public function countDataCollection(): int
    {
        if ($this->dataProvider instanceof WeatherDataProvider) {
            return $this->dataProvider->countWeatherForecasts();
        }

        return 0;
    }

    public function getEntityIdentifier(object $entity): string|int
    {
        if (!$entity instanceof WeatherForecast) {
            throw new \InvalidArgumentException(sprintf('Expected %s, got %s.', WeatherForecast::class, $entity::class));
        }

        return $entity->getId();
    }
}
