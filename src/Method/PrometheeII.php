<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Weights;
use Patih\Exception\InvalidMatrix;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * PROMETHEE II complete ranking (Brans & Vincke 1985): π(a,b) = Σ w_j·P_j(d_j(a,b)),
 * φ⁺ and φ⁻ averaged over the other m−1 alternatives, score = net flow φ = φ⁺ − φ⁻.
 * Default preference function per criterion: Usual. Thresholds apply to the numeric values (after scale conversion).
 * No normalization step, so `using()` has no effect.
 */
final class PrometheeII extends AbstractMethod
{
    /** @param array<string, Preference> $preferences criterion code => preference function (default Usual) */
    public function __construct(private readonly array $preferences = []) {}

    protected function aggregate(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): array
    {
        $m = count($numeric->alternatives);
        if ($m < 2) {
            throw new InvalidMatrix('PROMETHEE II needs at least two alternatives.');
        }
        foreach (array_keys($this->preferences) as $code) {
            if (!in_array((string) $code, $numeric->criteria, true)) {
                throw new InvalidMatrix(sprintf('Preference function given for unknown criterion "%s".', $code));
            }
        }

        $pi = [];
        foreach ($numeric->alternatives as $a) {
            foreach ($numeric->alternatives as $b) {
                $sum = 0.0;
                if ($a !== $b) {
                    foreach ($matrix->criteria as $criterion) {
                        $d = $numeric->get($a, $criterion->code) - $numeric->get($b, $criterion->code);
                        $d = $criterion->isBenefit() ? $d : -$d;
                        $sum += $weights->get($criterion->code) * ($this->preferences[$criterion->code] ?? Preference::Usual())->value($d);
                    }
                }
                $pi[$a][$b] = $trace->round($sum);
            }
        }
        $trace->record(new Step(
            'promethee.pi',
            $numeric->alternatives,
            array_map(static fn(array $row): array => array_values($row), $pi),
        ));

        $scores = [];
        $flows = [];
        foreach ($numeric->alternatives as $a) {
            $leaving = $trace->round(array_sum($pi[$a]) / ($m - 1));
            $entering = $trace->round(array_sum(array_column($pi, $a)) / ($m - 1));
            $scores[$a] = $trace->round($leaving - $entering);
            $flows[$a] = [$leaving, $entering, $scores[$a]];
        }
        $trace->record(new Step('promethee.flows', ['col.phi_plus', 'col.phi_minus', 'col.phi'], $flows));

        return $scores;
    }
}
