<?php

declare(strict_types=1);

namespace Patih\Trace\Export;

use Patih\Trace\Trace;

final class MarkdownExporter extends AbstractExporter
{
    public function export(Trace $trace): string
    {
        $out = [];
        if ($trace->rounding !== null) {
            $out[] = '_' . $this->label('meta.rounding') . ': ' . $trace->rounding . '_';
            $out[] = '';
        }
        foreach ($trace->steps as $step) {
            $out[] = '### ' . $this->title($step);
            $out[] = '';
            if ($step->columns !== []) {
                $header = array_map(fn(string $c): string => $this->cell($this->label($c)), $step->columns);
                $out[] = '| | ' . implode(' | ', $header) . ' |';
                $out[] = '|---|' . str_repeat('---|', count($header));
                foreach ($step->rows as $label => $cells) {
                    $out[] = '| ' . $this->cell((string) $label) . ' | '
                        . implode(' | ', array_map(fn(int|float|string $v): string => $this->cell($this->format($v)), $cells)) . ' |';
                }
                $out[] = '';
            }
            foreach ($step->meta as $key => $value) {
                $out[] = '- **' . $this->label($key) . '**: ' . $this->format($value);
            }
            if ($step->meta !== []) {
                $out[] = '';
            }
        }

        return implode("\n", $out);
    }

    private function cell(string $text): string
    {
        return str_replace(['|', "\n"], ['\\|', ' '], $text);
    }
}
