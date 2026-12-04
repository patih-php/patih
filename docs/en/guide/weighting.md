# Weighting

Weights can be given directly on the criteria or derived by a *weighting strategy*. Any strategy can be paired with any method through `->weightedBy()`; there are no dedicated hybrid classes.

```php
// AHP → TOPSIS, Entropy → SAW, CRITIC → VIKOR ...
Patih::method('topsis')->weightedBy(new AhpPairwise($pairwise))->evaluate($matrix);
Patih::method('topsis')->weightedBy(new Entropy())->evaluate($matrix);
```

Weights are auto-normalized (the *Weight Normalization* step in the trace), so decimals, percentages and 1–5 scales are all accepted.

## `Direct`

Weights given on the criteria (decimals, percentages or 1–5 importance) are auto-normalized to sum 1. Only negative or all-zero weights are rejected.

```text
w_j = w_j / Σ w
```

## `Roc`

Rank Order Centroid: weights from the criteria's order of importance. `new Roc(['C2', 'C1', 'C3'])` (most important first).

```text
w_i = (1/n) Σ_{k=i..n} 1/k
```

Reference: Barron, F.H. & Barrett, B.E. (1996). Decision quality using ranked attribute weights. Management Science, 42(11).

## `RankSum`

Rank Sum: like ROC, weights from the order of importance. `new RankSum([...])`.

```text
w_i = 2(n + 1 − i) / (n(n + 1))
```

Reference: Stillwell, W.G., Seaver, D.A. & Edwards, W. (1981). A comparison of weight approximation techniques in multiattribute utility decision making. Organizational Behavior and Human Performance, 28(1).

## `AhpPairwise`

Weights from a pairwise comparison matrix of the criteria, with the consistency check. `new AhpPairwise($matrix, AhpMethod::ColumnMean)`.

Reference: Saaty, T.L. (1980). The Analytic Hierarchy Process. McGraw-Hill.

## `FuzzyAhpPairwise`

Weights from a fuzzy pairwise comparison matrix (Chang or Buckley); the fuzzy weights are defuzzified and normalized into crisp weights, so they pair with any method. `new FuzzyAhpPairwise($matrix, FuzzyAhpMethod::Buckley)`.

Reference: Chang, D.-Y. (1996). Applications of the extent analysis method on fuzzy AHP. European Journal of Operational Research, 95(3).

## `Entropy`

Objective weights from the data: criteria whose values vary more get more weight. Needs at least 2 alternatives and non-negative values; the criterion type is irrelevant.

```text
p_ij = x_ij / Σ_i x_ij
e_j = −(1/ln m) Σ_i p_ij ln p_ij
d_j = 1 − e_j,   w_j = d_j / Σ d
```

Reference: Zeleny, M. (1982). Multiple Criteria Decision Making. McGraw-Hill (after Shannon, 1948).

## `Critic`

Objective weights from the variation of the values and the correlation between criteria. Needs at least 2 alternatives and at least 2 distinct values per criterion.

```text
min-max normalize (benefit/cost)
C_j = σ_j · Σ_k (1 − r_jk)     (sample σ, Pearson r)
w_j = C_j / Σ C
```

Reference: Diakoulaki, D., Mavrotas, G. & Papayannakis, L. (1995). Determining objective weights in multiple criteria problems: the CRITIC method. Computers & Operations Research, 22(7).

## Example: Entropy → TOPSIS

```php
$result = Patih::method('topsis')->weightedBy(new Entropy())->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | Supplier B | 0.7072 |
| 2 | Supplier A | 0.5286 |
| 3 | Supplier D | 0.4220 |
| 4 | Supplier C | 0.3246 |

<details><summary>Calculation steps</summary>

_Rounding: round(4, HALF_UP)_

#### Initial Decision Matrix

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 120 | 80 | 70 |
| A2 | 100 | 70 | 90 |
| A3 | 150 | 95 | 85 |
| A4 | 130 | 85 | 75 |

#### Proportion Matrix (p)

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 0.2400 | 0.2424 | 0.2188 |
| A2 | 0.2000 | 0.2121 | 0.2813 |
| A3 | 0.3000 | 0.2879 | 0.2656 |
| A4 | 0.2600 | 0.2576 | 0.2344 |

#### Entropy Weights

| | Entropy (e) | Divergence (d) | Weight |
|---|---|---|---|
| C1 | 0.9924 | 0.0076 | 0.4935 |
| C2 | 0.9957 | 0.0043 | 0.2792 |
| C3 | 0.9965 | 0.0035 | 0.2273 |

#### Weight Normalization

| | Raw Weight | Normalized Weight |
|---|---|---|
| C1 | 0.4935 | 0.4935 |
| C2 | 0.2792 | 0.2792 |
| C3 | 0.2273 | 0.2273 |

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
| A1 | 0.2345 | 0.1346 | 0.0990 |
| A2 | 0.1954 | 0.1177 | 0.1272 |
| A3 | 0.2931 | 0.1598 | 0.1202 |
| A4 | 0.2540 | 0.1430 | 0.1060 |

#### Positive and Negative Ideal Solutions

| | C1 | C2 | C3 |
|---|---|---|---|
| A+ | 0.1954 | 0.1598 | 0.1272 |
| A- | 0.2931 | 0.1177 | 0.0990 |

#### Distance to Ideal Solutions

| | D+ | D- |
|---|---|---|
| A1 | 0.0544 | 0.0610 |
| A2 | 0.0421 | 0.1017 |
| A3 | 0.0980 | 0.0471 |
| A4 | 0.0645 | 0.0471 |

#### Preference Scores

| | Score |
|---|---|
| A1 | 0.5286 |
| A2 | 0.7072 |
| A3 | 0.3246 |
| A4 | 0.4220 |

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | 0.5286 | 2 |
| A2 | 0.7072 | 1 |
| A3 | 0.3246 | 4 |
| A4 | 0.4220 | 3 |

</details>
