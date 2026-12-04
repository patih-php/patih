<?php

declare(strict_types=1);

namespace Patih\Weighting;

enum AhpMethod
{
    /** Column-normalize, then average rows; λmax = Σ colsum × priority. Common in Indonesian AHP texts. */
    case ColumnMean;

    /** Principal eigenvector by power iteration (Saaty). */
    case Eigenvector;
}
