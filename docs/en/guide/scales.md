# Value conversion (Scale)

Almost every SPK case converts raw data (a salary, "Sangat Baik") into a numeric score before calculating. Attach a `Scale` to a criterion; the conversion table is recorded in the trace.

```php
use Patih\Scale\{RangeScale, CategoricalScale};

$matrix = Patih::matrix()
    ->criterion('C1', 'Gaji', CriterionType::Cost, 30,
        new RangeScale([[null, 1_000_000, 1], [1_000_000, 3_000_000, 2], [3_000_000, null, 3]]))   // [from, to) → score
    ->criterion('C2', 'Sikap', CriterionType::Benefit, 70,
        new CategoricalScale(['Kurang' => 1, 'Baik' => 3, 'Sangat Baik' => 5]))                       // case-insensitive
    ->alternative('A1', [900_000, 'Baik'], 'Budi')
    ->alternative('A2', [3_500_000, 'Sangat Baik'], 'Siti')
    ->build();

$result = Patih::method('saw')->roundEachStep(4)->evaluate($matrix);
```

- `RangeScale`: each range is `[from, to)`; `null` means unbounded.
- `CategoricalScale`: labels match case-insensitively, ignoring surrounding whitespace.
- A value that cannot be mapped throws `UnmappedValue` naming the alternative, criterion and value.
- A criterion without a `Scale` must contain numbers.

| Rank | Alternative | Score |
|---|---|---|
| 1 | Siti | 0.8000 |
| 2 | Budi | 0.7200 |

<details><summary>Calculation steps</summary>

_Rounding: round(4, HALF_UP)_

#### Initial Decision Matrix

| | C1 | C2 |
|---|---|---|
| A1 | 900000 | Baik |
| A2 | 3500000 | Sangat Baik |

#### Value Conversion Table — C1

| | Score |
|---|---|
| < 1000000 | 1.0000 |
| 1000000 – < 3000000 | 2.0000 |
| >= 3000000 | 3.0000 |

#### Value Conversion Table — C2

| | Score |
|---|---|
| Kurang | 1.0000 |
| Baik | 3.0000 |
| Sangat Baik | 5.0000 |

#### Decision Matrix After Value Conversion

| | C1 | C2 |
|---|---|---|
| A1 | 1.0000 | 3.0000 |
| A2 | 3.0000 | 5.0000 |

#### Weight Normalization

| | Raw Weight | Normalized Weight |
|---|---|---|
| C1 | 30.0000 | 0.3000 |
| C2 | 70.0000 | 0.7000 |

#### Normalized Matrix

| | C1 | C2 |
|---|---|---|
| A1 | 1.0000 | 0.6000 |
| A2 | 0.3333 | 1.0000 |

#### Preference Scores

| | Score |
|---|---|
| A1 | 0.7200 |
| A2 | 0.8000 |

#### Ranking

| | Score | Rank |
|---|---|---|
| A1 | 0.7200 | 2 |
| A2 | 0.8000 | 1 |

</details>
