<?php

declare(strict_types=1);

namespace Patih\Exception;

final class InconsistentPairwise extends PatihException
{
    public static function for(float $cr, float $ci, float $ri, ?string $subject): self
    {
        return new self(sprintf(
            'Pairwise matrix%s is inconsistent: CR = %.4f (> 0.1), CI = %.4f, RI = %.2f. Revise the judgments or call allowInconsistent().',
            $subject !== null ? ' of "' . $subject . '"' : '',
            $cr,
            $ci,
            $ri,
        ));
    }
}
