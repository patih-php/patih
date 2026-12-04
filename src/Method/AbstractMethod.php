<?php

declare(strict_types=1);

namespace Patih\Method;

use LogicException;
use Patih\Domain\Criterion;
use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Ranking;
use Patih\Domain\Result;
use Patih\Domain\Weights;
use Patih\Exception\UnmappedValue;
use Patih\Normalization\Normalizer;
use Patih\Trace\RoundingPolicy;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;
use Patih\Weighting\Direct;
use Patih\Weighting\WeightingMethod;

/**
 * Template Method: scale conversion → weights → aggregate (subclass) → ranking, every step traced.
 * Configuration methods return modified clones, so a configured method is reusable and immutable-ish.
 */
abstract class AbstractMethod implements Method
{
    protected ?Normalizer $normalizer = null;

    protected ?WeightingMethod $weighting = null;

    protected ?RoundingPolicy $rounding = null;

    /** Replace the method's default normalizer (ignored by methods that do not normalize that way). */
    public function using(Normalizer $normalizer): static
    {
        $clone = clone $this;
        $clone->normalizer = $normalizer;

        return $clone;
    }

    /** Derive criteria weights with a strategy instead of the weights stored on the criteria. */
    public function weightedBy(WeightingMethod $weighting): static
    {
        $clone = clone $this;
        $clone->weighting = $weighting;

        return $clone;
    }

    /**
     * Round every intermediate result and feed the rounded value forward (reproduces hand calculations).
     *
     * @param 1|2|3|4 $mode one of PHP_ROUND_HALF_*
     */
    public function roundEachStep(int $decimals, int $mode = PHP_ROUND_HALF_UP): static
    {
        $clone = clone $this;
        $clone->rounding = RoundingPolicy::decimals($decimals, $mode);

        return $clone;
    }

    final public function evaluate(DecisionMatrix $matrix): Result
    {
        $trace = new TraceRecorder($this->rounding ?? RoundingPolicy::none());

        $numeric = $this->convert($matrix, $trace);
        $weights = $this->resolveWeights($matrix, $numeric, $trace);

        return $this->conclude($matrix, $numeric, $weights, $trace);
    }

    /**
     * Final stage. The default scores every alternative with aggregate() and ranks by score;
     * methods that produce no scores (ELECTRE I) override this instead.
     */
    protected function conclude(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): Result
    {
        $scores = $this->aggregate($matrix, $numeric, $weights, $trace);
        $ranking = Ranking::fromScores($scores, $this->higherIsBetter());

        $rows = [];
        foreach ($scores as $code => $score) {
            $rows[$code] = [$score, $ranking->rankOf($code)];
        }
        $trace->record(new Step('ranking', ['col.score', 'col.rank'], $rows));

        return new Result($scores, $ranking, $trace->trace());
    }

    /**
     * @return array<string, float> score by alternative code
     */
    protected function aggregate(
        DecisionMatrix $matrix,
        NumericMatrix $numeric,
        Weights $weights,
        TraceRecorder $trace,
    ): array {
        throw new LogicException(static::class . ' does not produce scores; it overrides conclude().');
    }

    protected function higherIsBetter(): bool
    {
        return true;
    }

    /** Raw cells → numbers, applying each criterion's Scale and recording the conversion. */
    protected function convert(DecisionMatrix $matrix, TraceRecorder $trace): NumericMatrix
    {
        $criteriaCodes = array_map(static fn(Criterion $c): string => $c->code, $matrix->criteria);
        $alternativeCodes = array_map(static fn($a): string => $a->code, $matrix->alternatives);

        $this->recordRawMatrix($matrix, $trace);

        $cells = [];
        $converted = false;
        foreach ($matrix->criteria as $criterion) {
            if ($criterion->scale !== null) {
                $converted = true;
                $trace->record(new Step(
                    'scale.table',
                    ['col.score'],
                    array_map(static fn(float $s): array => [$s], $criterion->scale->describe()),
                    [],
                    $criterion->code,
                ));
            }
            foreach ($matrix->alternatives as $alternative) {
                $raw = $matrix->value($alternative->code, $criterion->code);
                $value = $criterion->scale !== null
                    ? $criterion->scale->convert($raw)
                    : (is_numeric($raw) ? (float) $raw : null);
                if ($value === null) {
                    throw UnmappedValue::for($alternative->code, $criterion->code, $raw);
                }
                $cells[$alternative->code][$criterion->code] = $value;
            }
        }

        $numeric = new NumericMatrix($alternativeCodes, $criteriaCodes, $cells);
        if ($converted) {
            $trace->recordMatrix('matrix.converted', $numeric);
        }

        return $numeric;
    }

    /** Records the decision matrix exactly as the user gave it. */
    protected function recordRawMatrix(DecisionMatrix $matrix, TraceRecorder $trace): void
    {
        $criteriaCodes = array_map(static fn(Criterion $c): string => $c->code, $matrix->criteria);
        $rows = [];
        foreach ($matrix->alternatives as $alternative) {
            $rows[$alternative->code] = array_map(
                static fn(string $c): int|float|string => $matrix->value($alternative->code, $c),
                $criteriaCodes,
            );
        }
        $trace->record(new Step('matrix.raw', $criteriaCodes, $rows));
    }

    protected function resolveWeights(DecisionMatrix $matrix, NumericMatrix $numeric, TraceRecorder $trace): Weights
    {
        $raw = ($this->weighting ?? new Direct())->weigh($matrix->criteria, $numeric, $trace);
        $normalized = Weights::normalize($raw);
        $final = new Weights($trace->roundMap($normalized->values));

        $rows = [];
        foreach ($final->values as $code => $w) {
            $rows[$code] = [$raw[$code], $w];
        }
        $trace->record(new Step('weights.normalized', ['col.raw_weight', 'col.normalized_weight'], $rows));

        return $final;
    }

    /** Normalizes every criterion column with $default (or the configured normalizer) and records the result. */
    protected function normalizeAll(
        DecisionMatrix $matrix,
        NumericMatrix $numeric,
        Normalizer $default,
        TraceRecorder $trace,
    ): NumericMatrix {
        $normalizer = $this->normalizer ?? $default;
        $result = $numeric;
        foreach ($matrix->criteria as $criterion) {
            $column = array_map($trace->round(...), $normalizer->normalize($numeric->column($criterion->code), $criterion->type));
            $result = $result->withColumn($criterion->code, $column);
        }
        $trace->recordMatrix('matrix.normalized', $result);

        return $result;
    }

    /**
     * @param array<string, float> $scores
     * @return array<string, float>
     */
    protected function recordScores(string $key, array $scores, TraceRecorder $trace): array
    {
        $scores = $trace->roundMap($scores);
        $trace->record(new Step($key, ['col.score'], array_map(static fn(float $s): array => [$s], $scores)));

        return $scores;
    }
}
