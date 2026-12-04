# SAW (Simple Additive Weighting)

Weighted sum: every value is normalized to a comparable scale, multiplied by its weight and summed. The most common method in Indonesian SPK theses.

## Formula

```text
r_ij = x_ij / max_i(x_ij)      (benefit)
r_ij = min_i(x_ij) / x_ij      (cost)
V_i  = Σ_j w_j · r_ij
```

## Reference

Kusumadewi, S., Hartati, S., Harjoko, A. & Wardoyo, R. (2006). Fuzzy Multi-Attribute Decision Making (Fuzzy MADM). Graha Ilmu.

## Defaults and variants

- Default normalization: `Linear` (x/max for benefit, min/x for cost). Swap it with `->using(new MinMax())` and so on.
- The highest score is best.

## Example

Uses the `$matrix` from [Getting started](/en/guide/getting-started).

```php
$result = Patih::method('saw')->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | Supplier B | 0.8947 |
| 2 | Supplier C | 0.8833 |
| 3 | Supplier D | 0.8386 |
| 4 | Supplier A | 0.8202 |

<details><summary>Calculation steps</summary>

_Rounding: round(4, HALF_UP)_

#### Initial Decision Matrix

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 120 | 80 | 70 |
| A2 | 100 | 70 | 90 |
| A3 | 150 | 95 | 85 |
| A4 | 130 | 85 | 75 |

#### Weight Normalization

| | Raw Weight | Normalized Weight |
|---|---|---|
| C1 | 30.0000 | 0.3000 |
| C2 | 40.0000 | 0.4000 |
| C3 | 30.0000 | 0.3000 |

#### Normalized Matrix

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 0.8333 | 0.8421 | 0.7778 |
| A2 | 1.0000 | 0.7368 | 1.0000 |
| A3 | 0.6667 | 1.0000 | 0.9444 |
| A4 | 0.7692 | 0.8947 | 0.8333 |

#### Preference Scores

| | Score |
|---|---|
| A1 | 0.8202 |
| A2 | 0.8947 |
| A3 | 0.8833 |
| A4 | 0.8386 |

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | 0.8202 | 4 |
| A2 | 0.8947 | 1 |
| A3 | 0.8833 | 2 |
| A4 | 0.8386 | 3 |

</details>
