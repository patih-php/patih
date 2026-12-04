# TOPSIS

Picks the alternative closest to the positive ideal solution and farthest from the negative ideal solution.

## Formula

```text
r_ij = x_ij / √(Σ_i x_ij²)
y_ij = w_j · r_ij
A⁺ = max y (benefit), min y (cost);  A⁻ = the opposite
D_i⁺ = √Σ_j (y_ij − A_j⁺)²,  D_i⁻ = √Σ_j (y_ij − A_j⁻)²
V_i  = D_i⁻ / (D_i⁻ + D_i⁺)
```

## Reference

Hwang, C.L. & Yoon, K. (1981). Multiple Attribute Decision Making: Methods and Applications. Springer.

Kusumadewi et al. (2006), Fuzzy MADM. Graha Ilmu.

## Defaults and variants

- Vector normalization does not invert cost criteria; the ideal solutions are swapped instead.
- If every alternative is identical (D⁺ + D⁻ = 0) the score is defined as 0.

## Example

Uses the `$matrix` from [Getting started](/en/guide/getting-started).

```php
$result = Patih::method('topsis')->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | Supplier B | 0.5376 |
| 2 | Supplier C | 0.5253 |
| 3 | Supplier D | 0.4628 |
| 4 | Supplier A | 0.4301 |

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

#### Positive and Negative Ideal Solutions

| | C1 | C2 | C3 |
|---|---|---|---|
| A+ | 0.1188 | 0.2290 | 0.1679 |
| A- | 0.1782 | 0.1687 | 0.1306 |

#### Distance to Ideal Solutions

| | D+ | D- |
|---|---|---|
| A1 | 0.0571 | 0.0431 |
| A2 | 0.0603 | 0.0701 |
| A3 | 0.0601 | 0.0665 |
| A4 | 0.0513 | 0.0442 |

#### Preference Scores

| | Score |
|---|---|
| A1 | 0.4301 |
| A2 | 0.5376 |
| A3 | 0.5253 |
| A4 | 0.4628 |

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | 0.4301 | 4 |
| A2 | 0.5376 | 1 |
| A3 | 0.5253 | 2 |
| A4 | 0.4628 | 3 |

</details>
