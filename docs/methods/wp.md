# WP (Weighted Product)

Perkalian terbobot: setiap nilai dipangkatkan bobotnya (negatif untuk cost), hasilnya dikalikan, lalu dinormalisasi menjadi preferensi relatif V.

## Rumus

```text
S_i = Π_j x_ij ^ (±w_j)      (− for cost)
V_i = S_i / Σ_k S_k
```

## Rujukan

Kusumadewi, S., Hartati, S., Harjoko, A. & Wardoyo, R. (2006). Fuzzy Multi-Attribute Decision Making (Fuzzy MADM). Graha Ilmu.

## Bawaan dan varian

- Semua nilai harus lebih dari nol.
- Varian cost: `CostHandling::NegativeExponent` (bawaan) atau `CostHandling::NormalizedRatio` (peringkat sama, nilai S berbeda).
- Skor yang dikembalikan adalah V.

## Contoh

Memakai `$matrix` dari [Memulai](/guide/getting-started).

```php
$result = Patih::method('wp')->roundEachStep(4)->evaluate($matrix);
```

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | Supplier B | 0.2594 |
| 2 | Supplier C | 0.2551 |
| 3 | Supplier D | 0.2453 |
| 4 | Supplier A | 0.2402 |

<details><summary>Langkah perhitungan</summary>

_Pembulatan: round(4, HALF_UP)_

#### Matriks Keputusan Awal

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 120 | 80 | 70 |
| A2 | 100 | 70 | 90 |
| A3 | 150 | 95 | 85 |
| A4 | 130 | 85 | 75 |

#### Normalisasi Bobot

| | Bobot Awal | Bobot Ternormalisasi |
|---|---|---|
| C1 | 30.0000 | 0.3000 |
| C2 | 40.0000 | 0.4000 |
| C3 | 30.0000 | 0.3000 |

#### Vektor S

| | S |
|---|---|
| A1 | 4.9092 |
| A2 | 5.3004 |
| A3 | 5.2130 |
| A4 | 5.0131 |

#### Vektor V (Preferensi Relatif)

| | V |
|---|---|
| A1 | 0.2402 |
| A2 | 0.2594 |
| A3 | 0.2551 |
| A4 | 0.2453 |

#### Perankingan

| | Nilai | Peringkat |
|---|---|---|
| A1 | 0.2402 | 4 |
| A2 | 0.2594 | 1 |
| A3 | 0.2551 | 2 |
| A4 | 0.2453 | 3 |

</details>
