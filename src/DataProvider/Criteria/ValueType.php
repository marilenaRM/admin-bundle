<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Criteria;

/**
 * Minimal binding hint for a {@see Comparison} value.
 *
 * Only {@see self::Decimal} carries semantic weight: it tells a Doctrine
 * provider to bind the (string) value as a DECIMAL type, preserving
 * numeric precision on BETWEEN/comparison boundaries. Everything else uses
 * {@see self::Auto}.
 */
enum ValueType
{
    case Auto;
    case Decimal;
}
