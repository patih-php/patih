<?php

declare(strict_types=1);

namespace Patih\Weighting;

enum FuzzyAhpMethod
{
    /**
     * Chang's extent analysis (1996): synthetic extents and degrees of possibility. Dominant in Indonesian
     * theses. Known weakness: a criterion can receive weight 0 when it is clearly dominated.
     */
    case Chang;

    /** Buckley's fuzzy geometric mean (1985): never yields zero weights; weights are defuzzified by the centroid. */
    case Buckley;
}
