# PROMETHEE II

Complete ranking from pairwise comparison of all alternatives using a preference function per criterion; the score is the net flow.

## Formula

```text
π(a,b) = Σ_j w_j · P_j(d_j(a,b))
φ⁺(a) = 1/(m−1) Σ_b π(a,b),   φ⁻(a) = 1/(m−1) Σ_b π(b,a)
φ(a) = φ⁺(a) − φ⁻(a)
```

## Reference

Brans, J.P. & Vincke, P. (1985). A preference ranking organisation method (the PROMETHEE method). Management Science, 31(6).

## Defaults and variants

- Per-criterion preference functions: `Preference::Usual()` (default), `UShape(q)`, `VShape(p)`, `Level(q, p)`, `Linear(q, p)`, `Gaussian(s)`; thresholds are in the criterion's own units.
- Example: `new PrometheeII(['C1' => Preference::VShape(30.0)])`.
- Net flows over all alternatives always sum to 0.

## Example

Uses the `$matrix` from [Getting started](/en/guide/getting-started).

```php
$result = (new PrometheeII(['C1' => Preference::VShape(30.0)]))->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | Supplier C | 0.2333 |
| 2 | Supplier B | 0.1667 |
| 3 | Supplier D | -0.0334 |
| 4 | Supplier A | -0.3666 |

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

#### Multicriteria Preference Index (π)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | 0.0000 | 0.4000 | 0.3000 | 0.1000 |
| A2 | 0.5000 | 0.0000 | 0.6000 | 0.6000 |
| A3 | 0.7000 | 0.4000 | 0.0000 | 0.7000 |
| A4 | 0.7000 | 0.4000 | 0.2000 | 0.0000 |

#### Leaving, Entering and Net Flow

| | φ+ (Leaving) | φ- (Entering) | φ (Net) |
|---|---|---|---|
| A1 | 0.2667 | 0.6333 | -0.3666 |
| A2 | 0.5667 | 0.4000 | 0.1667 |
| A3 | 0.6000 | 0.3667 | 0.2333 |
| A4 | 0.4333 | 0.4667 | -0.0334 |

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | -0.3666 | 4 |
| A2 | 0.1667 | 2 |
| A3 | 0.2333 | 1 |
| A4 | -0.0334 | 3 |

</details>
