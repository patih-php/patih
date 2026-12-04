<?php

declare(strict_types=1);

namespace Patih\Method;

enum CostHandling
{
    /** S_i = Π x_ij^(±w_j): cost criteria use a negative exponent (Kusumadewi et al. 2006; Yoon & Hwang 1995). */
    case NegativeExponent;

    /** Raise the SAW ratio (benefit x/max, cost min/x) to +w_j; ranking equals NegativeExponent, S differs by a constant factor. */
    case NormalizedRatio;
}
