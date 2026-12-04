<?php

declare(strict_types=1);

namespace Patih\Trace\Export;

use Patih\Trace\Trace;

interface Exporter
{
    public function export(Trace $trace): string;
}
