# VIKOR

Compromise ranking from utility (S) and regret (R). The **lowest** Q index is best.

## Formula

```text
S_i = Σ_j w_j (f_j* − f_ij) / (f_j* − f_j⁻),   R_i = max_j [ w_j (f_j* − f_ij) / (f_j* − f_j⁻) ]
Q_i = v (S_i − S*) / (S⁻ − S*) + (1 − v)(R_i − R*) / (R⁻ − R*)
C1: Q(2nd) − Q(best) ≥ 1/(m − 1)      C2: the best by Q is also best by S or R
```

## Reference

Opricovic, S. (1998). Multicriteria Optimization of Civil Engineering Systems. Faculty of Civil Engineering, Belgrade.

Opricovic, S. & Tzeng, G.-H. (2004). Compromise solution by MCDM methods. European Journal of Operational Research, 156(2).

## Defaults and variants

- `new Vikor(v: 0.5)`; v must lie between 0 and 1.
- The acceptability conditions C1 and C2 are evaluated and recorded in the trace (they do not throw).
- A criterion on which all alternatives are equal contributes 0.

## Example

Uses the `$matrix` from [Getting started](/en/guide/getting-started).

```php
$result = Patih::method('vikor')->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | Supplier C | 0.2143 |
| 2 | Supplier D | 0.3333 |
| 3 | Supplier B | 0.5439 |
| 4 | Supplier A | 0.7143 |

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

#### Best (f*) and Worst (f-) Values

| | C1 | C2 | C3 |
|---|---|---|---|
| f* | 100.0000 | 95.0000 | 90.0000 |
| f- | 150.0000 | 70.0000 | 70.0000 |

#### Utility (S) and Regret (R)

| | S | R |
|---|---|---|
| A1 | 0.6600 | 0.3000 |
| A2 | 0.4000 | 0.4000 |
| A3 | 0.3750 | 0.3000 |
| A4 | 0.5650 | 0.2250 |

#### VIKOR Index (Q, lower is better)

| | Score |
|---|---|
| A1 | 0.7143 |
| A2 | 0.5439 |
| A3 | 0.2143 |
| A4 | 0.3333 |

#### Compromise Conditions

- **DQ**: 0.3333
- **C1 (acceptable advantage)**: No
- **C2 (acceptable stability)**: Yes

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | 0.7143 | 4 |
| A2 | 0.5439 | 3 |
| A3 | 0.2143 | 1 |
| A4 | 0.3333 | 2 |

</details>
