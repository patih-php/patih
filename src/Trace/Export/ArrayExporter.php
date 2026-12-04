<?php

declare(strict_types=1);

namespace Patih\Trace\Export;

use Patih\Trace\Trace;

/** Machine-readable export; `export()` returns JSON, `toArray()` the raw structure (full precision). */
final class ArrayExporter extends AbstractExporter
{
    /** @return array{rounding: string|null, steps: list<array<string, mixed>>} */
    public function toArray(Trace $trace): array
    {
        $steps = [];
        foreach ($trace->steps as $step) {
            $steps[] = [
                'key' => $step->key,
                'title' => $this->title($step),
                'columns' => $step->columns,
                'rows' => $step->rows,
                'meta' => $step->meta,
            ];
        }

        return ['rounding' => $trace->rounding, 'steps' => $steps];
    }

    public function export(Trace $trace): string
    {
        return json_encode($this->toArray($trace), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
