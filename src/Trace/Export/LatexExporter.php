<?php

declare(strict_types=1);

namespace Patih\Trace\Export;

use Patih\Trace\Trace;

/** LaTeX tables using the `booktabs` package (\usepackage{booktabs}). */
final class LatexExporter extends AbstractExporter
{
    public function export(Trace $trace): string
    {
        $out = [];
        if ($trace->rounding !== null) {
            $out[] = '% ' . $this->label('meta.rounding') . ': ' . $trace->rounding;
        }
        foreach ($trace->steps as $step) {
            $out[] = '\\begin{table}[ht]';
            $out[] = '\\centering';
            $out[] = '\\caption{' . $this->esc($this->title($step)) . '}';
            if ($step->columns !== []) {
                $out[] = '\\begin{tabular}{l' . str_repeat('r', count($step->columns)) . '}';
                $out[] = '\\toprule';
                $out[] = ' & ' . implode(' & ', array_map(fn(string $c): string => $this->esc($this->label($c)), $step->columns)) . ' \\\\';
                $out[] = '\\midrule';
                foreach ($step->rows as $label => $cells) {
                    $out[] = $this->esc((string) $label) . ' & '
                        . implode(' & ', array_map(fn(int|float|string $v): string => $this->esc($this->format($v)), $cells)) . ' \\\\';
                }
                $out[] = '\\bottomrule';
                $out[] = '\\end{tabular}';
            }
            foreach ($step->meta as $key => $value) {
                $out[] = '\\par\\smallskip\\noindent ' . $this->esc($this->label($key)) . ': ' . $this->esc($this->format($value));
            }
            $out[] = '\\end{table}';
            $out[] = '';
        }

        return implode("\n", $out);
    }

    private function esc(string $text): string
    {
        return strtr($text, [
            '\\' => '\\textbackslash{}',
            '&' => '\\&', '%' => '\\%', '$' => '\\$', '#' => '\\#', '_' => '\\_',
            '{' => '\\{', '}' => '\\}', '~' => '\\textasciitilde{}', '^' => '\\textasciicircum{}',
        ]);
    }
}
