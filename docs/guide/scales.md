# Konversi nilai (Scale)

Hampir semua kasus SPK mengubah data mentah (gaji, "Sangat Baik") menjadi skor numerik sebelum dihitung. Pasang `Scale` pada kriteria; tabel konversinya tercatat di trace.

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

- `RangeScale`: tiap rentang `[dari, sampai)`; `null` berarti tanpa batas.
- `CategoricalScale`: label tanpa memperhatikan huruf besar/kecil dan spasi di tepi.
- Nilai yang tidak terpetakan melempar `UnmappedValue` dengan nama alternatif, kriteria, dan nilainya.
- Kriteria tanpa `Scale` harus berisi angka.

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | Siti | 0.8000 |
| 2 | Budi | 0.7200 |

<details><summary>Langkah perhitungan</summary>

_Pembulatan: round(4, HALF_UP)_

#### Matriks Keputusan Awal

| | C1 | C2 |
|---|---|---|
| A1 | 900000 | Baik |
| A2 | 3500000 | Sangat Baik |

#### Tabel Konversi Nilai — C1

| | Nilai |
|---|---|
| < 1000000 | 1.0000 |
| 1000000 – < 3000000 | 2.0000 |
| >= 3000000 | 3.0000 |

#### Tabel Konversi Nilai — C2

| | Nilai |
|---|---|
| Kurang | 1.0000 |
| Baik | 3.0000 |
| Sangat Baik | 5.0000 |

#### Matriks Keputusan Setelah Konversi Nilai

| | C1 | C2 |
|---|---|---|
| A1 | 1.0000 | 3.0000 |
| A2 | 3.0000 | 5.0000 |

#### Normalisasi Bobot

| | Bobot Awal | Bobot Ternormalisasi |
|---|---|---|
| C1 | 30.0000 | 0.3000 |
| C2 | 70.0000 | 0.7000 |

#### Matriks Ternormalisasi

| | C1 | C2 |
|---|---|---|
| A1 | 1.0000 | 0.6000 |
| A2 | 0.3333 | 1.0000 |

#### Nilai Preferensi

| | Nilai |
|---|---|
| A1 | 0.7200 |
| A2 | 0.8000 |

#### Perankingan

| | Nilai | Peringkat |
|---|---|---|
| A1 | 0.7200 | 2 |
| A2 | 0.8000 | 1 |

</details>
