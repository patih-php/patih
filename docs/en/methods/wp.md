# WP (Weighted Product)

Weighted product: each value is raised to its weight (negative for cost), the factors are multiplied, and the result is normalized into the relative preference V.

## Formula

```text
S_i = Π_j x_ij ^ (±w_j)      (− for cost)
V_i = S_i / Σ_k S_k
```

## Reference

Kusumadewi, S., Hartati, S., Harjoko, A. & Wardoyo, R. (2006). Fuzzy Multi-Attribute Decision Making (Fuzzy MADM). Graha Ilmu.

## Defaults and variants

- All values must be greater than zero.
- Cost variants: `CostHandling::NegativeExponent` (default) or `CostHandling::NormalizedRatio` (same ranking, different S values).
- The returned score is V.

## Example

Uses the `$matrix` from [Getting started](/en/guide/getting-started).

```php
$result = Patih::method('wp')->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | Supplier B | 0.2594 |
| 2 | Supplier C | 0.2551 |
| 3 | Supplier D | 0.2453 |
| 4 | Supplier A | 0.2402 |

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

#### Vector S

| | S |
|---|---|
| A1 | 4.9092 |
| A2 | 5.3004 |
| A3 | 5.2130 |
| A4 | 5.0131 |

#### Vector V (Relative Preference)

| | V |
|---|---|
| A1 | 0.2402 |
| A2 | 0.2594 |
| A3 | 0.2551 |
| A4 | 0.2453 |

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | 0.2402 | 4 |
| A2 | 0.2594 | 1 |
| A3 | 0.2551 | 2 |
| A4 | 0.2453 | 3 |

</details>
