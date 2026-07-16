<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures;

/**
 * Test-local alias for the promoted, public
 * {@see \Sensiolabs\LumineAdminBundle\DataProvider\InMemoryCriteriaEvaluator}.
 *
 * Kept so existing fixtures/tests referencing this FQCN keep working; all
 * behaviour lives in the promoted class.
 *
 * @internal
 */
final class InMemoryCriteriaEvaluator extends \Sensiolabs\LumineAdminBundle\DataProvider\InMemoryCriteriaEvaluator
{
}
