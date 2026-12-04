<?php

declare(strict_types=1);

namespace Patih\Trace;

/** One recorded calculation step: a titled table plus optional scalar facts. */
final readonly class Step
{
    /**
     * @param string                                    $key     translation key of the step title
     * @param list<string>                              $columns column headers (translation keys or literals)
     * @param array<string, list<int|float|string>>     $rows    row label => cells
     * @param array<string, int|float|string|bool>      $meta    translation key => scalar fact
     * @param string|null                               $subject appended to the title, e.g. a criterion code
     */
    public function __construct(
        public string $key,
        public array $columns = [],
        public array $rows = [],
        public array $meta = [],
        public ?string $subject = null,
    ) {}
}
