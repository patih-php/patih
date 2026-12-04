<?php

declare(strict_types=1);

namespace Patih\Input;

use Patih\Domain\DecisionMatrix;

interface Adapter
{
    public function toMatrix(): DecisionMatrix;
}
