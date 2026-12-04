<?php

declare(strict_types=1);

namespace Patih\Trace\Compare;

/** Why a published calculation differs from the one Patih computes. */
enum DiscrepancyCause: string
{
    /** Every compared step agrees at full precision. */
    case None = 'none';

    /** Agrees once every step is rounded and fed forward (see Method::roundEachStep()). */
    case Rounding = 'rounding';

    /** Agrees under another variant of the method, optionally together with step rounding. */
    case Variant = 'variant';

    /** No tried rounding or variant reproduces the reference; inspect the first diverging step. */
    case Unexplained = 'unexplained';
}
