<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CollectionComparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;
use Sensiolabs\LumineAdminBundle\DataProvider\InMemoryCriteriaEvaluator;

/**
 * Unit coverage for the promoted Sensiolabs\LumineAdminBundle\DataProvider\InMemoryCriteriaEvaluator
 * (BKL-275): operator matching, AND/OR composites, alias-stripping, the
 * BackedEnum record-side normalization, and the documented association/
 * collection LogicException.
 */
final class InMemoryCriteriaEvaluatorTest extends TestCase
{
    public function testContainsOperatorIsCaseInsensitiveSubstring(): void
    {
        $record = new EvaluatorFixtureRecord(city: 'Barcelona');

        self::assertTrue($this->evalMatches(new Comparison('e.city', Operator::Contains, 'ARC'), $record));
        self::assertFalse($this->evalMatches(new Comparison('e.city', Operator::Contains, 'xyz'), $record));
    }

    public function testEqualOperatorMatchesExactValue(): void
    {
        $record = new EvaluatorFixtureRecord(city: 'Paris');

        self::assertTrue($this->evalMatches(new Comparison('e.city', Operator::Equal, 'Paris'), $record));
        self::assertFalse($this->evalMatches(new Comparison('e.city', Operator::Equal, 'paris'), $record));
    }

    public function testInOperatorMatchesWhenValueIsInList(): void
    {
        $record = new EvaluatorFixtureRecord(city: 'Rome');

        self::assertTrue($this->evalMatches(new Comparison('e.city', Operator::In, ['Rome', 'Madrid']), $record));
        self::assertFalse($this->evalMatches(new Comparison('e.city', Operator::In, ['Berlin', 'Madrid']), $record));
    }

    public function testBetweenOperatorMatchesInclusiveBounds(): void
    {
        $record = new EvaluatorFixtureRecord(temperature: 15.0);

        self::assertTrue($this->evalMatches(new Comparison('e.temperature', Operator::Between, [10.0, 20.0]), $record));
        self::assertTrue($this->evalMatches(new Comparison('e.temperature', Operator::Between, [15.0, 20.0]), $record));
        self::assertFalse($this->evalMatches(new Comparison('e.temperature', Operator::Between, [16.0, 20.0]), $record));
    }

    public function testIsNullOperatorMatchesNullProperty(): void
    {
        $record = new EvaluatorFixtureRecord(note: null);

        self::assertTrue($this->evalMatches(new Comparison('e.note', Operator::IsNull), $record));
        self::assertFalse($this->evalMatches(new Comparison('e.note', Operator::IsNotNull), $record));

        $withNote = new EvaluatorFixtureRecord(note: 'hello');
        self::assertFalse($this->evalMatches(new Comparison('e.note', Operator::IsNull), $withNote));
        self::assertTrue($this->evalMatches(new Comparison('e.note', Operator::IsNotNull), $withNote));
    }

    public function testCompositeAndRequiresEveryChildToMatch(): void
    {
        $record = new EvaluatorFixtureRecord(city: 'Rome', temperature: 25.0);

        $composite = new CompositeExpression(Combinator::And, [
            new Comparison('e.city', Operator::Equal, 'Rome'),
            new Comparison('e.temperature', Operator::GreaterThan, 20.0),
        ]);
        self::assertTrue($this->evalMatches($composite, $record));

        $failing = new CompositeExpression(Combinator::And, [
            new Comparison('e.city', Operator::Equal, 'Rome'),
            new Comparison('e.temperature', Operator::GreaterThan, 30.0),
        ]);
        self::assertFalse($this->evalMatches($failing, $record));
    }

    public function testCompositeOrRequiresAtLeastOneChildToMatch(): void
    {
        $record = new EvaluatorFixtureRecord(city: 'Rome', temperature: 25.0);

        $composite = new CompositeExpression(Combinator::Or, [
            new Comparison('e.city', Operator::Equal, 'Berlin'),
            new Comparison('e.temperature', Operator::GreaterThan, 20.0),
        ]);
        self::assertTrue($this->evalMatches($composite, $record));

        $failing = new CompositeExpression(Combinator::Or, [
            new Comparison('e.city', Operator::Equal, 'Berlin'),
            new Comparison('e.temperature', Operator::GreaterThan, 30.0),
        ]);
        self::assertFalse($this->evalMatches($failing, $record));
    }

    public function testPropertyNameStripsMatchingAliasPrefix(): void
    {
        self::assertSame('city', InMemoryCriteriaEvaluator::propertyName('e.city', 'e'));
    }

    public function testPropertyNameFallsBackToSegmentAfterLastDotWhenAliasDiffers(): void
    {
        self::assertSame('city', InMemoryCriteriaEvaluator::propertyName('other.city', 'e'));
    }

    public function testPropertyNameReturnsFieldUnchangedWhenNoDotPresent(): void
    {
        self::assertSame('city', InMemoryCriteriaEvaluator::propertyName('city', 'e'));
    }

    public function testBackedEnumRecordSideIsNormalizedToItsValueForEqualComparison(): void
    {
        $record = new EvaluatorFixtureRecord(condition: EvaluatorFixtureCondition::Sunny);

        self::assertTrue($this->evalMatches(new Comparison('e.condition', Operator::Equal, 'Sunny'), $record));
        self::assertFalse($this->evalMatches(new Comparison('e.condition', Operator::Equal, 'Rainy'), $record));
    }

    public function testAssociationComparisonThrowsLogicException(): void
    {
        $record = new EvaluatorFixtureRecord(city: 'Paris');

        $this->expectException(\LogicException::class);

        $this->evalMatches(new Comparison('e.owner', Operator::Equal, 1, association: true), $record);
    }

    public function testCollectionComparisonThrowsLogicException(): void
    {
        $record = new EvaluatorFixtureRecord(city: 'Paris');

        $this->expectException(\LogicException::class);

        $this->evalMatches(new CollectionComparison('e.tags', 'id', Operator::In, [1, 2]), $record);
    }

    private function evalMatches(\Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Expression $expression, object $record): bool
    {
        $query = new GenericDataQuery(EvaluatorFixtureRecord::class);
        $query->where($expression);

        return InMemoryCriteriaEvaluator::matches($query, $record);
    }
}

/**
 * @internal
 */
enum EvaluatorFixtureCondition: string
{
    case Sunny = 'Sunny';
    case Rainy = 'Rainy';
}

/**
 * @internal
 */
final class EvaluatorFixtureRecord
{
    public function __construct(
        public string $city = '',
        public float $temperature = 0.0,
        public ?string $note = null,
        public EvaluatorFixtureCondition $condition = EvaluatorFixtureCondition::Sunny,
    ) {
    }
}
