# Fuzzy TOPSIS

TOPSIS with linguistic ratings ("High", "Very High") mapped to triangular fuzzy numbers, following Chen (2000).

## Formula

```text
benefit: r_ij = (l, m, u) / c_j*,   c_j* = max_i u_ij
cost:    r_ij = (a_j⁻/u, a_j⁻/m, a_j⁻/l),   a_j⁻ = min_i l_ij
v_ij = r_ij ⊗ w_j,   FPIS = (1,1,1),   FNIS = (0,0,0)
d(x, y) = √(⅓ [(x_l − y_l)² + (x_m − y_m)² + (x_u − y_u)²])
d_i* = Σ_j d(v_ij, (1,1,1)),   d_i⁻ = Σ_j d(v_ij, (0,0,0)),   CC_i = d_i⁻ / (d_i* + d_i⁻)
```

## Reference

Chen, C.-T. (2000). Extensions of the TOPSIS for group decision-making under fuzzy environment. Fuzzy Sets and Systems, 114(1).

## Defaults and variants

- Cells hold linguistic terms (default scale `LinguisticScale::ratings()`: Very Low … Very High → (1,1,3) … (7,9,9)) or numbers, which become crisp fuzzy numbers. Your own scale: `new LinguisticScale(['Poor' => new TriangularFuzzyNumber(1, 2, 3), ...])`.
- Criteria weights: terms or fuzzy numbers through the `criteriaWeights` argument (default scale `LinguisticScale::importance()` on [0, 1]), or crisp weights from the usual pipeline (weights on the criteria, `->weightedBy()` such as `FuzzyAhpPairwise`).
- Term labels follow the language: `Patih::locale()` (default Indonesian) or `LinguisticScale::ratings('en')`.
- *Cost* criteria need positive lower bounds (the default scale has them); otherwise `InvalidMatrix` is thrown. A criterion's `Scale` is ignored.
- One decision maker; average several experts' ratings beforehand. The ideals are (1,1,1)/(0,0,0) as in Chen; variants that take the ideals from the data give different results.

## Example

Four suppliers rated linguistically on three criteria; price is a *cost*.

```php
$matrix = Patih::matrix()
    ->criterion('C1', 'Harga', CriterionType::Cost)       // cost: lower is better
    ->criterion('C2', 'Kualitas', CriterionType::Benefit)
    ->criterion('C3', 'Layanan', CriterionType::Benefit)
    ->alternative('A1', ['High', 'High', 'Medium'], 'Supplier A')
    ->alternative('A2', ['Medium', 'Medium', 'High'], 'Supplier B')
    ->alternative('A3', ['Very High', 'Very High', 'High'], 'Supplier C')
    ->alternative('A4', ['High', 'Medium', 'Very High'], 'Supplier D')
    ->build();

$result = (new FuzzyTopsis(
    LinguisticScale::ratings('en'),
    ['C1' => 'High', 'C2' => 'Very High', 'C3' => 'Medium'],
    LinguisticScale::importance('en'),
))->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | Supplier C | 0.5132 |
| 2 | Supplier B | 0.5015 |
| 3 | Supplier A | 0.4716 |
| 4 | Supplier D | 0.4631 |

<details><summary>Calculation steps</summary>

_Rounding: round(4, HALF_UP)_

#### Initial Decision Matrix

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | High | High | Medium |
| A2 | Medium | Medium | High |
| A3 | Very High | Very High | High |
| A4 | High | Medium | Very High |

#### Linguistic Rating Scale

| | l | m | u |
|---|---|---|---|
| Very Low | 1.0000 | 1.0000 | 3.0000 |
| Low | 1.0000 | 3.0000 | 5.0000 |
| Medium | 3.0000 | 5.0000 | 7.0000 |
| High | 5.0000 | 7.0000 | 9.0000 |
| Very High | 7.0000 | 9.0000 | 9.0000 |

#### Fuzzy Decision Matrix

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | (5, 7, 9) | (5, 7, 9) | (3, 5, 7) |
| A2 | (3, 5, 7) | (3, 5, 7) | (5, 7, 9) |
| A3 | (7, 9, 9) | (7, 9, 9) | (5, 7, 9) |
| A4 | (5, 7, 9) | (3, 5, 7) | (7, 9, 9) |

#### Linguistic Importance Scale

| | l | m | u |
|---|---|---|---|
| Very Low | 0.0000 | 0.0000 | 0.2500 |
| Low | 0.0000 | 0.2500 | 0.5000 |
| Medium | 0.2500 | 0.5000 | 0.7500 |
| High | 0.5000 | 0.7500 | 1.0000 |
| Very High | 0.7500 | 1.0000 | 1.0000 |

#### Fuzzy Criteria Weights

| | l | m | u |
|---|---|---|---|
| C1 | 0.5000 | 0.7500 | 1.0000 |
| C2 | 0.7500 | 1.0000 | 1.0000 |
| C3 | 0.2500 | 0.5000 | 0.7500 |

#### Normalized Fuzzy Matrix

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | (0.3333, 0.4286, 0.6) | (0.5556, 0.7778, 1) | (0.3333, 0.5556, 0.7778) |
| A2 | (0.4286, 0.6, 1) | (0.3333, 0.5556, 0.7778) | (0.5556, 0.7778, 1) |
| A3 | (0.3333, 0.3333, 0.4286) | (0.7778, 1, 1) | (0.5556, 0.7778, 1) |
| A4 | (0.3333, 0.4286, 0.6) | (0.3333, 0.5556, 0.7778) | (0.7778, 1, 1) |

#### Weighted Normalized Fuzzy Matrix

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | (0.1667, 0.3215, 0.6) | (0.4167, 0.7778, 1) | (0.0833, 0.2778, 0.5834) |
| A2 | (0.2143, 0.45, 1) | (0.25, 0.5556, 0.7778) | (0.1389, 0.3889, 0.75) |
| A3 | (0.1667, 0.25, 0.4286) | (0.5834, 1, 1) | (0.1389, 0.3889, 0.75) |
| A4 | (0.1667, 0.3215, 0.6) | (0.25, 0.5556, 0.7778) | (0.1945, 0.5, 0.75) |

#### Distance to Fuzzy Ideal Solutions (d* and d-)

| | D+ | D- |
|---|---|---|
| A1 | 1.7378 | 1.5508 |
| A2 | 1.6996 | 1.7098 |
| A3 | 1.5935 | 1.6798 |
| A4 | 1.7475 | 1.5074 |

#### Preference Scores

| | Score |
|---|---|
| A1 | 0.4716 |
| A2 | 0.5015 |
| A3 | 0.5132 |
| A4 | 0.4631 |

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | 0.4716 | 3 |
| A2 | 0.5015 | 2 |
| A3 | 0.5132 | 1 |
| A4 | 0.4631 | 4 |

</details>
