# Group decisions

With several decision makers, combine their judgments *before* weighting and evaluation. AIJ reference: Forman, E. & Peniwati, K. (1998). Aggregating individual judgments and priorities with the Analytic Hierarchy Process. European Journal of Operational Research, 108(1).

## Pairwise matrices

The element-wise geometric mean (AIJ) preserves reciprocity.

```php
use Patih\Group\GroupAggregation;

$combined = GroupAggregation::pairwise([
    [[1, 2], [1/2, 1]],   // expert 1
    [[1, 8], [1/8, 1]],   // expert 2
]);
// [[1, 4], [0.25, 1]]

Patih::method('saw')->weightedBy(new AhpPairwise($combined))->evaluate($matrix);
```

## Decision matrices

`GroupAggregation::ratings()` averages the decision matrices of several experts (same criteria and alternatives). Criterion scales are applied first, so linguistic ratings can be averaged too; the resulting matrix carries no scale.

```php
use Patih\Group\Mean;

$group = GroupAggregation::ratings([$expert1, $expert2]);                 // arithmetic mean (default)
$group = GroupAggregation::ratings([$expert1, $expert2], Mean::Geometric); // needs positive ratings

Patih::method('topsis')->evaluate($group);
```
