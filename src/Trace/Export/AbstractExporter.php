<?php

declare(strict_types=1);

namespace Patih\Trace\Export;

use Patih\Lang\Lang;
use Patih\Trace\Step;

abstract class AbstractExporter implements Exporter
{
    /**
     * @param string|null $locale    null uses {@see Lang::default()}
     * @param int         $precision display decimals (independent of the calculation rounding policy)
     */
    public function __construct(
        protected readonly ?string $locale = null,
        protected readonly int $precision = 4,
    ) {}

    protected function title(Step $step): string
    {
        $title = Lang::get($step->key, $this->locale);

        return $step->subject !== null ? $title . ' — ' . $step->subject : $title;
    }

    protected function label(string $key): string
    {
        return Lang::get($key, $this->locale);
    }

    protected function format(int|float|string|bool $value): string
    {
        return match (true) {
            is_bool($value) => $this->label($value ? 'meta.yes' : 'meta.no'),
            is_float($value) => number_format($value, $this->precision, '.', ''),
            default => (string) $value,
        };
    }
}
