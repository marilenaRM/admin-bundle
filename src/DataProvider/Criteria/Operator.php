<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Criteria;

/**
 * Neutral comparison operators used by criteria expressions.
 *
 * Operators always originate from this enum (never from request data),
 * which keeps operator injection structurally impossible.
 */
enum Operator
{
    case Equal;
    case NotEqual;
    case GreaterThan;
    case GreaterThanOrEqual;
    case LessThan;
    case LessThanOrEqual;
    case Contains;
    case NotContains;
    case StartsWith;
    case EndsWith;
    case In;
    case NotIn;
    case Between;
    case IsNull;
    case IsNotNull;
}
