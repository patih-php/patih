# MOORA

Ratio system: values are vector-normalized and weighted, then cost criteria are subtracted from benefit criteria.

## Formula

```text
r_ij = x_ij / √(Σ_i x_ij²)
y_i  = Σ_{benefit} w_j·r_ij − Σ_{cost} w_j·r_ij
```

## Reference

Brauers, W.K.M. & Zavadskas, E.K. (2006). The MOORA method and its application to privatization in a transition economy. Control and Cybernetics, 35(2).

## Defaults and variants

- The highest score is best; scores can be negative.

## Example

Uses the `$matrix` from [Getting started](/en/guide/getting-started).

```php
$result = Patih::method('moora')->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | Supplier B | 0.2178 |
| 2 | Supplier C | 0.2094 |
| 3 | Supplier D | 0.1904 |
| 4 | Supplier A | 0.1809 |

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
| A1 | 0.4751 | 0.4820 | 0.4354 |
| A2 | 0.3959 | 0.4217 | 0.5598 |
| A3 | 0.5939 | 0.5724 | 0.5287 |
| A4 | 0.5147 | 0.5121 | 0.4665 |

#### Weighted Normalized Matrix

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 0.1425 | 0.1928 | 0.1306 |
| A2 | 0.1188 | 0.1687 | 0.1679 |
| A3 | 0.1782 | 0.2290 | 0.1586 |
| A4 | 0.1544 | 0.2048 | 0.1400 |

#### Preference Scores

| | Score |
|---|---|
| A1 | 0.1809 |
| A2 | 0.2178 |
| A3 | 0.2094 |
| A4 | 0.1904 |

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | 0.1809 | 4 |
| A2 | 0.2178 | 1 |
| A3 | 0.2094 | 2 |
| A4 | 0.1904 | 3 |

</details>
