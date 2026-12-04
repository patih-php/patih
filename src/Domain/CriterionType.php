<?php

declare(strict_types=1);

namespace Patih\Domain;

enum CriterionType: string
{
    case Benefit = 'benefit';
    case Cost = 'cost';
}
