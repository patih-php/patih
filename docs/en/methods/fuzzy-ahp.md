# Fuzzy AHP

AHP with triangular fuzzy judgments (l, m, u) to capture the vagueness of the judgments. Weights come from Chang's extent analysis (default) or Buckley's fuzzy geometric mean.

## Formula

```text
Chang (1996):
  S_i = (Σ_j M_ij) ⊗ (Σ_i Σ_j M_ij)^-1
  V(S_2 ≥ S_1) = 1                              if m_2 ≥ m_1
               = 0                              if l_1 ≥ u_2
               = (l_1 − u_2) / ((m_2 − u_2) − (m_1 − l_1))   otherwise
  d'(A_i) = min_k V(S_i ≥ S_k),   w_i = d'(A_i) / Σ d'
Buckley (1985):
  r_i = (Π_j M_ij)^(1/n),   w_i = r_i ⊗ (Σ r)^-1,   crisp = (l + m + u)/3,   normalize
```

## Reference

Chang, D.-Y. (1996). Applications of the extent analysis method on fuzzy AHP. European Journal of Operational Research, 95(3).

Buckley, J.J. (1985). Fuzzy hierarchical analysis. Fuzzy Sets and Systems, 17(3).

## Defaults and variants

- Judgments can be Saaty numbers 1–9 (or their reciprocals), `[l, m, u]` triples, `TriangularFuzzyNumber`, or `null` for "reciprocal of the opposite cell", so only one triangle has to be filled in. Saaty numbers become fuzzy numbers: 1 → (1,1,1), x → (x−1, x, x+1) for 2–8, 9 → (9,9,9).
- `FuzzyAhpMethod::Chang` (default) or `FuzzyAhpMethod::Buckley`: `new FuzzyAhp($alternatives, $criteria, FuzzyAhpMethod::Buckley)`.
- Consistency is tested on the matrix of modal values (m) with the usual CR test; CR > 0.1 throws `InconsistentPairwise` unless `->allowInconsistent()`.
- **Chang's method can assign weight 0** to a dominated criterion, even for a perfectly consistent matrix (see the example below). Use Buckley if that is unacceptable.
- Like `Ahp`, the `DecisionMatrix` cell values are ignored. For criteria weights only: `new FuzzyAhpPairwise($matrix)` in `->weightedBy()`.

## Example

Three alternatives compared pairwise on two criteria.

