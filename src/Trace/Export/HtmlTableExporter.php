<?php

declare(strict_types=1);

namespace Patih\Trace\Export;

use Patih\Trace\Trace;

/** Plain semantic HTML with `patih-*` class hooks; bring your own CSS (Bootstrap, Tailwind …). */
final class HtmlTableExporter extends AbstractExporter
{
    public function export(Trace $trace): string
    {
        $out = ['<div class="patih-trace">'];
        if ($trace->rounding !== null) {
            $out[] = '<p class="patih-rounding">' . $this->e($this->label('meta.rounding') . ': ' . $trace->rounding) . '</p>';
        }
        foreach ($trace->steps as $step) {
            $out[] = '<section class="patih-step patih-step-' . $this->e(str_replace('.', '-', $step->key)) . '">';
            $out[] = '<h3>' . $this->e($this->title($step)) . '</h3>';
            if ($step->columns !== []) {
                $out[] = '<table class="patih-table">';
                $out[] = '<thead><tr><th></th>'
                    . implode('', array_map(fn(string $c): string => '<th>' . $this->e($this->label($c)) . '</th>', $step->columns))
                    . '</tr></thead>';
                $out[] = '<tbody>';
                foreach ($step->rows as $label => $cells) {
                    $out[] = '<tr><th scope="row">' . $this->e((string) $label) . '</th>'
                        . implode('', array_map(fn(int|float|string $v): string => '<td>' . $this->e($this->format($v)) . '</td>', $cells))
                        . '</tr>';
                }
                $out[] = '</tbody></table>';
            }
            if ($step->meta !== []) {
                $out[] = '<dl class="patih-meta">';
                foreach ($step->meta as $key => $value) {
                    $out[] = '<dt>' . $this->e($this->label($key)) . '</dt><dd>' . $this->e($this->format($value)) . '</dd>';
                }
                $out[] = '</dl>';
            }
            $out[] = '</section>';
        }
        $out[] = '</div>';

        return implode("\n", $out);
    }

    private function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
