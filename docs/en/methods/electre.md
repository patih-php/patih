# ELECTRE I

Outranking method: alternative k outranks l when the concordance is high enough and the discordance low enough. The result is a partial order and a kernel, **not scores**.

## Formula

```text
c_kl = Σ w_j  over criteria where k is at least as good as l
d_kl = max weighted gap on discordant criteria / max weighted gap overall
k outranks l  ⇔  c_kl ≥ c̄  and  d_kl ≤ d̄      (c̄, d̄ = mean of off-diagonal entries)
```

## Reference

Roy, B. (1968). Classement et choix en présence de points de vue multiples (la méthode ELECTRE). Revue Française d'Informatique et de Recherche Opérationnelle, 2(8).

## Defaults and variants

- `Result::scores()` is `null` and `isCompleteRanking()` is `false`; use `$result->outranking()` for the relation and kernel.
- Rank = 1 + the number of alternatives that outrank the alternative.
- Default thresholds = mean of the off-diagonal entries; override with `new ElectreI(0.6, 0.4)`. Values exactly on a threshold count as meeting it (1e-12 tolerance).
- A cyclic relation can leave the kernel empty.

## Example

Uses the `$matrix` from [Getting started](/en/guide/getting-started).

```php
$result = Patih::method('electre')->roundEachStep(4)->evaluate($matrix);
```

| Rank | Alternative |
|---|---|
| 1 | Supplier B |
| 1 | Supplier C |
| 1 | Supplier D |
| 4 | Supplier A |

**Kernel**: A2, A3, A4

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

#### Concordance Matrix (C)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 0.4000 | 0.3000 | 0.3000 |
| A2 | 0.6000 | - | 0.6000 | 0.6000 |
| A3 | 0.7000 | 0.4000 | - | 0.7000 |
| A4 | 0.7000 | 0.4000 | 0.3000 | - |

#### Discordance Matrix (D)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 1.0000 | 1.0000 | 1.0000 |
| A2 | 0.6461 | - | 1.0000 | 1.0000 |
| A3 | 0.9862 | 0.9851 | - | 0.9835 |
| A4 | 0.9917 | 0.9861 | 1.0000 | - |

#### Concordance and Discordance Thresholds

- **Concordance threshold (c̄)**: 0.5000
- **Discordance threshold (d̄)**: 0.9649

#### Concordance Dominance Matrix (F)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 0 | 0 | 0 |
| A2 | 1 | - | 1 | 1 |
| A3 | 1 | 0 | - | 1 |
| A4 | 1 | 0 | 0 | - |

#### Discordance Dominance Matrix (G)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 0 | 0 | 0 |
| A2 | 1 | - | 0 | 0 |
| A3 | 0 | 0 | - | 0 |
| A4 | 0 | 0 | 0 | - |

#### Aggregate Dominance Matrix (E)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 0 | 0 | 0 |
| A2 | 1 | - | 0 | 0 |
| A3 | 0 | 0 | - | 0 |
| A4 | 0 | 0 | 0 | - |

#### Kernel (Non-dominated Alternatives)

- **Kernel**: A2, A3, A4

#### Ranking

| | Rank |
|---|---|
| A1 | 4 |
| A2 | 1 |
| A3 | 1 |
| A4 | 1 |

</details>

```php
$result->scores();                       // null
$result->isCompleteRanking();           // false
$result->outranking()->kernel;          // ['A1', ...]
$result->outranking()->outranks('A1', 'A2');
```