```php
$matrix = Patih::matrix()
    ->criterion('C1', 'Harga', CriterionType::Cost)
    ->criterion('C2', 'Kualitas', CriterionType::Benefit)
    ->alternative('A1', [0, 0])   // AHP judges alternatives pairwise: cell values are ignored
    ->alternative('A2', [0, 0])
    ->alternative('A3', [0, 0])
    ->build();

$result = (new FuzzyAhp(
    alternativePairwise: [
        'C1' => [[1, 3, 5], [null, 1, 2], [null, null, 1]],     // price: A1 preferred
        'C2' => [[1, 1/2, 1/4], [null, 1, 1/2], [null, null, 1]], // quality: A3 preferred
    ],
    criteriaPairwise: [[1, 3], [null, 1]],                      // C1 is 3x as important as C2
))->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | A1 | 0.9465 |
| 2 | A2 | 0.0535 |
| 3 | A3 | 0.0000 |

<details><summary>Calculation steps</summary>

_Rounding: round(4, HALF_UP)_

#### Fuzzy Pairwise Comparison Matrix — criteria

| | C1 | C2 |
|---|---|---|
| C1 | (1, 1, 1) | (2, 3, 4) |
| C2 | (0.25, 0.333333, 0.5) | (1, 1, 1) |

#### Consistency Check (matrix of modal values m) — criteria

- **λ max**: 2.0000
- **CI**: 0.0000
- **RI**: 0.0000
- **CR**: 0.0000
- **Consistent**: Yes

#### Fuzzy Synthetic Extents (S) — criteria

| | l | m | u |
|---|---|---|---|
| C1 | 0.4615 | 0.7500 | 1.1765 |
| C2 | 0.1923 | 0.2500 | 0.3529 |

#### Degrees of Possibility V(Si ≥ Sk) — criteria

| | C1 | C2 |
|---|---|---|
| C1 | - | 1.0000 |
| C2 | 0.0000 | - |

#### Fuzzy Weights and Priorities — criteria

| | d' | Priority |
|---|---|---|
| C1 | 1.0000 | 1.0000 |
| C2 | 0.0000 | 0.0000 |

#### Fuzzy Pairwise Comparison Matrix — C1

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | (1, 1, 1) | (2, 3, 4) | (4, 5, 6) |
| A2 | (0.25, 0.333333, 0.5) | (1, 1, 1) | (1, 2, 3) |
| A3 | (0.166667, 0.2, 0.25) | (0.333333, 0.5, 1) | (1, 1, 1) |

#### Consistency Check (matrix of modal values m) — C1

- **λ max**: 3.0058
- **CI**: 0.0029
- **RI**: 0.5800
- **CR**: 0.0050
- **Consistent**: Yes

#### Fuzzy Synthetic Extents (S) — C1

| | l | m | u |
|---|---|---|---|
| A1 | 0.3944 | 0.6413 | 1.0233 |
| A2 | 0.1268 | 0.2375 | 0.4186 |
| A3 | 0.0845 | 0.1211 | 0.2093 |

#### Degrees of Possibility V(Si ≥ Sk) — C1

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | - | 1.0000 | 1.0000 |
| A2 | 0.0565 | - | 1.0000 |
| A3 | 0.0000 | 0.4148 | - |

#### Fuzzy Weights and Priorities — C1

| | d' | Priority |
|---|---|---|
| A1 | 1.0000 | 0.9465 |
| A2 | 0.0565 | 0.0535 |
| A3 | 0.0000 | 0.0000 |

#### Fuzzy Pairwise Comparison Matrix — C2

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | (1, 1, 1) | (0.333333, 0.5, 1) | (0.2, 0.25, 0.333333) |
| A2 | (1, 2, 3) | (1, 1, 1) | (0.333333, 0.5, 1) |
| A3 | (3, 4, 5) | (1, 2, 3) | (1, 1, 1) |

#### Consistency Check (matrix of modal values m) — C2

- **λ max**: 3.0002
- **CI**: 0.0001
- **RI**: 0.5800
- **CR**: 0.0002
- **Consistent**: Yes

#### Fuzzy Synthetic Extents (S) — C2

| | l | m | u |
|---|---|---|---|
| A1 | 0.0939 | 0.1429 | 0.2632 |
| A2 | 0.1429 | 0.2857 | 0.5639 |
| A3 | 0.3061 | 0.5714 | 1.0150 |

#### Degrees of Possibility V(Si ≥ Sk) — C2

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | - | 0.4572 | 0.0000 |
| A2 | 1.0000 | - | 0.4743 |
| A3 | 1.0000 | 1.0000 | - |

#### Fuzzy Weights and Priorities — C2

| | d' | Priority |
|---|---|---|
| A1 | 0.0000 | 0.0000 |
| A2 | 0.4743 | 0.3217 |
| A3 | 1.0000 | 0.6783 |

#### Global Priority Synthesis

| | C1 | C2 | Score |
|---|---|---|---|
| A1 | 0.9465 | 0.0000 | 0.9465 |
| A2 | 0.0535 | 0.3217 | 0.0535 |
| A3 | 0.0000 | 0.6783 | 0.0000 |

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | 0.9465 | 1 |
| A2 | 0.0535 | 2 |
| A3 | 0.0000 | 3 |

</details>

### Zero weights in Chang's method

The following criteria matrix is perfectly consistent (CR = 0.0002), yet Chang gives the third criterion weight 0, so it drops out of the calculation entirely; Buckley keeps a positive weight.

```php
$pairwise = [[1, 2, 4], [null, 1, 2], [null, null, 1]];

new FuzzyAhpPairwise($pairwise);                              // Chang (default)
new FuzzyAhpPairwise($pairwise, FuzzyAhpMethod::Buckley);
```

| Criterion | Chang | Buckley |
|---|---|---|
| C1 | 0.6783 | 0.5516 |
| C2 | 0.3217 | 0.2985 |
| C3 | 0.0000 | 0.1499 |
