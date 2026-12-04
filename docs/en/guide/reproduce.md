# Reproducing published tables

Chapter IV tables often differ from software output: per-step rounding, a different method variant (for example cost handling in WP), or an arithmetic slip. `TraceComparator` compares the printed tables with a trace and names the **first diverging step** and the most likely cause.

```php
use Patih\Trace\Compare\TraceComparator;

// step key => row label => numbers in column order (only the tables the paper prints)
$printed = ['wp.s' => ['A1' => [0.820], 'A2' => [0.885], 'A3' => [0.870], 'A4' => [0.837]]];

$diagnosis = (new TraceComparator())->diagnose(
    Patih::method('wp'),
    $matrix,
    $printed,
    ['normalized-ratio' => new WeightedProduct(CostHandling::NormalizedRatio)],   // variants to try
);

$diagnosis->cause;                          // DiscrepancyCause::Variant
$diagnosis->variant;                        // 'normalized-ratio'
$diagnosis->roundingDecimals;                // 3
$diagnosis->comparison->firstDivergence(); // NULL
```

## How it works

1. Compare the full-precision trace with the printed tables (tolerance `new TraceComparator(1e-9)`, or `TraceComparator::forPrintedDecimals(2)` for half a unit in the last printed place).
2. If they differ, try `roundEachStep(1..n)` (rounded values feed forward).
3. If they still differ, try each variant you supply, with and without rounding.
4. If nothing matches the result is `DiscrepancyCause::Unexplained`, and `comparison->firstDivergence()` points at the first differing step (calculation order, not the order of your tables), with the worst cell in `deviations[i]->worstCell`.

## Notes

- Only numeric cells of the reference tables are compared; steps absent from the reference are ignored.
- Step keys the method does not produce (for example `topsis.ideal` for SAW) are reported in `unmatchedKeys`; that signals a different method or variant.
- The cause is a hint, not proof: the original author may have used another tool that happens to give the same numbers.
