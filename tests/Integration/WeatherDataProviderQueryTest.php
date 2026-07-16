<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Integration;

use App\Weather\WeatherCondition;
use App\Weather\WeatherDataProvider;
use App\Weather\WeatherForecast;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineOrmDataProvider;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;

/**
 * BKL-275 perimeter C — the load-bearing proof that WeatherDataProvider
 * receives a PLAIN, production-typed {@see GenericDataQuery} (never a
 * test-only subtype) and actually filters/sorts/paginates against it via
 * InMemoryCriteriaEvaluator, exactly like the reference InMemoryDataProvider
 * (see CustomDataProviderTest::testProviderExecutesPlainGenericDataQueryFilterSortAndPagination).
 *
 * DoctrineOrmDataProvider is final and cannot be mocked, so a real instance
 * (backed by a stubbed EntityManagerInterface it never actually calls for
 * WeatherForecast queries) stands in for delegation targets.
 */
final class WeatherDataProviderQueryTest extends TestCase
{
    public function testFiltersSortsAndPaginatesThroughPlainGenericDataQuery(): void
    {
        $provider = new WeatherDataProvider($this->realDoctrineProvider());

        $query = new GenericDataQuery(WeatherForecast::class);
        $query->where(new Comparison('e.city', Operator::Contains, 's'));
        $query->addSort('e.city', 'ASC');
        $query->setPage(1, 5);

        $result = array_values(iterator_to_array($provider->findCollection($query)));

        // Cities containing "s" case-insensitively among the fixture's 10
        // cities (Paris, London, Madrid, Berlin, Rome, Amsterdam, Brussels,
        // Stockholm, Lisbon, Athens): Paris, Amsterdam, Brussels, Stockholm,
        // Lisbon, Athens — 6 cities x 7 forecast days (FORECAST_HORIZON_DAYS)
        // = 42 matches, well past the page-size-5 boundary.
        self::assertCount(5, $result);

        foreach ($result as $forecast) {
            self::assertInstanceOf(WeatherForecast::class, $forecast);
            self::assertStringContainsString('s', mb_strtolower($forecast->city));
        }

        $cities = array_map(static fn (WeatherForecast $f): string => $f->city, $result);
        $sorted = $cities;
        sort($sorted, SORT_STRING);
        self::assertSame($sorted, $cities, 'Results must be sorted by city ASC.');

        $countQuery = new GenericDataQuery(WeatherForecast::class);
        $countQuery->where(new Comparison('e.city', Operator::Contains, 's'));

        self::assertSame(
            42,
            $provider->countCollection($countQuery),
            'countCollection must return the full unpaginated match count (6 matching cities x 7-day horizon).',
        );
    }

    public function testDefaultPathWithNoSortReturnsUnsortedInsertionOrder(): void
    {
        $provider = new WeatherDataProvider($this->realDoctrineProvider());

        $query = new GenericDataQuery(WeatherForecast::class);

        $all = array_values(iterator_to_array($provider->findCollection($query)));
        $unpaged = $provider->getForecasts();

        // WeatherDataProvider::filterAndSort() returns $filtered unchanged
        // when getSorts() === [] — read from WeatherDataProvider.php: no
        // sorts means no usort() call, so the original fixture insertion
        // order (city block order, id ascending within each) is preserved.
        // Only the first page (default itemsPerPage=25) is observable here.
        self::assertSame(
            array_map(static fn (WeatherForecast $f): int => $f->id, \array_slice($unpaged, 0, 25)),
            array_map(static fn (WeatherForecast $f): int => $f->id, $all),
            'With no recorded sort, findCollection must preserve the original fixture insertion order.',
        );
    }

    public function testEnumEqualComparisonAsEmittedBySelectFilterMatchesOnlySameCondition(): void
    {
        $provider = new WeatherDataProvider($this->realDoctrineProvider());

        // SelectFilter::apply() (non-multiple branch) sends the raw filter
        // value straight through as a Comparison(field, Operator::Equal,
        // $value) with the default ValueType::Auto — no enum casting, no
        // Decimal hint. A select filter bound to WeatherCondition submits the
        // backed enum's string value (e.g. "Sunny") as $value, matching how
        // Symfony form data arrives for a ChoiceType backed by a BackedEnum.
        $query = new GenericDataQuery(WeatherForecast::class);
        $query->where(new Comparison('e.condition', Operator::Equal, WeatherCondition::Sunny->value));

        $result = array_values(iterator_to_array($provider->findCollection($query)));

        self::assertNotEmpty($result, 'At least one forecast in the deterministic fixture set must be Sunny.');
        foreach ($result as $forecast) {
            self::assertSame(WeatherCondition::Sunny, $forecast->condition);
        }

        $expectedCount = \count(array_filter(
            $provider->getForecasts(),
            static fn (WeatherForecast $f): bool => $f->condition === WeatherCondition::Sunny,
        ));
        self::assertSame($expectedCount, $provider->countCollection($query));
    }

    public function testCapturedExpressionTreeMatchesWhatWasRecorded(): void
    {
        $query = new GenericDataQuery(WeatherForecast::class);
        $comparison = new Comparison('e.city', Operator::Contains, 'ar');
        $query->where($comparison);

        self::assertSame([$comparison], $query->getExpressions());
    }

    /**
     * DoctrineOrmDataProvider is final and cannot be mocked with expects(),
     * so delegation is proven via its own distinguishing behavior instead:
     * DoctrineOrmDataProvider::findCollection()/countCollection() throw
     * InvalidArgumentException for anything that is not a DoctrineDataQuery
     * (see DoctrineOrmDataProvider.php). A GenericDataQuery for a class other
     * than WeatherForecast must reach that guard — proving WeatherDataProvider
     * routed it to the injected Doctrine provider instead of handling it
     * in-memory (which would instead return an empty/zero result, never throw).
     */
    public function testGenericDataQueryForADifferentClassDelegatesToInjectedProvider(): void
    {
        $provider = new WeatherDataProvider($this->realDoctrineProvider());
        $query = new GenericDataQuery(\stdClass::class);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(DoctrineOrmDataProvider::class);

        $provider->findCollection($query);
    }

    public function testCountCollectionForADifferentClassDelegatesToInjectedProvider(): void
    {
        $provider = new WeatherDataProvider($this->realDoctrineProvider());
        $query = new GenericDataQuery(\stdClass::class);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(DoctrineOrmDataProvider::class);

        $provider->countCollection($query);
    }

    private function realDoctrineProvider(): DoctrineOrmDataProvider
    {
        return new DoctrineOrmDataProvider($this->createStub(EntityManagerInterface::class));
    }
}
